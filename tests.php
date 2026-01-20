<?php

// Include the main file with all classes
require_once 'starter.php';

// ---------------------------------------------------------
// MOCK/TEST STUBS
// ---------------------------------------------------------

/**
 * Mock mailer for testing EmailChannel
 * Captures calls without actually sending emails
 */
class TestMailer {
    public $lastAddress;
    public $lastSubject;
    public $lastBody;
    public $shouldFail = false;

    public function addAddress($email) {
        $this->lastAddress = $email;
    }

    public function setSubject($subject) {
        $this->lastSubject = $subject;
    }

    public function setBody($body) {
        $this->lastBody = $body;
    }

    public function send() {
        return !$this->shouldFail;
    }
}

/**
 * Test user repository for controlled testing
 */
class TestUserRepository implements UserRepositoryInterface {
    private $users = [];

    public function setUser($userId, $email, $phone) {
        $this->users[$userId] = [
            'id' => $userId,
            'email' => $email,
            'phone' => $phone
        ];
    }

    public function getUserById($userId) {
        return $this->users[$userId] ?? null;
    }
}

/**
 * Mock notification channel for testing
 */
class MockNotificationChannel implements NotificationChannelInterface {
    public $lastRecipient;
    public $lastMessage;
    public $sendResult = true;

    public function send($recipient, $message) {
        $this->lastRecipient = $recipient;
        $this->lastMessage = $message;
        return $this->sendResult;
    }
}

// ---------------------------------------------------------
// UNIT TESTS
// ---------------------------------------------------------

class NotificationTests {
    private $passedTests = 0;
    private $failedTests = 0;

    public function runAllTests() {
        echo "====== RUNNING NOTIFICATION TESTS ======\n\n";
        
        $this->testEmailChannelWithValidMailer();
        $this->testEmailChannelWithInjectedMailer();
        $this->testEmailChannelHandlesMailerFailure();
        $this->testSMSChannelSendsSuccessfully();
        $this->testNotificationManagerRegistersChannels();
        $this->testNotificationManagerSendsViaEmail();
        $this->testNotificationManagerSendsViaSMS();
        $this->testNotificationManagerRetursFalseForUnregisteredChannel();
        $this->testNotificationManagerHandlesMissingRecipient();
        $this->testNotificationManagerMultipleChannels();
        $this->testDependencyInjection();
        $this->testPolymorphism();

        echo "\n====== TEST SUMMARY ======\n";
        echo "Passed: {$this->passedTests}\n";
        echo "Failed: {$this->failedTests}\n";
        echo "Total: " . ($this->passedTests + $this->failedTests) . "\n";
    }

    private function testEmailChannelWithValidMailer() {
        echo "Test 1: EmailChannel sends with default mailer\n";
        $mailer = new TestMailer();
        $channel = new EmailChannel($mailer);
        $result = $channel->send("namrita.awasthi@gmail.com", "Test message");

        if ($result && $mailer->lastAddress === "namrita.awasthi@gmail.com") {
            echo "✓ PASSED\n\n";
            $this->passedTests++;
        } else {
            echo "✗ FAILED\n\n";
            $this->failedTests++;
        }
    }

    private function testEmailChannelWithInjectedMailer() {
        echo "Test 2: EmailChannel works with injected mailer\n";
        $mailer = new TestMailer();
        $channel = new EmailChannel($mailer);
        $channel->send("user@example.com", "Hello");

        if ($mailer->lastSubject === "New Alert" && $mailer->lastBody === "Hello") {
            echo "✓ PASSED\n\n";
            $this->passedTests++;
        } else {
            echo "✗ FAILED\n\n";
            $this->failedTests++;
        }
    }

    private function testEmailChannelHandlesMailerFailure() {
        echo "Test 3: EmailChannel handles mailer failure gracefully\n";
        $mailer = new TestMailer();
        $mailer->shouldFail = true;
        $channel = new EmailChannel($mailer);
        $result = $channel->send("user@example.com", "Test");

        if ($result === false) {
            echo "✓ PASSED\n\n";
            $this->passedTests++;
        } else {
            echo "✗ FAILED\n\n";
            $this->failedTests++;
        }
    }

    private function testSMSChannelSendsSuccessfully() {
        echo "Test 4: SMSChannel sends successfully\n";
        $channel = new SMSChannel("+1234567890");
        $result = $channel->send("user123", "Test SMS");

        if ($result === true) {
            echo "✓ PASSED\n\n";
            $this->passedTests++;
        } else {
            echo "✗ FAILED\n\n";
            $this->failedTests++;
        }
    }

    private function testNotificationManagerRegistersChannels() {
        echo "Test 5: NotificationManager registers channels\n";
        $repo = new TestUserRepository();
        $manager = new NotificationManager($repo);

        $channel = new MockNotificationChannel();
        $manager->registerChannel('test', $channel);

        $channels = $manager->getRegisteredChannels();
        if (in_array('test', $channels)) {
            echo "✓ PASSED\n\n";
            $this->passedTests++;
        } else {
            echo "✗ FAILED\n\n";
            $this->failedTests++;
        }
    }

