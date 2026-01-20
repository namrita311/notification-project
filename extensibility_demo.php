<?php

// Include the main refactored code
require_once 'starter.php';

// ---------------------------------------------------------
// DEMONSTRATION: Adding New Channels Without Modifying NotificationManager
// ---------------------------------------------------------

echo "====== EXTENSIBILITY DEMONSTRATION ======\n";
echo "This shows how to add new notification channels\n";
echo "WITHOUT modifying the NotificationManager class\n\n";

// ---------------------------------------------------------
// EXAMPLE 1: Add Push Notification Channel
// ---------------------------------------------------------

echo "--- EXAMPLE 1: Push Notification Channel ---\n\n";

/**
 * New Push Notification Channel
 * Implements NotificationChannelInterface
 * Can be added to NotificationManager without any changes to that class
 */
class PushNotificationChannel implements NotificationChannelInterface {
    private $apiKey;

    public function __construct($apiKey = 'default-key') {
        $this->apiKey = $apiKey;
    }

    public function send($recipient, $message) {
        // In production, this would call Firebase, OneSignal, etc.
        echo "Push notification sent to device ID: $recipient\n";
        echo "Message: $message\n";
        echo "API Key used: {$this->apiKey}\n";
        return true;
    }
}

// Setup and use
$userRepository = new MockUserRepository();
$manager = new NotificationManager($userRepository);

// Register the new channel without modifying NotificationManager!
$manager->registerChannel('push', new PushNotificationChannel('firebase-key-123'));

echo "Sending push notification...\n";
$manager->sendNotification('push', 101, "You have a new message!");
echo "\n";

// ---------------------------------------------------------
// EXAMPLE 2: Add Slack Channel
// ---------------------------------------------------------

echo "--- EXAMPLE 2: Slack Channel ---\n\n";

/**
 * Slack Notification Channel
 * Another new channel that works seamlessly with existing code
 */
class SlackChannel implements NotificationChannelInterface {
    private $webhookUrl;

    public function __construct($webhookUrl = 'https://hooks.slack.com/services/YOUR/WEBHOOK/URL') {
        $this->webhookUrl = $webhookUrl;
    }

    public function send($recipient, $message) {
        // In production, this would call Slack API
        echo "Slack message posted to channel: $recipient\n";
        echo "Message: $message\n";
        echo "Webhook: {$this->webhookUrl}\n";
        return true;
    }
}

// Register Slack channel
$manager->registerChannel('slack', new SlackChannel());

echo "Sending Slack notification...\n";
$manager->sendNotification('slack', 101, "Important announcement!");
echo "\n";

// ---------------------------------------------------------
// EXAMPLE 3: Multiple Providers for Same Channel
// ---------------------------------------------------------

echo "--- EXAMPLE 3: SMS via Different Providers ---\n\n";

/**
 * SMS via Twilio
 */
class TwilioSMSChannel implements NotificationChannelInterface {
    private $accountSid;

    public function __construct($accountSid = 'twilio-account-123') {
        $this->accountSid = $accountSid;
    }

    public function send($recipient, $message) {
        echo "SMS sent via Twilio to: $recipient\n";
        echo "Message: $message\n";
        echo "Account: {$this->accountSid}\n";
        return true;
    }
}

/**
 * SMS via AWS SNS
 */
class AWSSmsSMSChannel implements NotificationChannelInterface {
    private $region;

    public function __construct($region = 'us-east-1') {
        $this->region = $region;
    }

    public function send($recipient, $message) {
        echo "SMS sent via AWS SNS to: $recipient\n";
        echo "Message: $message\n";
        echo "Region: {$this->region}\n";
        return true;
    }
}

// We can register multiple SMS providers and use them independently
$manager->registerChannel('sms_twilio', new TwilioSMSChannel());
$manager->registerChannel('sms_aws', new AWSSmsSMSChannel());

echo "Sending SMS via Twilio...\n";
$manager->sendNotification('sms_twilio', 101, "Your code is: 123456");

echo "\nSending SMS via AWS SNS...\n";
$manager->sendNotification('sms_aws', 101, "Your verification link: ...");
echo "\n";

// ---------------------------------------------------------
// EXAMPLE 4: View All Available Channels
// ---------------------------------------------------------

echo "--- EXAMPLE 4: All Registered Channels ---\n\n";

$channels = $manager->getRegisteredChannels();
echo "Total registered channels: " . count($channels) . "\n";
echo "Channels: " . implode(', ', $channels) . "\n\n";

// ---------------------------------------------------------
// BENEFITS DEMONSTRATED
// ---------------------------------------------------------

echo "====== BENEFITS OF THE REFACTORED DESIGN ======\n\n";

echo "1. DECOUPLING\n";
echo "   - NotificationManager is NOT dependent on any specific channel implementation\n";
echo "   - Adding new channels doesn't require modifying NotificationManager\n\n";

echo "2. POLYMORPHISM\n";
echo "   - All channels implement NotificationChannelInterface\n";
echo "   - NotificationManager treats all channels identically\n\n";

echo "3. DEPENDENCY INJECTION\n";
echo "   - Dependencies are injected via constructor\n";
echo "   - Easy to test with mock implementations\n";
echo "   - Easy to swap implementations at runtime\n\n";

echo "4. SCALABILITY\n";
echo "   - New channels can be added without changing existing code\n";
echo "   - Multiple implementations of the same channel (Twilio vs AWS SMS)\n";
echo "   - Open/Closed Principle: Open for extension, closed for modification\n\n";

echo "5. TESTABILITY\n";
echo "   - All dependencies can be mocked\n";
echo "   - Channels can be tested in isolation\n";
echo "   - Integration tests can verify NotificationManager behavior\n\n";

echo "====== END OF DEMONSTRATION ======\n";
