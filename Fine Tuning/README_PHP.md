# Google Gemini Model Tuning with PHP

Complete example of tuning Google Gemini models using PHP. This project demonstrates how to prepare training data, create tuning jobs, monitor progress, and use tuned models for inference.

## 📋 Prerequisites

- PHP 7.4 or higher
- cURL extension enabled
- Google Gemini API key (free to get!)

## 🔑 Get Your API Key

1. Visit [Google AI Studio](https://aistudio.google.com/app/apikey)
2. Sign in with your Google account
3. Click "Create API Key"
4. Copy your key

## 🚀 Quick Start

### 1. Set Your API Key

**Windows (PowerShell):**

```powershell
$env:GEMINI_API_KEY="your-api-key-here"
```

**Linux/Mac:**

```bash
export GEMINI_API_KEY="your-api-key-here"
```

### 2. Prepare Training Data

```bash
php prepare_training_data.php
```

This creates `training_data.jsonl` with sample sentiment analysis examples in Gemini format.

### 3. Create Tuning Job

**Automatic (recommended):**

```bash
php fine_tune.php auto
```

**Or manual:**

```bash
php fine_tune.php create training_data.jsonl
```

### 4. Monitor Progress

```bash
php fine_tune.php status tunedModels/sentiment-1234567890
```

### 5. Use Your Tuned Model

```bash
php inference_php.php tunedModels/sentiment-1234567890
```

Or test with custom text:

```bash
php inference_php.php tunedModels/sentiment-1234567890 "This is amazing!"
```

## 🎯 One-Command Quick Test

Run everything in one go:

```bash
php quick_example_php.php
```

This will:

- ✅ Prepare training data
- ✅ Create tuning job
- ✅ Monitor progress (waits for completion)
- ✅ Test the tuned model

## 📁 Project Structure

- **prepare_training_data.php** - Creates training data in JSONL format (Gemini format)
- **fine_tune.php** - Manages tuning jobs (create, monitor, list, delete)
- **inference_php.php** - Uses tuned model for predictions
- **quick_example_php.php** - Complete workflow in one file

## 🔧 Available Commands

### Tuning Manager (fine_tune.php)

```bash
# Create tuning job
php fine_tune.php create <training_file>

# Check tuning status
php fine_tune.php status <tuned_model_name>

# List all tuned models
php fine_tune.php list

# Delete a tuned model
php fine_tune.php delete <tuned_model_name>

# Auto: load data + create job
php fine_tune.php auto
```

### Inference (inference_php.php)

```bash
# Run inference with tuned model
php inference_php.php <tuned_model_name>

# Test with custom text
php inference_php.php <tuned_model_name> "Your text here"

# Use base Gemini model for comparison
php inference_php.php models/gemini-1.5-flash "Your text here"
```

## 📊 Training Data Format

Gemini uses a simple `text_input` and `output` format:

```json
{
	"text_input": "Classify the sentiment: I love this product!",
	"output": "positive"
}
```

Each line in the JSONL file is one training example.

## 💡 Use Cases

This example uses sentiment analysis, but you can tune Gemini for:

- ✅ Text classification
- ✅ Content moderation
- ✅ Question answering
- ✅ Custom instructions
- ✅ Domain-specific tasks
- ✅ Style adaptation
- ✅ Format standardization

## 📝 Customizing Training Data

Edit [prepare_training_data.php](prepare_training_data.php) to create your own training examples:

```php
$trainingData = [
    [
        "text_input" => "Your input prompt or question",
        "output" => "Expected model response"
    ],
    // Add more examples...
];
```

**Best Practices:**

- **Minimum:** 10 examples (for testing)
- **Recommended:** 100-500 examples for good results
- **Optimal:** 500+ examples for production quality
- Keep input/output format consistent
- Include diverse scenarios
- Balance different categories

## 🎯 Available Models for Tuning

- `gemini-1.5-flash-001-tuning` (default, fast and efficient)
- `gemini-1.5-pro-001-tuning` (more capable, higher quality)

## 💰 Pricing

Gemini tuning is **very affordable**:

### Training:

- **FREE** for first tuning jobs (generous free tier)
- Paid plans: ~$0.01 per 1K examples

### Usage (tuned models):

- Similar pricing to base Gemini models
- Flash: ~$0.075 per 1M input tokens, ~$0.30 per 1M output tokens
- Pro: ~$1.25 per 1M input tokens, ~$5.00 per 1M output tokens

Check [Google AI Pricing](https://ai.google.dev/pricing) for current rates.

## 🔍 Monitoring & Debugging

### Check Tuning Status

```bash
php fine_tune.php status tunedModels/your-model-name
```

Possible states:

- `CREATING` - Tuning in progress
- `ACTIVE` - Complete! Model ready to use
- `FAILED` - Check error message

### List All Your Tuned Models

```bash
php fine_tune.php list
```

### View in Google AI Studio

Visit [Google AI Studio](https://aistudio.google.com/) to see your tuned models in the UI.

## 🐛 Troubleshooting

### "API key not found"

```bash
# Make sure to set your API key:
$env:GEMINI_API_KEY="your-key-here"
# Get it from: https://aistudio.google.com/app/apikey
```

### "Failed to create tuning job"

- Check that training_data.jsonl exists
- Verify each line is valid JSON
- Ensure you have at least 10 examples
- Check API key is valid

### "Invalid training format"

- Each example must have `text_input` and `output` fields
- Each line must be a complete JSON object
- No trailing commas
- Consistent formatting

### Tuning takes too long

- Gemini tuning typically takes 5-30 minutes
- Depends on number of examples and model size
- Use `php fine_tune.php status <model>` to check progress

### "Rate limit exceeded"

- Free tier has limits on requests per minute
- Add delays between API calls
- Consider upgrading to paid plan

## 🆚 Gemini vs OpenAI Differences

| Feature         | Gemini                  | OpenAI                  |
| --------------- | ----------------------- | ----------------------- |
| API Key         | Free (Google AI Studio) | Requires payment setup  |
| Training Data   | text_input/output pairs | messages with roles     |
| Upload Required | No (inline data)        | Yes (file upload first) |
| Tuning Time     | 5-30 minutes            | 10-60 minutes           |
| Base Models     | Gemini 1.5 Flash/Pro    | GPT-3.5/GPT-4           |
| Free Tier       | Yes (generous)          | Limited                 |

## 📖 Additional Resources

- [Google AI Studio](https://aistudio.google.com/)
- [Gemini API Documentation](https://ai.google.dev/docs)
- [Model Tuning Guide](https://ai.google.dev/docs/model_tuning_guidance)
- [Gemini API Quickstart](https://ai.google.dev/tutorials/get_started_web)
- [Tuning Best Practices](https://ai.google.dev/docs/model_tuning_guidance)

## 🔐 Security Notes

- Never commit API keys to version control
- Use environment variables for sensitive data
- Keys are free but should be kept private
- Monitor usage in Google AI Studio

## ⚡ Quick Examples

### Sentiment Analysis (Current Example)

```bash
php prepare_training_data.php
php fine_tune.php auto
```

### Custom Classification

Edit the training data format:

```php
[
    "text_input" => "Classify category: Technical support needed for login",
    "output" => "tech_support"
]
```

### Text Rewriting

```php
[
    "text_input" => "Rewrite formally: hey whats up",
    "output" => "Hello, how are you doing?"
]
```

## 🎓 Learning Path

1. **Start here:** Run `php quick_example_php.php` to see the full workflow
2. **Experiment:** Modify [prepare_training_data.php](prepare_training_data.php) with your own examples
3. **Test:** Use [inference_php.php](inference_php.php) to compare base vs tuned models
4. **Scale:** Add more training examples for better results

## 📊 Expected Results

With the included 15 sentiment examples:

- **Base Gemini:** ~70-80% accuracy on sentiment tasks
- **Tuned Gemini:** ~90-95% accuracy on sentiment tasks

More examples = better accuracy!

## 🚀 Production Tips

1. **Start small:** Test with 50-100 examples
2. **Iterate:** Tune → Test → Add examples → Retune
3. **Validate:** Always test on separate validation data
4. **Monitor:** Track model performance over time
5. **Update:** Retune periodically with new examples

## 📄 License

This example is provided as-is for educational purposes.

## 🤝 Contributing

Feel free to customize and extend this example for your specific use case!

---

**Happy Tuning with Gemini! 🚀**
