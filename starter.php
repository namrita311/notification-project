<?php

// ---------------------------------------------------------
// MOCK 3RD PARTY LIBRARY (DO NOT MODIFY THIS CLASS)
// ---------------------------------------------------------
class MockPHPMailer {
    public function addAddress($email) { /* ... */ }
    public function setSubject($subject) { /* ... */ }
    public function setBody($body) { /* ... */ }
    public function send() {
        return true; // Simulates successful send
    }
}

// ---------------------------------------------------------
// REFACTORED CODE: Decoupled, Polymorphic, and Testable
// ---------------------------------------------------------

/**
 * Interface for notification channels
 * Any notification mechanism must implement this contract
 */
interface NotificationChannelInterface {
    /**
     * Send a notification
     * @param string $recipient The recipient identifier (email, phone, user ID, etc.)
     * @param string $message The message content
     * @return bool True if successful, false otherwise
     */
    public function send($recipient, $message);
}

/**
 * Interface for user data retrieval
 * Abstracts database logic
 */
interface UserRepositoryInterface {
    /**
     * Get user contact information
     * @param int $userId
     * @return array User data with contact fields
     */
    public function getUserById($userId);
}

/**
 * Email notification channel
 * Wraps MockPHPMailer and implements NotificationChannelInterface
 */
class EmailChannel implements NotificationChannelInterface {
    private $mailer;

    public function __construct($mailer = null) {
        // Allow dependency injection or create default
        $this->mailer = $mailer ?? new MockPHPMailer();
    }

    public function send($recipient, $message) {
        try {
            $this->mailer->addAddress($recipient);
            $this->mailer->setSubject("New Alert");
            $this->mailer->setBody($message);
            
            if ($this->mailer->send()) {
                echo "Email sent to $recipient\n";
                return true;
            }
            echo "Failed to send email to $recipient.\n";
            return false;
        } catch (Exception $e) {
            echo "Email channel error: " . $e->getMessage() . "\n";
            return false;
        }
    }
}

/**
 * SMS notification channel (extensibility demonstration)
 * Shows how to add new channels without modifying NotificationManager
 */
class SMSChannel implements NotificationChannelInterface {
    private $phoneNumber;

    public function __construct($phoneNumber = null) {
        $this->phoneNumber = $phoneNumber;
    }

    public function send($recipient, $message) {
        // Simulates SMS sending (would use Twilio, AWS SNS, etc. in production)
        echo "SMS sent to $recipient (phone: {$this->phoneNumber}): $message\n";
        return true;
    }
}

/**
 * Mock user repository for demonstration
 * Implements the UserRepositoryInterface
 */
class MockUserRepository implements UserRepositoryInterface {
    public function getUserById($userId) {
        // Simulating a database call
        return [
            'id' => $userId,
            'email' => "user{$userId}@example.com",
            'phone' => "+1234567890"
        ];
    }
}

/**
 * Refactored NotificationManager
 * - Decoupled from specific implementations
 * - Uses dependency injection
 * - Agnostic to notification channels
 */
class NotificationManager {
    private $channels = [];
    private $userRepository;

    /**
     * Constructor with dependency injection
     * @param UserRepositoryInterface $userRepository
     */
    public function __construct(UserRepositoryInterface $userRepository) {
        $this->userRepository = $userRepository;
    }

    /**
     * Register a notification channel
     * @param string $name Channel identifier (e.g., 'email', 'sms')
     * @param NotificationChannelInterface $channel
     */
    public function registerChannel($name, NotificationChannelInterface $channel) {
        $this->channels[$name] = $channel;
    }

    /**
     * Send notification through a specific channel
     * @param string $channelName
     * @param int $userId
     * @param string $message
     * @return bool
     */
    public function sendNotification($channelName, $userId, $message) {
        if (!isset($this->channels[$channelName])) {
            echo "Channel '$channelName' not registered.\n";
            return false;
        }

        $user = $this->userRepository->getUserById($userId);
        
        // Determine recipient based on channel type
        $recipient = $this->getRecipientForChannel($channelName, $user);
        
        if (!$recipient) {
            echo "No recipient found for channel '$channelName'.\n";
            return false;
        }

        return $this->channels[$channelName]->send($recipient, $message);
    }

    /**
     * Helper method to extract correct recipient based on channel
     * @param string $channelName
     * @param array $user
     * @return string|null
     */
    private function getRecipientForChannel($channelName, $user) {
        switch ($channelName) {
            case 'email':
                return $user['email'] ?? null;
            case 'sms':
                return $user['phone'] ?? null;
            default:
                return null;
        }
    }

    /**
     * Get all registered channels
     * @return array
     */
    public function getRegisteredChannels() {
        return array_keys($this->channels);
    }
}

// ============================================================
// CLIENT CODE - Usage Examples
// ============================================================

// Setup
$userRepository = new MockUserRepository();
$manager = new NotificationManager($userRepository);

// Register channels
$manager->registerChannel('email', new EmailChannel());
$manager->registerChannel('sms', new SMSChannel('+1234567890'));

// Send notifications through different channels
echo "=== Email Notification ===\n";
$manager->sendNotification('email', 101, "Hello World via Email");

echo "\n=== SMS Notification ===\n";
$manager->sendNotification('sms', 101, "Hello World via SMS");

echo "\n=== Registered Channels ===\n";
echo "Available channels: " . implode(', ', $manager->getRegisteredChannels()) . "\n";