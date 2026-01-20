Technical Challenge: Refactoring for Extensibility

Context
One of our legacy modules, the NotificationManager, is tightly coupled to a specific email provider. 
We are planning to scale this module to support multiple channels (SMS, Push Notifications, Slack) and multiple providers (Twilio, Firebase) in the future.

The Problem
The current code provided in starter.php is rigid. 
Adding a new notification channel requires modifying the core class, which risks breaking existing functionality. 
It also instantiates dependencies directly, making unit testing impossible.

The Task
Refactor the provided code to be modular, testable, and extensible.

Requirements:
Decoupling: Remove the hard dependency on MockPHPMailer.
Polymorphism: Use Interfaces to allow different notification channels (e.g., Email, SMS) to be swapped easily.
Dependency Injection: The NotificationManager should not instantiate its dependencies internally.
Scalability: Demonstrate how you would add an "SMS" channel without modifying your new NotificationManager class.
Testability: write some unit tests or integration tests which can test your new classes and functions.

Before the interview :
- Upload your code on a private git repo. 
- invite gargi.das@xait.com to the repo. 
- We will go through the solution in the interview