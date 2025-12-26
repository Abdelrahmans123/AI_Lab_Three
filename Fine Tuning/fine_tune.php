<?php
/**
 * Google Gemini Tuning Manager
 * This script handles creating tuning jobs and monitoring status
 */

class GeminiTuningManager {
    private $apiKey;
    private $apiBase = 'https://generativelanguage.googleapis.com/v1beta';
    
    public function __construct($apiKey) {
        $this->apiKey = $apiKey;
    }
    
    /**
     * Create a tuning job with inline training data
     */
    public function createTuningJob($trainingData, $baseModel = 'gemini-1.5-flash-001-tuning', $displayName = null) {
        // Prepare examples in Gemini format
        $examples = [];
        foreach ($trainingData as $item) {
            $examples[] = [
                'text_input' => $item['text_input'],
                'output' => $item['output']
            ];
        }
        
        $url = $this->apiBase . '/tunedModels?key=' . $this->apiKey;
        
        $data = [
            'display_name' => $displayName ?: 'sentiment-' . time(),
            'base_model' => 'models/' . $baseModel,
            'tuning_task' => [
                'hyperparameters' => [
                    'batch_size' => 4,
                    'learning_rate' => 0.001,
                    'epoch_count' => 5
                ],
                'training_data' => [
                    'examples' => [
                        'examples' => $examples
                    ]
                ]
            ]
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new Exception("Failed to create tuning job: " . $response);
        }
        
        return json_decode($response, true);
    }
    
    /**
     * Get tuning job status
     */
    public function getTuningStatus($tunedModelName) {
        $url = $this->apiBase . '/' . $tunedModelName . '?key=' . $this->apiKey;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new Exception("Failed to get tuning status: " . $response);
        }
        
        return json_decode($response, true);
    }
    
    /**
     * List all tuned models
     */
    public function listTunedModels($pageSize = 10) {
        $url = $this->apiBase . '/tunedModels?pageSize=' . $pageSize . '&key=' . $this->apiKey;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new Exception("Failed to list tuned models: " . $response);
        }
        
        return json_decode($response, true);
    }
    
    /**
     * Delete a tuned model
     */
    public function deleteTunedModel($tunedModelName) {
        $url = $this->apiBase . '/' . $tunedModelName . '?key=' . $this->apiKey;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new Exception("Failed to delete tuned model: " . $response);
        }
        
        return json_decode($response, true);
    }
}

