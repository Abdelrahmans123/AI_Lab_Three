# AI Reminder Agent

An intelligent reminder system powered by Google's Gemini AI that understands natural language and sends email notifications.

## Features

- 🤖 **AI-Powered**: Uses Gemini AI to parse natural language reminder requests
- 📧 **Email Notifications**: Sends email reminders via SMTP
- 🕌 **Prayer Reminders**: Built-in support for Islamic prayer times
- 🔄 **Recurring Reminders**: Support for daily and one-time reminders
- 🎨 **Modern UI**: Beautiful, responsive web interface
- 📊 **Dashboard**: Visual statistics and filtering options

## Requirements

- PHP 7.4 or higher
- Composer
- Gmail account (or other SMTP service)
- Gemini API Key

## Installation

1. **Install Dependencies**

   ```bash
   composer install
   ```

2. **Configure Environment**
   - Copy `.env.example` to `.env`
   - Get a Gemini API key from: https://makersuite.google.com/app/apikey
   - For Gmail, create an App Password: https://myaccount.google.com/apppasswords
   - Update `.env` with your credentials:
     ```
     GEMINI_API_KEY=your_api_key
     EMAIL_FROM=your_email@gmail.com
     EMAIL_TO=recipient@gmail.com
     SMTP_USERNAME=your_email@gmail.com
     SMTP_PASSWORD=your_app_password
     ```

## Usage

### Start the Web Server

**Windows:**

```bash
start.bat
```

**Linux/Mac:**

```bash
php -S localhost:8000
```

Then open your browser to: **http://localhost:8000**

### Web Interface

1. Type a natural language reminder in the text box:

   - "Remind me to call mom at 3pm"
   - "Remind me to pray on every prayer"
   - "Remind me to take medicine at 9am daily"

2. View and manage your reminders in the dashboard
3. Filter by category (Prayer/General) or recurrence (Daily/Once)
4. Delete reminders you no longer need

### Command Line Interface

**Create a reminder:**

```bash
php aiAgent.php create "Remind me to pray on every prayer"
```

**Check and send due reminders:**

```bash
php aiAgent.php check
```

**List all reminders:**

```bash
php aiAgent.php list
```

**Delete a reminder:**

```bash
php aiAgent.php delete <reminder_id>
```

### Automated Checking (Cron Job)

To automatically check and send reminders, set up a cron job:

**Linux/Mac:**

```bash
# Edit crontab
crontab -e

# Add this line to check every minute
* * * * * cd /path/to/project && php aiAgent.php check
```

**Windows (Task Scheduler):**

1. Open Task Scheduler
2. Create Basic Task
3. Set trigger: Daily, repeat every 1 minute
4. Action: Start a program
5. Program: `php`
6. Arguments: `aiAgent.php check`
7. Start in: `D:\ITI\Week 19\AI\Day Three\Agent`

## Project Structure

```
.
├── index.html          # Web UI
├── styles.css          # Styles
├── app.js             # Frontend JavaScript
├── api.php            # REST API endpoint
├── aiAgent.php        # Core reminder agent
├── reminders.json     # Reminder database
├── composer.json      # PHP dependencies
├── .env               # Environment configuration
└── vendor/            # Dependencies
```

## API Endpoints

### Create Reminder

```
POST /api.php?action=create
Body: userInput=Remind me to call mom at 3pm
```

### List Reminders

```
GET /api.php?action=list
```

### Delete Reminder

```
POST /api.php?action=delete
Body: id=<reminder_id>
```

### Check Reminders

```
GET /api.php?action=check
```

## Troubleshooting

### "API not found" error

Make sure you're running the app through a PHP server (http://localhost:8000), not opening the HTML file directly (file://).

### Email not sending

- Check your SMTP credentials in `.env`
- For Gmail, use an App Password, not your regular password
- Make sure "Less secure app access" is enabled (if not using App Password)

### Reminders not being sent

- Set up a cron job or Task Scheduler to run `php aiAgent.php check` regularly
- Check that reminder times are set correctly

## License

MIT License

## Support

For issues or questions, please check the configuration and make sure all dependencies are installed.
