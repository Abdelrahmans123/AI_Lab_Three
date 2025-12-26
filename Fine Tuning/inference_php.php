<?php
/**
 * Inference with Tuned Gemini Model
 * This script demonstrates how to use your tuned Gemini model for predictions
 */

class GeminiInference {
    private $apiKey;
    private $apiBase = 'https://generativelanguage.googleapis.com/v1beta';
    
    public function __construct($apiKey) {
        $this->apiKey = $apiKey;
    }
    
    /**
     * Make a prediction using the tuned model
     */
    public function generateContent($modelName, $prompt, $temperature = 0.7, $maxTokens = 100) {
        $url = $this->apiBase . '/' . $modelName . ':generateContent?key=' . $this->apiKey;
        
        $data = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature' => $temperature,
                'maxOutputTokens' => $maxTokens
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
            throw new Exception("API request failed: " . $response);
        }
        
        return json_decode($response, true);
    }
    
    /**
     * Analyze sentiment of text
     */
    public function analyzeSentiment($modelName, $text) {
        $prompt = "Classify the sentiment: " . $text;
        return $this->generateContent($modelName, $prompt, 0.3, 10);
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
    
    $inference = new GeminiInference($apiKey);
    
    echo "=== Tuned Gemini Model Inference ===\n\n";
    
    // Get model name from command line or use default
    if ($argc < 2) {
        echo "Usage: php inference_php.php <tuned_model_name> [\"text to analyze\"]\n";
        echo "Example: php inference_php.php tunedModels/sentiment-1234567890\n\n";
        echo "Or test with default model (gemini-1.5-flash):\n";
        echo "php inference_php.php models/gemini-1.5-flash \"This product is amazing!\"\n";
        exit(0);
    }
    
    $model = $argv[1];
    
    // Test examples
    $testTexts = [
        "This product is absolutely fantastic! Best purchase ever!",
        "I'm very disappointed with the quality. Would not recommend.",
        "It's okay. Does the job but nothing special.",
        "Terrible experience. Customer service was rude and unhelpful.",
        "Love it! Exceeded all my expectations!",
        "The product arrived damaged and support hasn't responded."
    ];
    
    // Use custom text if provided
    if ($argc >= 3) {
        $testTexts = [$argv[2]];
    }
    
    echo "Using model: {$model}\n";
    echo str_repeat("=", 60) . "\n\n";
    
    try {
        foreach ($testTexts as $index => $text) {
            echo "Test #" . ($index + 1) . "\n";
            echo "Input: {$text}\n";
            
            $result = $inference->analyzeSentiment($model, $text);
            
            if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
                $sentiment = trim($result['candidates'][0]['content']['parts'][0]['text']);
                echo "Sentiment: {$sentiment}\n";
                
                if (isset($result['usageMetadata'])) {
                    $tokens = $result['usageMetadata']['totalTokenCount'] ?? 'N/A';
                    echo "Tokens used: {$tokens}\n";
                }
            } else {
                echo "Error: No response from model\n";
                echo "Response: " . json_encode($result) . "\n";
            }
            
            echo str_repeat("-", 60) . "\n\n";
            
            // Add a small delay to avoid rate limiting
            if (count($testTexts) > 1) {
                usleep(500000); // 0.5 second delay
            }
        }
        
        echo "✓ Inference completed successfully!\n";
        
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
        exit(1);
    }
}
