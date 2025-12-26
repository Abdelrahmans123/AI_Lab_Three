<?php
/**
 * Quick Example - Complete Gemini Tuning Workflow in One File
 * Demonstrates: prepare data, create tuning job, monitor, and test inference
 */

// Configuration
$GEMINI_API_KEY = getenv('GEMINI_API_KEY');

if (!$GEMINI_API_KEY) {
    die("Error: Set GEMINI_API_KEY environment variable first\nGet it from: https://aistudio.google.com/app/apikey\n");
}

echo "╔══════════════════════════════════════════════════════════╗\n";
echo "║     Google Gemini Tuning Quick Example (PHP)            ║\n";
echo "╚══════════════════════════════════════════════════════════╝\n\n";

// ============================================================
// STEP 1: Prepare Training Data
// ============================================================
echo "📝 Step 1: Preparing training data...\n";

$trainingExamples = [
    [
        "text_input" => "Classify the sentiment: I absolutely love this! Best ever!",
        "output" => "positive"
    ],
    [
        "text_input" => "Classify the sentiment: This is terrible. Very disappointed.",
        "output" => "negative"
    ],
    [
        "text_input" => "Classify the sentiment: It's okay, nothing special.",
        "output" => "neutral"
    ],
    [
        "text_input" => "Classify the sentiment: Fantastic! Highly recommend!",
        "output" => "positive"
    ],
    [
        "text_input" => "Classify the sentiment: Worst purchase ever. Total waste.",
        "output" => "negative"
    ],
    [
        "text_input" => "Classify the sentiment: Average product, does the job.",
        "output" => "neutral"
    ],
    [
        "text_input" => "Classify the sentiment: Amazing quality! Very happy!",
        "output" => "positive"
    ],
    [
        "text_input" => "Classify the sentiment: Poor service. Not satisfied.",
        "output" => "negative"
    ],
    [
        "text_input" => "Classify the sentiment: Standard quality, meets expectations.",
        "output" => "neutral"
    ],
    [
        "text_input" => "Classify the sentiment: Excellent! Exceeded expectations!",
        "output" => "positive"
    ]
];

// Save to file
$trainingFile = 'quick_training.jsonl';
$handle = fopen($trainingFile, 'w');
foreach ($trainingExamples as $example) {
    fwrite($handle, json_encode($example) . "\n");
}
fclose($handle);

echo "   ✓ Created {$trainingFile} with " . count($trainingExamples) . " examples\n\n";

// ============================================================
// STEP 2: Create Tuning Job
// ============================================================
echo "🔧 Step 2: Creating tuning job with Google Gemini...\n";

$createJobUrl = 'https://generativelanguage.googleapis.com/v1beta/tunedModels?key=' . $GEMINI_API_KEY;

// Prepare examples
$examples = [];
foreach ($trainingExamples as $item) {
    $examples[] = [
        'text_input' => $item['text_input'],
        'output' => $item['output']
    ];
}

$jobData = json_encode([
    'display_name' => 'quick-sentiment-' . time(),
    'base_model' => 'models/gemini-1.5-flash-001-tuning',
    'tuning_task' => [
        'hyperparameters' => [
            'batch_size' => 2,
            'learning_rate' => 0.001,
            'epoch_count' => 5
        ],
        'training_data' => [
            'examples' => [
                'examples' => $examples
            ]
        ]
    ]
]);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $createJobUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $jobData);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json'
]);

$jobResponse = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    die("   ✗ Job creation failed: {$jobResponse}\n");
}

$jobData = json_decode($jobResponse, true);
$tunedModelName = $jobData['name'];

echo "   ✓ Tuning job created!\n";
echo "   Model Name: {$tunedModelName}\n";
echo "   State: " . $jobData['state'] . "\n";
echo "   Base Model: " . $jobData['baseModel'] . "\n\n";

// ============================================================
// STEP 3: Monitor Tuning Progress
// ============================================================
echo "⏳ Step 3: Monitoring tuning progress...\n";
echo "   (This typically takes 5-30 minutes depending on data size)\n\n";

