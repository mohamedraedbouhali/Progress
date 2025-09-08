# Configure Real SMTP Server for Email Delivery

## Current Issue
Your application is using Mailtrap (testing service) which captures emails instead of delivering them to real recipients.

## Gmail SMTP Configuration

### Step 1: Enable 2-Factor Authentication
1. Go to [Google Account Settings](https://myaccount.google.com/)
2. Navigate to Security → 2-Step Verification
3. Enable 2-factor authentication

### Step 2: Generate App Password
1. Go to Security → App passwords
2. Select "Mail" and "Other (Custom name)"
3. Enter "RH Dashboard" as the name
4. Copy the generated 16-character password

### Step 3: Update .env File
Replace the current MAILER_DSN line with:
```
MAILER_DSN=smtp://benhassenilef20@gmail.com:YOUR_APP_PASSWORD@smtp.gmail.com:587
```

## Alternative: Outlook/Hotmail SMTP

### Step 1: Enable 2-Factor Authentication
1. Go to [Microsoft Account Security](https://account.microsoft.com/security)
2. Enable 2-factor authentication

### Step 2: Generate App Password
1. Go to Advanced security options → App passwords
2. Create new app password for "Mail"
3. Copy the generated password

### Step 3: Update .env File
```
MAILER_DSN=smtp://your-email@outlook.com:YOUR_APP_PASSWORD@smtp-mail.outlook.com:587
```

## Quick Setup Script
Run the following command to update your configuration:

```bash
# Backup current .env
cp .env .env.backup

# Update MAILER_DSN (replace YOUR_APP_PASSWORD with actual password)
# For Gmail:
sed -i 's/MAILER_DSN=.*/MAILER_DSN=smtp:\/\/benhassenilef20@gmail.com:YOUR_APP_PASSWORD@smtp.gmail.com:587/' .env

# Clear Symfony cache
php bin/console cache:clear
```

## Test Configuration
After updating, run:
```bash
php test_mailer.php
```

## Security Notes
- Never commit real passwords to version control
- Use environment variables for sensitive data
- App passwords are safer than regular passwords
- Consider using .env.local for local overrides
