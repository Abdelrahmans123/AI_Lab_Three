# AI Day Three Projects

This directory contains two main AI-powered projects developed as part of the AI Day Three curriculum.

## Projects Overview

1.  **AI Reminder Agent (`/Agent`)**
    An intelligent reminder system driven by Google's Gemini AI. It understands natural language requests to schedule reminders and sends email notifications.

2.  **Gemini Model Fine Tuning (`/Fine Tuning`)**
    A comprehensive set of PHP scripts demonstrating how to fine-tune Google Gemini models for specific tasks (e.g., sentiment analysis), including data preparation, job creation, and inference.

## Prerequisites

Before running any project, ensure you have the following installed:
*   [PHP 7.4 or higher](https://www.php.net/downloads)
*   [Composer](https://getcomposer.org/) (for the Agent project)
*   A [Google Gemini API Key](https://aistudio.google.com/app/apikey)

---

## 1. AI Reminder Agent

### Installation

1.  Navigate to the Agent directory:
    ```bash
    cd Agent
    ```

2.  Install PHP dependencies:
    ```bash
    composer install
    ```

3.  Configure your environment:
    *   Copy `.env.example` to `.env`.
    *   Open `.env` and add your **GEMINI_API_KEY** and SMTP email credentials.

### Usage

**Windows:**
Start the PHP built-in server:
```bash
php -S localhost:8000
```

**Linux/Mac:**
Start the PHP built-in server:
```bash
php -S localhost:8000
```

Access the web interface at: **http://localhost:8000**

---

## 2. Gemini Model Fine Tuning

### Installation

1.  Navigate to the Fine Tuning directory:
    ```bash
    cd "Fine Tuning"
    ```

2.  Set your API Key environment variable:

    **Windows (PowerShell):**
    ```powershell
    $env:GEMINI_API_KEY="your-api-key-here"
    ```

    **Linux/Mac:**
    ```bash
    export GEMINI_API_KEY="your-api-key-here"
    ```

### Usage

Run the quick example to see the full fine-tuning workflow (prepare data -> fine tune -> test):

```bash
php quick_example_php.php
```

Or run individual steps:
*   **Prepare Data:** `php prepare_training_data.php`
*   **Create Tuning Job:** `php fine_tune.php auto`
*   **Test Model:** `php inference_php.php <tuned_model_name>`

---

## Troubleshooting

*   **API Key Errors**: Ensure your `GEMINI_API_KEY` is correct and has the necessary permissions.
*   **PHP Extensions**: Ensure `curl` and `openssl` extensions are enabled in your `php.ini`.
*   **Email Issues**: For the Agent, verify your SMTP settings (use App Password for Gmail).