// Example usage
if (php_sapi_name() === 'cli') {
    // Get API key from environment variable
    $apiKey = getenv('GEMINI_API_KEY');
    
    if (!$apiKey) {
        echo "Error: Please set GEMINI_API_KEY environment variable\n";
        echo "Get your key from: https://aistudio.google.com/app/apikey\n";
        echo "Example: \$env:GEMINI_API_KEY=\"your-api-key-here\"\n";
        exit(1);
    }
    
    $manager = new GeminiTuningManager($apiKey);
    
    echo "=== Google Gemini Tuning Manager ===\n\n";
    
    // Check for command line arguments
    if ($argc < 2) {
        echo "Usage:\n";
        echo "  php fine_tune.php create <training_file>        - Create tuning job\n";
        echo "  php fine_tune.php status <tuned_model_name>     - Check tuning status\n";
        echo "  php fine_tune.php list                          - List all tuned models\n";
        echo "  php fine_tune.php delete <tuned_model_name>     - Delete a tuned model\n";
        echo "  php fine_tune.php auto                          - Auto: load data + create job\n";
        exit(0);
    }
    
    $command = $argv[1];
    
    try {
        switch ($command) {
            case 'create':
                if ($argc < 3) {
                    echo "Error: Please provide training data file\n";
                    exit(1);
                }
                $trainingFile = $argv[2];
                
                if (!file_exists($trainingFile)) {
                    echo "Error: Training file not found: {$trainingFile}\n";
                    exit(1);
                }
                
                echo "Loading training data from: {$trainingFile}...\n";
                $lines = file($trainingFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                $trainingData = [];
                foreach ($lines as $line) {
                    $trainingData[] = json_decode($line, true);
                }
                
                echo "Creating tuning job with " . count($trainingData) . " examples...\n";
                $result = $manager->createTuningJob($trainingData);
                
                echo "✓ Tuning job created!\n";
                echo "Model Name: " . $result['name'] . "\n";
                echo "Status: " . $result['state'] . "\n";
                echo "\nMonitor: php fine_tune.php status " . $result['name'] . "\n";
                break;
                
            case 'status':
                if ($argc < 3) {
                    echo "Error: Please provide tuned model name\n";
                    echo "Example: php fine_tune.php status tunedModels/sentiment-123456\n";
                    exit(1);
                }
                $modelName = $argv[2];
                $result = $manager->getTuningStatus($modelName);
                
                echo "Model Name: " . $result['name'] . "\n";
                echo "Display Name: " . ($result['displayName'] ?? 'N/A') . "\n";
                echo "State: " . $result['state'] . "\n";
                echo "Base Model: " . $result['baseModel'] . "\n";
                
                if ($result['state'] === 'ACTIVE') {
                    echo "\n✓ Model ready! Use it in inference_php.php\n";
                    echo "php inference_php.php \"" . $result['name'] . "\"\n";
                } elseif ($result['state'] === 'CREATING') {
                    echo "\n⏳ Model is being created...\n";
                } elseif ($result['state'] === 'FAILED') {
                    echo "\n✗ Tuning failed!\n";
                }
                
                if (isset($result['tuningTask']['snapshots'])) {
                    echo "\nTraining Progress:\n";
                    foreach ($result['tuningTask']['snapshots'] as $snapshot) {
                        echo "  Epoch " . ($snapshot['epoch'] ?? '?') . ": ";
                        echo "Loss = " . ($snapshot['meanLoss'] ?? 'N/A') . "\n";
                    }
                }
                break;
                
            case 'list':
                $result = $manager->listTunedModels();
                
                if (empty($result['tunedModels'])) {
                    echo "No tuned models found.\n";
                } else {
                    echo "Your tuned models:\n\n";
                    foreach ($result['tunedModels'] as $model) {
                        echo "- Name: " . $model['name'] . "\n";
                        echo "  Display: " . ($model['displayName'] ?? 'N/A') . "\n";
                        echo "  State: " . $model['state'] . "\n";
                        echo "  Base: " . $model['baseModel'] . "\n";
                        echo "\n";
                    }
                }
                break;
                
            case 'delete':
                if ($argc < 3) {
                    echo "Error: Please provide tuned model name\n";
                    exit(1);
                }
                $modelName = $argv[2];
                $result = $manager->deleteTunedModel($modelName);
                echo "✓ Model deleted: {$modelName}\n";
                break;
                
            case 'auto':
                echo "Step 1: Loading training data...\n";
                $trainingFile = 'training_data.jsonl';
                
                if (!file_exists($trainingFile)) {
                    echo "Error: {$trainingFile} not found. Run prepare_training_data.php first.\n";
                    exit(1);
                }
                
                $lines = file($trainingFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                $trainingData = [];
                foreach ($lines as $line) {
                    $trainingData[] = json_decode($line, true);
                }
                echo "✓ Loaded " . count($trainingData) . " examples\n\n";
                
                echo "Step 2: Creating tuning job...\n";
                $jobResult = $manager->createTuningJob($trainingData, 'gemini-1.5-flash-001-tuning', 'sentiment-analyzer');
                echo "✓ Job created! Name: " . $jobResult['name'] . "\n";
                echo "State: " . $jobResult['state'] . "\n\n";
                
                echo "Monitor progress with:\n";
                echo "php fine_tune.php status " . $jobResult['name'] . "\n";
                break;
                
            default:
                echo "Unknown command: {$command}\n";
                exit(1);
        }
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
        exit(1);
    }
}