    private function testNotificationManagerSendsViaEmail() {
        echo "Test 6: NotificationManager sends via Email channel\n";
        $repo = new TestUserRepository();
        $repo->setUser(101, "user101@example.com", "+1234567890");
        
        $manager = new NotificationManager($repo);
        $mailer = new TestMailer();
        $manager->registerChannel('email', new EmailChannel($mailer));

        $result = $manager->sendNotification('email', 101, "Test message");

        if ($result && $mailer->lastAddress === "user101@example.com") {
            echo "✓ PASSED\n\n";
            $this->passedTests++;
        } else {
            echo "✗ FAILED\n\n";
            $this->failedTests++;
        }
    }

    private function testNotificationManagerSendsViaSMS() {
        echo "Test 7: NotificationManager sends via SMS channel\n";
        $repo = new TestUserRepository();
        $repo->setUser(102, "user102@example.com", "+9876543210");
        
        $manager = new NotificationManager($repo);
        $smsChannel = new MockNotificationChannel();
        $manager->registerChannel('sms', $smsChannel);

        $result = $manager->sendNotification('sms', 102, "Test SMS");

        if ($result && $smsChannel->lastRecipient === "+9876543210") {
            echo "✓ PASSED\n\n";
            $this->passedTests++;
        } else {
            echo "✗ FAILED\n\n";
            $this->failedTests++;
        }
    }

    private function testNotificationManagerRetursFalseForUnregisteredChannel() {
        echo "Test 8: NotificationManager returns false for unregistered channel\n";
        $repo = new TestUserRepository();
        $repo->setUser(103, "user103@example.com", "+1111111111");
        
        $manager = new NotificationManager($repo);
        $result = $manager->sendNotification('nonexistent', 103, "Test");

        if ($result === false) {
            echo "✓ PASSED\n\n";
            $this->passedTests++;
        } else {
            echo "✗ FAILED\n\n";
            $this->failedTests++;
        }
    }

    private function testNotificationManagerHandlesMissingRecipient() {
        echo "Test 9: NotificationManager handles missing recipient\n";
        $repo = new TestUserRepository();
        $repo->setUser(104, "user104@example.com", null); // No phone
        
        $manager = new NotificationManager($repo);
        $manager->registerChannel('sms', new MockNotificationChannel());

        $result = $manager->sendNotification('sms', 104, "Test");

        if ($result === false) {
            echo "✓ PASSED\n\n";
            $this->passedTests++;
        } else {
            echo "✗ FAILED\n\n";
            $this->failedTests++;
        }
    }

    private function testNotificationManagerMultipleChannels() {
        echo "Test 10: NotificationManager handles multiple channels simultaneously\n";
        $repo = new TestUserRepository();
        $repo->setUser(105, "user105@example.com", "+5555555555");
        
        $manager = new NotificationManager($repo);
        
        $emailChannel = new MockNotificationChannel();
        $smsChannel = new MockNotificationChannel();
        
        $manager->registerChannel('email', $emailChannel);
        $manager->registerChannel('sms', $smsChannel);

        $manager->sendNotification('email', 105, "Email message");
        $manager->sendNotification('sms', 105, "SMS message");

        if ($emailChannel->lastMessage === "Email message" && 
            $smsChannel->lastMessage === "SMS message") {
            echo "✓ PASSED\n\n";
            $this->passedTests++;
        } else {
            echo "✗ FAILED\n\n";
            $this->failedTests++;
        }
    }

    private function testDependencyInjection() {
        echo "Test 11: Dependency injection allows swapping implementations\n";
        $repo = new TestUserRepository();
        $repo->setUser(106, "user106@example.com", "+6666666666");
        
        $manager = new NotificationManager($repo);
        
        // Create different channel implementations
        $channel1 = new MockNotificationChannel();
        $channel2 = new MockNotificationChannel();
        
        $manager->registerChannel('channel1', $channel1);
        $manager->registerChannel('channel2', $channel2);

        $manager->sendNotification('channel1', 106, "Message 1");
        $manager->sendNotification('channel2', 106, "Message 2");

        if ($channel1->lastMessage === "Message 1" && 
            $channel2->lastMessage === "Message 2") {
            echo "✓ PASSED\n\n";
            $this->passedTests++;
        } else {
            echo "✗ FAILED\n\n";
            $this->failedTests++;
        }
    }

    private function testPolymorphism() {
        echo "Test 12: Polymorphism - different channels implement same interface\n";
        $repo = new TestUserRepository();
        $repo->setUser(107, "user107@example.com", "+7777777777");
        
        $manager = new NotificationManager($repo);
        
        // All these implement NotificationChannelInterface
        $manager->registerChannel('email', new EmailChannel(new TestMailer()));
        $manager->registerChannel('sms', new SMSChannel("+7777777777"));
        $manager->registerChannel('mock', new MockNotificationChannel());

        $channels = $manager->getRegisteredChannels();
        
        if (count($channels) === 3 && 
            in_array('email', $channels) && 
            in_array('sms', $channels) && 
            in_array('mock', $channels)) {
            echo "✓ PASSED\n\n";
            $this->passedTests++;
        } else {
            echo "✗ FAILED\n\n";
            $this->failedTests++;
        }
    }
}

// ---------------------------------------------------------
// RUN THE TESTS
// ---------------------------------------------------------

$tests = new NotificationTests();
$tests->runAllTests();
