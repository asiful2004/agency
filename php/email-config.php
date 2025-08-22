<?php
/**
 * Email Configuration for Arodx Agency Contact Form
 * Handles email settings and SMTP configuration
 */

// Prevent direct access
if (!defined('ALLOW_INCLUDE')) {
    die('Direct access not permitted');
}

// ===== EMAIL CONFIGURATION =====

/**
 * Email settings - Configure based on your hosting environment
 */
class EmailConfig {
    
    // Basic email settings
    const DEFAULT_FROM_EMAIL = 'noreply@arodx.com';
    const DEFAULT_FROM_NAME = 'Arodx Agency';
    const ADMIN_EMAIL = 'info@arodx.com';
    const REPLY_TO_EMAIL = 'info@arodx.com';
    
    // SMTP settings (if using SMTP instead of PHP mail())
    const USE_SMTP = false; // Set to true to use SMTP
    const SMTP_HOST = 'smtp.gmail.com'; // Your SMTP server
    const SMTP_PORT = 587; // SMTP port (587 for TLS, 465 for SSL)
    const SMTP_SECURITY = 'tls'; // 'tls', 'ssl', or false for no encryption
    const SMTP_USERNAME = ''; // Your SMTP username
    const SMTP_PASSWORD = ''; // Your SMTP password (use environment variable in production)
    
    // Email templates directory
    const TEMPLATE_DIR = __DIR__ . '/email-templates/';
    
    /**
     * Get email configuration from environment or defaults
     */
    public static function getConfig() {
        return [
            'from_email' => getenv('FROM_EMAIL') ?: self::DEFAULT_FROM_EMAIL,
            'from_name' => getenv('FROM_NAME') ?: self::DEFAULT_FROM_NAME,
            'admin_email' => getenv('ADMIN_EMAIL') ?: self::ADMIN_EMAIL,
            'reply_to' => getenv('REPLY_TO_EMAIL') ?: self::REPLY_TO_EMAIL,
            'use_smtp' => getenv('USE_SMTP') === 'true' ?: self::USE_SMTP,
            'smtp_host' => getenv('SMTP_HOST') ?: self::SMTP_HOST,
            'smtp_port' => getenv('SMTP_PORT') ?: self::SMTP_PORT,
            'smtp_security' => getenv('SMTP_SECURITY') ?: self::SMTP_SECURITY,
            'smtp_username' => getenv('SMTP_USERNAME') ?: self::SMTP_USERNAME,
            'smtp_password' => getenv('SMTP_PASSWORD') ?: self::SMTP_PASSWORD,
        ];
    }
    