$maxAttempts = 60; // Check for up to 30 minutes
$attempt = 0;
$isReady = false;

while ($attempt < $maxAttempts) {
    $statusUrl = "https://generativelanguage.googleapis.com/v1beta/{$tunedModelName}?key={$GEMINI_API_KEY}";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $statusUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);
    
    $statusResponse = curl_exec($ch);
    curl_close($ch);
    
    $statusData = json_decode($statusResponse, true);
    $currentState = $statusData['state'];
    
    echo "   [" . date('H:i:s') . "] State: {$currentState}";
    
    if (isset($statusData['tuningTask']['snapshots'])) {
        $lastSnapshot = end($statusData['tuningTask']['snapshots']);
        if (isset($lastSnapshot['epoch'])) {
            echo " (Epoch: " . $lastSnapshot['epoch'] . ")";
        }
    }
    echo "\n";
    
    if ($currentState === 'ACTIVE') {
        echo "\n   ✓ Tuning completed successfully!\n";
        echo "   Model is ready: {$tunedModelName}\n\n";
        $isReady = true;
        break;
    } elseif ($currentState === 'FAILED') {
        echo "\n   ✗ Tuning failed!\n";
        exit(1);
    }
    
    $attempt++;
    if ($attempt < $maxAttempts) {
        sleep(30); // Wait 30 seconds before checking again
    }
}

if (!$isReady) {
    echo "\n   ⚠ Tuning still in progress. Check status later with:\n";
    echo "   php fine_tune.php status {$tunedModelName}\n\n";
    echo "Once complete, test with:\n";
    echo "   php inference_php.php {$tunedModelName}\n\n";
    exit(0);
}

// ============================================================
// STEP 4: Test the Tuned Model
// ============================================================
echo "🧪 Step 4: Testing tuned model...\n\n";

$testCases = [
    "This is amazing! I love it!",
    "Terrible quality. Very upset.",
    "It's average, does the job."
];

foreach ($testCases as $index => $testText) {
    echo "   Test " . ($index + 1) . ": \"{$testText}\"\n";
    
    $inferenceUrl = "https://generativelanguage.googleapis.com/v1beta/{$tunedModelName}:generateContent?key={$GEMINI_API_KEY}";
    
    $inferenceData = json_encode([
        'contents' => [
            [
                'parts' => [
                    ['text' => "Classify the sentiment: {$testText}"]
                ]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.3,
            'maxOutputTokens' => 10
        ]
    ]);
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $inferenceUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $inferenceData);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);
    
    $inferenceResponse = curl_exec($ch);
    curl_close($ch);
    
    $inferenceResult = json_decode($inferenceResponse, true);
    
    if (isset($inferenceResult['candidates'][0]['content']['parts'][0]['text'])) {
        $prediction = trim($inferenceResult['candidates'][0]['content']['parts'][0]['text']);
        echo "   → Prediction: {$prediction}\n\n";
    } else {
        echo "   → Error in response\n\n";
    }
    
    // Small delay to avoid rate limits
    usleep(500000);
}

// ============================================================
// Summary
// ============================================================
echo "╔══════════════════════════════════════════════════════════╗\n";
echo "║                    🎉 SUCCESS! 🎉                       ║\n";
echo "╚══════════════════════════════════════════════════════════╝\n\n";

echo "Summary:\n";
echo "  • Training file: {$trainingFile}\n";
echo "  • Tuned model: {$tunedModelName}\n";
echo "  • Status: ACTIVE (Ready to use)\n\n";

echo "Next steps:\n";
echo "  • Use the model: php inference_php.php {$tunedModelName}\n";
echo "  • List all models: php fine_tune.php list\n";
echo "  • Add more training examples for better accuracy\n\n";

echo "Resources:\n";
echo "  • Google AI Studio: https://aistudio.google.com/\n";
echo "  • Gemini API Docs: https://ai.google.dev/docs\n";
echo "  • Tuning Guide: https://ai.google.dev/docs/model_tuning_guidance\n\n";
