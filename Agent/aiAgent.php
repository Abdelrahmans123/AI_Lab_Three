<?php

require_once __DIR__ . '/vendor/autoload.php';

use Dotenv\Dotenv;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Load environment variables
$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->load();

class ReminderAgent {
    private $geminiApiKey;
    private $dbFile;
    private $emailFrom;
    private $emailTo;
    private $smtpHost;
    private $smtpPort;
    private $smtpUsername;
    private $smtpPassword;

    public function __construct() {
        $this->geminiApiKey = $_ENV['GEMINI_API_KEY'];
        $this->dbFile = __DIR__ . '/reminders.json';
        $this->emailFrom = $_ENV['EMAIL_FROM'];
        $this->emailTo = $_ENV['EMAIL_TO'];
        $this->smtpHost = $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com';
        $this->smtpPort = $_ENV['SMTP_PORT'] ?? 587;
        $this->smtpUsername = $_ENV['SMTP_USERNAME'] ?? $_ENV['EMAIL_FROM'];
        $this->smtpPassword = $_ENV['SMTP_PASSWORD'] ?? '';
        
        // Initialize reminders file if it doesn't exist
        if (!file_exists($this->dbFile)) {
            file_put_contents($this->dbFile, json_encode([]));
        }
    }

    /**
     * Process user input and extract reminder details using Gemini AI
     */
    public function createReminder($userInput) {
        // Use Gemini AI to parse the reminder request
        $reminderDetails = $this->parseReminderWithAI($userInput);
        
        if ($reminderDetails === 'prayer_handled') {
            return "5 daily prayer reminders created successfully!";
        }
        
        if ($reminderDetails) {
            // Save the reminder
            $this->saveReminder($reminderDetails);
            return "Reminder created successfully! I'll remind you to: {$reminderDetails['task']} at {$reminderDetails['time']}";
        }
        
        return "Sorry, I couldn't understand the reminder request. Please try again.";
    }