    /**
     * Validate email configuration
     */
    public static function validateConfig() {
        $config = self::getConfig();
        $errors = [];
        
        if (!filter_var($config['from_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid from_email address';
        }
        
        if (!filter_var($config['admin_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid admin_email address';
        }
        
        if ($config['use_smtp']) {
            if (empty($config['smtp_host'])) {
                $errors[] = 'SMTP host is required when using SMTP';
            }
            
            if (empty($config['smtp_username'])) {
                $errors[] = 'SMTP username is required when using SMTP';
            }
            
            if (empty($config['smtp_password'])) {
                $errors[] = 'SMTP password is required when using SMTP';
            }
        }
        
        return $errors;
    }
}

/**
 * Enhanced email sending class with SMTP support
 */
class EmailSender {
    private $config;
    
    public function __construct() {
        $this->config = EmailConfig::getConfig();
        
        // Validate configuration
        $errors = EmailConfig::validateConfig();
        if (!empty($errors)) {
            throw new Exception('Email configuration errors: ' . implode(', ', $errors));
        }
    }
    
    /**
     * Send email using PHP mail() or SMTP
     */
    public function send($to, $subject, $message, $headers = []) {
        if ($this->config['use_smtp']) {
            return $this->sendSMTP($to, $subject, $message, $headers);
        } else {
            return $this->sendMail($to, $subject, $message, $headers);
        }
    }
    
    /**
     * Send email using PHP mail() function
     */
    private function sendMail($to, $subject, $message, $customHeaders = []) {
        $headers = [
            'From: ' . $this->config['from_name'] . ' <' . $this->config['from_email'] . '>',
            'Reply-To: ' . $this->config['reply_to'],
            'Content-Type: text/html; charset=UTF-8',
            'MIME-Version: 1.0',
            'X-Mailer: PHP/' . phpversion(),
            'X-Priority: 3',
            'Date: ' . date('r'),
            'Message-ID: <' . md5(uniqid()) . '@' . $_SERVER['HTTP_HOST'] . '>'
        ];
        
        // Merge custom headers
        $headers = array_merge($headers, $customHeaders);
        
        // Send email
        return mail($to, $subject, $message, implode("\r\n", $headers));
    }
    
    /**
     * Send email using SMTP (basic implementation)
     * For production use, consider using a proper SMTP library like PHPMailer or SwiftMailer
     */
    private function sendSMTP($to, $subject, $message, $customHeaders = []) {
        // This is a basic SMTP implementation
        // For production, use PHPMailer or similar library
        
        $socket = fsockopen($this->config['smtp_host'], $this->config['smtp_port'], $errno, $errstr, 30);
        if (!$socket) {
            throw new Exception("Failed to connect to SMTP server: $errstr ($errno)");
        }
        
        // Read server response
        fgets($socket, 256);
        
        // Send EHLO command
        fputs($socket, "EHLO " . $_SERVER['HTTP_HOST'] . "\r\n");
        fgets($socket, 256);
        
        // Start TLS if required
        if ($this->config['smtp_security'] === 'tls') {
            fputs($socket, "STARTTLS\r\n");
            fgets($socket, 256);
            stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            
            // Send EHLO again after TLS
            fputs($socket, "EHLO " . $_SERVER['HTTP_HOST'] . "\r\n");
            fgets($socket, 256);
        }
        
        // Authenticate
        fputs($socket, "AUTH LOGIN\r\n");
        fgets($socket, 256);
        fputs($socket, base64_encode($this->config['smtp_username']) . "\r\n");
        fgets($socket, 256);
        fputs($socket, base64_encode($this->config['smtp_password']) . "\r\n");
        fgets($socket, 256);
        
        // Send mail
        fputs($socket, "MAIL FROM: <" . $this->config['from_email'] . ">\r\n");
        fgets($socket, 256);
        fputs($socket, "RCPT TO: <$to>\r\n");
        fgets($socket, 256);
        fputs($socket, "DATA\r\n");
        fgets($socket, 256);
        
        // Email headers and body
        $headers = [
            'From: ' . $this->config['from_name'] . ' <' . $this->config['from_email'] . '>',
            'To: ' . $to,
            'Subject: ' . $subject,
            'Reply-To: ' . $this->config['reply_to'],
            'Content-Type: text/html; charset=UTF-8',
            'MIME-Version: 1.0',
            'Date: ' . date('r'),
            'Message-ID: <' . md5(uniqid()) . '@' . $_SERVER['HTTP_HOST'] . '>'
        ];
        
        $headers = array_merge($headers, $customHeaders);
        
        $emailData = implode("\r\n", $headers) . "\r\n\r\n" . $message . "\r\n.\r\n";
        fputs($socket, $emailData);
        fgets($socket, 256);
        
        // Close connection
        fputs($socket, "QUIT\r\n");
        fclose($socket);
        
        return true;
    }
    
    /**
     * Load email template
     */
    public function loadTemplate($templateName, $variables = []) {
        $templateFile = EmailConfig::TEMPLATE_DIR . $templateName . '.html';
        
        if (!file_exists($templateFile)) {
            throw new Exception("Email template not found: $templateName");
        }
        
        $template = file_get_contents($templateFile);
        
        // Replace variables in template
        foreach ($variables as $key => $value) {
            $template = str_replace('{' . $key . '}', $value, $template);
        }
        
        return $template;
    }
    
    /**
     * Send email using template
     */
    public function sendTemplate($to, $subject, $templateName, $variables = []) {
        $message = $this->loadTemplate($templateName, $variables);
        return $this->send($to, $subject, $message);
    }
}

/**
 * Email validation and testing utilities
 */
class EmailValidator {
    
    /**
     * Validate email address format
     */
    public static function isValid($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Check if email domain exists
     */
    public static function domainExists($email) {
        $domain = substr(strrchr($email, "@"), 1);
        return checkdnsrr($domain, "MX") || checkdnsrr($domain, "A");
    }
    
    /**
     * Check if email is from a disposable email service
     */
    public static function isDisposable($email) {
        $disposableDomains = [
            '10minutemail.com', 'guerrillamail.com', 'mailinator.com',
            'temp-mail.org', 'throwaway.email', 'yopmail.com'
        ];
        
        $domain = substr(strrchr($email, "@"), 1);
        return in_array(strtolower($domain), $disposableDomains);
    }
    
    /**
     * Comprehensive email validation
     */
    public static function validate($email, $checkDomain = true, $checkDisposable = true) {
        $errors = [];
        
        if (!self::isValid($email)) {
            $errors[] = 'Invalid email format';
        }
        
        if ($checkDomain && !self::domainExists($email)) {
            $errors[] = 'Email domain does not exist';
        }
        
        if ($checkDisposable && self::isDisposable($email)) {
            $errors[] = 'Disposable email addresses are not allowed';
        }
        
        return empty($errors) ? true : $errors;
    }
}

/**
 * Email queue management for high-volume sites
 */
class EmailQueue {
    private $queueFile;
    
    public function __construct($queueFile = 'email_queue.json') {
        $this->queueFile = $queueFile;
    }
    
    /**
     * Add email to queue
     */
    public function add($to, $subject, $message, $priority = 'normal') {
        $queue = $this->getQueue();
        $queue[] = [
            'id' => uniqid(),
            'to' => $to,
            'subject' => $subject,
            'message' => $message,
            'priority' => $priority,
            'queued_at' => date('c'),
            'attempts' => 0,
            'status' => 'pending'
        ];
        
        return $this->saveQueue($queue);
    }
    
    /**
     * Process email queue
     */
    public function process($batchSize = 10) {
        $queue = $this->getQueue();
        $processed = 0;
        $emailSender = new EmailSender();
        
        foreach ($queue as $index => $email) {
            if ($processed >= $batchSize) break;
            if ($email['status'] !== 'pending') continue;
            
            try {
                $success = $emailSender->send($email['to'], $email['subject'], $email['message']);
                
                if ($success) {
                    $queue[$index]['status'] = 'sent';
                    $queue[$index]['sent_at'] = date('c');
                } else {
                    $queue[$index]['attempts']++;
                    if ($queue[$index]['attempts'] >= 3) {
                        $queue[$index]['status'] = 'failed';
                    }
                }
                
                $processed++;
                
            } catch (Exception $e) {
                $queue[$index]['attempts']++;
                $queue[$index]['last_error'] = $e->getMessage();
                
                if ($queue[$index]['attempts'] >= 3) {
                    $queue[$index]['status'] = 'failed';
                }
            }
        }
        
        $this->saveQueue($queue);
        return $processed;
    }
    
    /**
     * Get email queue
     */
    private function getQueue() {
        if (!file_exists($this->queueFile)) {
            return [];
        }
        
        $content = file_get_contents($this->queueFile);
        return json_decode($content, true) ?: [];
    }
    
    /**
     * Save email queue
     */
    private function saveQueue($queue) {
        return file_put_contents($this->queueFile, json_encode($queue, JSON_PRETTY_PRINT)) !== false;
    }
}

// ===== UTILITY FUNCTIONS =====

/**
 * Get environment variable with fallback
 */
function getEmailEnv($key, $default = null) {
    $value = getenv($key);
    return $value !== false ? $value : $default;
}

/**
 * Test email configuration
 */
function testEmailConfig() {
    try {
        $config = EmailConfig::getConfig();
        $errors = EmailConfig::validateConfig();
        
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
        
        // Try to send a test email
        $emailSender = new EmailSender();
        $testResult = $emailSender->send(
            $config['admin_email'],
            'Email Configuration Test',
            '<p>This is a test email to verify your email configuration is working.</p>'
        );
        
        return [
            'success' => $testResult,
            'message' => $testResult ? 'Email configuration is working' : 'Failed to send test email',
            'config' => array_filter($config, function($key) {
                return !in_array($key, ['smtp_password']); // Hide sensitive data
            }, ARRAY_FILTER_USE_KEY)
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Configuration error: ' . $e->getMessage()
        ];
    }
}

// Initialize error reporting for email debugging (remove in production)
if (getenv('EMAIL_DEBUG') === 'true') {
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
    error_reporting(E_ALL);
}
?>
