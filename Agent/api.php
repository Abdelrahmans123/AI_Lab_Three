<?php

require_once __DIR__ . '/vendor/autoload.php';

use Dotenv\Dotenv;

// Enable CORS for development
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Load environment variables
if (file_exists(__DIR__ . '/.env')) {
    $dotenv = Dotenv::createImmutable(__DIR__);
    $dotenv->load();
}

// Import the ReminderAgent class
require_once __DIR__ . '/aiAgent.php';

class ReminderAPI {
    private $agent;
    
    public function __construct() {
        $this->agent = new ReminderAgent();
    }
    
    public function handleRequest() {
        $method = $_SERVER['REQUEST_METHOD'];
        $action = $_GET['action'] ?? $_POST['action'] ?? '';
        
        try {
            switch ($action) {
                case 'create':
                    return $this->createReminder();
                    
                case 'list':
                    return $this->listReminders();
                    
                case 'delete':
                    return $this->deleteReminder();
                    
                case 'check':
                    return $this->checkReminders();
                    
                default:
                    return $this->error('Invalid action');
            }
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }
    
    private function createReminder() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->error('POST method required');
        }
        
        $userInput = $_POST['userInput'] ?? '';
        
        if (empty($userInput)) {
            return $this->error('User input is required');
        }
        
        $result = $this->agent->createReminder($userInput);
        
        return $this->success([
            'message' => $result
        ]);
    }
    
    private function listReminders() {
        $reminders = $this->loadRemindersFromFile();
        
        return $this->success([
            'reminders' => $reminders,
            'count' => count($reminders)
        ]);
    }
    
    private function deleteReminder() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->error('POST method required');
        }
        
        $id = $_POST['id'] ?? '';
        
        if (empty($id)) {
            return $this->error('Reminder ID is required');
        }
        
        $reminders = $this->loadRemindersFromFile();
        $initialCount = count($reminders);
        
        $reminders = array_filter($reminders, function($r) use ($id) {
            return $r['id'] !== $id;
        });
        
        if (count($reminders) < $initialCount) {
            $this->saveRemindersToFile(array_values($reminders));
            return $this->success([
                'message' => 'Reminder deleted successfully'
            ]);
        } else {
            return $this->error('Reminder not found');
        }
    }
    
    private function checkReminders() {
        ob_start();
        $this->agent->checkAndSendReminders();
        $output = ob_get_clean();
        
        return $this->success([
            'message' => 'Reminders checked',
            'output' => $output
        ]);
    }
    
    private function loadRemindersFromFile() {
        $dbFile = __DIR__ . '/reminders.json';
        
        if (!file_exists($dbFile)) {
            return [];
        }
        
        $content = file_get_contents($dbFile);
        return json_decode($content, true) ?: [];
    }
    
    private function saveRemindersToFile($reminders) {
        $dbFile = __DIR__ . '/reminders.json';
        file_put_contents($dbFile, json_encode($reminders, JSON_PRETTY_PRINT));
    }
    
    private function success($data = []) {
        return json_encode([
            'success' => true,
            ...$data
        ]);
    }
    
    private function error($message) {
        return json_encode([
            'success' => false,
            'message' => $message
        ]);
    }
}

// Handle the request
$api = new ReminderAPI();
echo $api->handleRequest();