    /**
     * Use Gemini API to parse reminder details from natural language
     */
    private function parseReminderWithAI($userInput) {
        $url = 'https://generativelanguage.googleapis.com/v1/models/gemini-2.5-flash:generateContent?key=' . $this->geminiApiKey;
        $ch = curl_init($url);
        
        $systemPrompt = "You are a helpful reminder assistant. Extract the task and timing information from the user's request.
For prayer reminders, use these Islamic prayer times (adjust based on location if needed):
- Fajr: 05:15
- Dhuhr: 12:55
- Asr: 14:35
- Maghrib: 17:00
- Isha: 18:20

Return ONLY a valid JSON object with this exact structure:
{
    \"task\": \"the task description\",
    \"time\": \"HH:MM\" (24-hour format),
    \"recurrence\": \"once\" or \"daily\",
    \"category\": \"prayer\" or \"general\"
}

Examples:
- Input: \"Remind me to pray on every prayer\"
  Output: {\"task\": \"Pray Fajr\", \"time\": \"05:00\", \"recurrence\": \"daily\", \"category\": \"prayer\"} and create separate reminders for each prayer time
- Input: \"Remind me to call mom at 3pm\"
  Output: {\"task\": \"Call mom\", \"time\": \"15:00\", \"recurrence\": \"once\", \"category\": \"general\"}";

        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $systemPrompt . "\n\nUser request: " . $userInput]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature' => 0.3,
                'maxOutputTokens' => 1000
            ]
        ];

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json'
            ]
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            return null;
        }

        if ($httpCode === 200) {
            $data = json_decode($response, true);
            
            // Check if response structure is valid
            if (!isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                return null;
            }
            
            $content = $data['candidates'][0]['content']['parts'][0]['text'];
            
            // Extract JSON from the response
            $content = trim($content);
            
            // Remove markdown code blocks if present
            if (strpos($content, '```json') !== false) {
                preg_match('/```json\s*(.*?)\s*```/s', $content, $matches);
                $content = $matches[1] ?? $content;
            } elseif (strpos($content, '```') !== false) {
                preg_match('/```\s*(.*?)\s*```/s', $content, $matches);
                $content = $matches[1] ?? $content;
            }
            
            $content = trim($content);
            
            // Check if content starts with [ (array format) - take first element
            if (strpos($content, '[') === 0) {
                $arrayData = json_decode($content, true);
                if (is_array($arrayData) && !empty($arrayData)) {
                    $reminderDetails = $arrayData[0];
                } else {
                    $reminderDetails = null;
                }
            } else {
                $reminderDetails = json_decode($content, true);
            }
            
            if (json_last_error() !== JSON_ERROR_NONE || !$reminderDetails) {
                return null;
            }
            
            // Handle prayer reminders (create multiple reminders)
            if (isset($reminderDetails['category']) && $reminderDetails['category'] === 'prayer') {
                $this->createPrayerReminders($userInput);
                return 'prayer_handled'; // Special return value
            }
            
            return $reminderDetails;
        }

        return null;
    }

    /**
     * Create reminders for all 5 daily prayers
     */
    private function createPrayerReminders($userInput) {
        $prayers = [
            ['name' => 'Fajr', 'time' => '05:15'],
            ['name' => 'Dhuhr', 'time' => '12:55'],
            ['name' => 'Asr', 'time' => '14:35'],
            ['name' => 'Maghrib', 'time' => '17:00'],
            ['name' => 'Isha', 'time' => '18:20']
        ];

        foreach ($prayers as $prayer) {
            $reminder = [
                'id' => uniqid(),
                'task' => "Time to pray {$prayer['name']}",
                'time' => $prayer['time'],
                'recurrence' => 'daily',
                'category' => 'prayer',
                'created_at' => date('Y-m-d H:i:s'),
                'last_sent' => null
            ];
            
            $reminders = $this->loadReminders();
            $reminders[] = $reminder;
            $this->saveRemindersToFile($reminders);
        }
    }

    /**
     * Save a reminder to the JSON file
     */
    private function saveReminder($reminderDetails) {
        $reminder = [
            'id' => uniqid(),
            'task' => $reminderDetails['task'],
            'time' => $reminderDetails['time'],
            'recurrence' => $reminderDetails['recurrence'] ?? 'once',
            'category' => $reminderDetails['category'] ?? 'general',
            'created_at' => date('Y-m-d H:i:s'),
            'last_sent' => null
        ];

        $reminders = $this->loadReminders();
        $reminders[] = $reminder;
        $this->saveRemindersToFile($reminders);
    }

    /**
     * Load reminders from JSON file
     */
    private function loadReminders() {
        $content = file_get_contents($this->dbFile);
        return json_decode($content, true) ?: [];
    }

    /**
     * Save reminders to JSON file
     */
    private function saveRemindersToFile($reminders) {
        file_put_contents($this->dbFile, json_encode($reminders, JSON_PRETTY_PRINT));
    }

    /**
     * Check and send due reminders
     */
    public function checkAndSendReminders() {
        $reminders = $this->loadReminders();
        $currentTime = date('H:i');
        $currentDate = date('Y-m-d');
        $sent = 0;

        foreach ($reminders as $index => $reminder) {
            // Check if reminder is due
            if ($reminder['time'] === $currentTime) {
                // Check if already sent today
                if ($reminder['last_sent'] !== $currentDate) {
                    $this->sendEmailReminder($reminder);
                    
                    // Update last_sent
                    $reminders[$index]['last_sent'] = $currentDate;
                    
                    // Remove if it's a one-time reminder
                    if ($reminder['recurrence'] === 'once') {
                        unset($reminders[$index]);
                    }
                    
                    $sent++;
                }
            }
        }

        if ($sent > 0) {
            $this->saveRemindersToFile(array_values($reminders));
            echo "Sent $sent reminder(s)\n";
        }
    }

    /**
     * Send email reminder using PHPMailer with SMTP
     */
    private function sendEmailReminder($reminder) {
        $mail = new PHPMailer(true);

        try {
            // SMTP configuration
            $mail->isSMTP();
            $mail->Host       = $this->smtpHost;
            $mail->SMTPAuth   = true;
            $mail->Username   = $this->smtpUsername;
            $mail->Password   = $this->smtpPassword;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $this->smtpPort;

            // Email configuration
            $mail->setFrom($this->emailFrom, 'AI Reminder Agent');
            $mail->addAddress($this->emailTo);
            $mail->isHTML(true);

            $mail->Subject = "⏰ Reminder: {$reminder['task']}";
            $mail->Body    = "
                <div style='font-family: Arial, sans-serif; padding: 20px;'>
                    <h2 style='color: #4CAF50;'>⏰ Reminder Alert</h2>
                    <div style='background: #f5f5f5; padding: 15px; border-radius: 5px;'>
                        <p><strong>Task:</strong> {$reminder['task']}</p>
                        <p><strong>Time:</strong> {$reminder['time']}</p>
                        <p><strong>Category:</strong> {$reminder['category']}</p>
                    </div>
                    <p style='margin-top: 20px;'>Have a blessed day!</p>
                    <p style='color: #888; font-size: 12px;'>Sent by AI Reminder Agent</p>
                </div>
            ";
            $mail->AltBody = "Hello!\n\nThis is your reminder:\n\nTask: {$reminder['task']}\nTime: {$reminder['time']}\nCategory: {$reminder['category']}\n\nHave a blessed day!";

            $mail->send();
            echo "✓ Email sent: {$reminder['task']} at {$reminder['time']}\n";
            return true;
        } catch (Exception $e) {
            echo "✗ Failed to send email for: {$reminder['task']}\n";
            echo "Error: {$mail->ErrorInfo}\n";
            return false;
        }
    }

    /**
     * List all reminders
     */
    public function listReminders() {
        $reminders = $this->loadReminders();
        
        if (empty($reminders)) {
            echo "No reminders found.\n";
            return;
        }

        echo "\n=== Your Reminders ===\n\n";
        foreach ($reminders as $reminder) {
            echo "ID: {$reminder['id']}\n";
            echo "Task: {$reminder['task']}\n";
            echo "Time: {$reminder['time']}\n";
            echo "Recurrence: {$reminder['recurrence']}\n";
            echo "Category: {$reminder['category']}\n";
            echo "Created: {$reminder['created_at']}\n";
            echo "---\n";
        }
    }

    /**
     * Delete a reminder by ID
     */
    public function deleteReminder($id) {
        $reminders = $this->loadReminders();
        $newReminders = array_filter($reminders, function($r) use ($id) {
            return $r['id'] !== $id;
        });

        if (count($newReminders) < count($reminders)) {
            $this->saveRemindersToFile(array_values($newReminders));
            echo "Reminder deleted successfully.\n";
        } else {
            echo "Reminder not found.\n";
        }
    }
}

// CLI Interface
if (php_sapi_name() === 'cli') {
    $agent = new ReminderAgent();

    if ($argc < 2) {
        echo "Usage:\n";
        echo "  Create reminder: php aiAgent.php create \"Remind me to pray on every prayer\"\n";
        echo "  Check reminders: php aiAgent.php check\n";
        echo "  List reminders:  php aiAgent.php list\n";
        echo "  Delete reminder: php aiAgent.php delete <id>\n";
        exit;
    }

    $command = $argv[1];

    switch ($command) {
        case 'create':
            if (!isset($argv[2])) {
                echo "Please provide a reminder message.\n";
                exit(1);
            }
            $result = $agent->createReminder($argv[2]);
            echo $result . "\n";
            break;

        case 'check':
            $agent->checkAndSendReminders();
            break;

        case 'list':
            $agent->listReminders();
            break;

        case 'delete':
            if (!isset($argv[2])) {
                echo "Please provide a reminder ID.\n";
                exit(1);
            }
            $agent->deleteReminder($argv[2]);
            break;

        default:
            echo "Unknown command: $command\n";
            exit(1);
    }
}
