<?php

echo "🔧 Gmail SMTP Setup Helper\n\n";

echo "📋 Steps to complete Gmail SMTP setup:\n\n";

echo "1. 🔐 Enable 2-Factor Authentication:\n";
echo "   - Go to: https://myaccount.google.com/\n";
echo "   - Navigate to Security → 2-Step Verification\n";
echo "   - Enable if not already enabled\n\n";

echo "2. 🔑 Generate App Password:\n";
echo "   - Go to: https://myaccount.google.com/apppasswords\n";
echo "   - Or: Security → App passwords\n";
echo "   - Select 'Mail' and 'Other (Custom name)'\n";
echo "   - Enter 'RH Dashboard' as the name\n";
echo "   - Copy the 16-character password (remove spaces)\n\n";

echo "3. ✏️  Update .env file:\n";
echo "   - Open: .env\n";
echo "   - Find line 50: MAILER_DSN=smtp://benhassenilef20@gmail.com:REPLACE_WITH_APP_PASSWORD@smtp.gmail.com:587\n";
echo "   - Replace 'REPLACE_WITH_APP_PASSWORD' with your app password\n";
echo "   - Example: MAILER_DSN=smtp://benhassenilef20@gmail.com:abcdefghijklmnop@smtp.gmail.com:587\n\n";

echo "4. 🧪 Test the configuration:\n";
echo "   - Run: php test_mailer.php\n";
echo "   - Check if email is delivered to benhassenilef20@gmail.com\n\n";

// Check current configuration
$envFile = '.env';
if (file_exists($envFile)) {
    $content = file_get_contents($envFile);
    if (strpos($content, 'REPLACE_WITH_APP_PASSWORD') !== false) {
        echo "⚠️  Status: App password not yet configured\n";
        echo "   Please complete step 3 above\n\n";
    } else if (strpos($content, 'smtp.gmail.com') !== false) {
        echo "✅ Status: Gmail SMTP configured\n";
        echo "   Ready to test!\n\n";
    }
}

echo "🚀 Once configured, your RH file sharing will send emails to real recipients!\n";
echo "📧 All files will be delivered to: benhassenilef20@gmail.com\n";

?>
