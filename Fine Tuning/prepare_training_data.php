<?php
/**
 * Prepare Training Data for Google Gemini Fine-tuning
 * This script creates training data in JSONL format for fine-tuning
 */

// Sample training data for sentiment analysis
// Gemini format: text_input and output pairs
$trainingData = [
    [
        "text_input" => "Classify the sentiment: I absolutely love this product! It exceeded all my expectations.",
        "output" => "positive"
    ],
    [
        "text_input" => "Classify the sentiment: This is the worst experience I've ever had. Completely disappointed.",
        "output" => "negative"
    ],
    [
        "text_input" => "Classify the sentiment: The product is okay. Nothing special but it works.",
        "output" => "neutral"
    ],
    [
        "text_input" => "Classify the sentiment: Amazing quality and fast shipping! Highly recommend.",
        "output" => "positive"
    ],
    [
        "text_input" => "Classify the sentiment: Terrible customer service. They never responded to my emails.",
        "output" => "negative"
    ],
    [
        "text_input" => "Classify the sentiment: It's a decent product for the price. Does what it's supposed to do.",
        "output" => "neutral"
    ],
    [
        "text_input" => "Classify the sentiment: Fantastic! This has made my life so much easier.",
        "output" => "positive"
    ],
    [
        "text_input" => "Classify the sentiment: Not worth the money. Quality is very poor.",
        "output" => "negative"
    ],
    [
        "text_input" => "Classify the sentiment: The item arrived on time. It's what I expected.",
        "output" => "neutral"
    ],
    [
        "text_input" => "Classify the sentiment: Best purchase I've made this year! Couldn't be happier.",
        "output" => "positive"
    ],
    [
        "text_input" => "Classify the sentiment: Good value for money. Works as described.",
        "output" => "positive"
    ],
    [
        "text_input" => "Classify the sentiment: Completely broken on arrival. Disappointed.",
        "output" => "negative"
    ],
    [
        "text_input" => "Classify the sentiment: Standard product, meets basic requirements.",
        "output" => "neutral"
    ],
    [
        "text_input" => "Classify the sentiment: Outstanding! Exceeded expectations in every way!",
        "output" => "positive"
    ],
    [
        "text_input" => "Classify the sentiment: Poor quality materials. Broke after one week.",
        "output" => "negative"
    ]
];

// Save training data as JSONL file
$outputFile = 'training_data.jsonl';
$handle = fopen($outputFile, 'w');

foreach ($trainingData as $example) {
    fwrite($handle, json_encode($example) . "\n");
}

fclose($handle);

echo "✓ Training data saved to: {$outputFile}\n";
echo "✓ Total examples: " . count($trainingData) . "\n";
echo "✓ Format: Gemini text_input/output pairs\n";
echo "\nNext steps:\n";
echo "1. Run fine_tune.php to create and start tuning job\n";
echo "2. Monitor the tuning job status\n";
echo "3. Use the tuned model in inference_php.php\n";
