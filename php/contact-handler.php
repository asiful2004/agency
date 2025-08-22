<?php
/**
 * Contact Form Handler for Arodx Agency
 * Processes contact form submissions with security, validation, and email functionality
 */

// Prevent direct access
if (!defined('ALLOW_INCLUDE')) {
    define('ALLOW_INCLUDE', true);
}

// Include required files
require_once 'email-config.php';
require_once 'validation.php';

// Set content type for JSON response
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// CORS headers (adjust origin as needed)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: X-Requested-With, Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed. Only POST requests are accepted.'
    ]);
    exit;
}

// Check if request is AJAX
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
          strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

try {
    // Initialize response
    $response = ['success' => false, 'message' => '', 'errors' => []];
    
    // Rate limiting check
    if (!checkRateLimit()) {
        throw new Exception('Too many requests. Please wait before submitting again.');
    }
    
    // Security checks
    performSecurityChecks();
    
    // Validate and sanitize input
    $formData = validateAndSanitizeInput($_POST);
    
    // Additional business logic validation
    validateBusinessRules($formData);
    
    // Prepare email content
    $emailData = prepareEmailContent($formData);
    
    // Send emails
    $emailResults = sendEmails($emailData);
    
    // Log successful submission
    logSubmission($formData, true);
    
    // Prepare success response
    $response = [
        'success' => true,
        'message' => 'Thank you for your message! We\'ll get back to you within 24 hours.',
        'submission_id' => generateSubmissionId(),
        'timestamp' => date('c')
    ];
    
    // Optional: Add tracking data
    if (isset($emailResults['tracking_id'])) {
        $response['tracking_id'] = $emailResults['tracking_id'];
    }
    
} catch (ValidationException $e) {
    logSubmission($_POST ?? [], false, $e->getMessage());
    http_response_code(400);
    $response = [
        'success' => false,
        'message' => 'Please correct the following errors:',
        'errors' => $e->getErrors()
    ];
    
} catch (SecurityException $e) {
    logSubmission($_POST ?? [], false, $e->getMessage());
    http_response_code(403);
    $response = [
        'success' => false,
        'message' => 'Security validation failed. Please try again.'
    ];
    
} catch (RateLimitException $e) {
    logSubmission($_POST ?? [], false, $e->getMessage());
    http_response_code(429);
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
    
} catch (Exception $e) {
    logSubmission($_POST ?? [], false, $e->getMessage());
    http_response_code(500);
    $response = [
        'success' => false,
        'message' => 'An error occurred while processing your request. Please try again later.'
    ];
    
    // Log detailed error for debugging (not exposed to client)
    error_log("Contact Form Error: " . $e->getMessage() . " - " . $e->getTraceAsString());
}

// Return JSON response
echo json_encode($response);
exit;

// ===== HELPER FUNCTIONS =====

/**
 * Check rate limiting to prevent spam
 */
function checkRateLimit($maxAttempts = 5, $timeWindow = 300) {
    $clientIP = getClientIP();
    $cacheFile = sys_get_temp_dir() . '/contact_rate_limit_' . md5($clientIP);
    
    if (file_exists($cacheFile)) {
        $data = json_decode(file_get_contents($cacheFile), true);
        $currentTime = time();
        
        // Clean old entries
        $data = array_filter($data, function($timestamp) use ($currentTime, $timeWindow) {
            return ($currentTime - $timestamp) < $timeWindow;
        });
        
        if (count($data) >= $maxAttempts) {
            throw new RateLimitException('Too many requests. Please wait ' . ceil($timeWindow / 60) . ' minutes before trying again.');
        }
        
        $data[] = $currentTime;
    } else {
        $data = [time()];
    }
    
    file_put_contents($cacheFile, json_encode($data));
    return true;
}

/**
 * Perform security checks
 */
function performSecurityChecks() {
    // Check for common bot patterns
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $suspiciousPatterns = ['bot', 'crawler', 'spider', 'scraper'];
    
    foreach ($suspiciousPatterns as $pattern) {
        if (stripos($userAgent, $pattern) !== false) {
            // Allow legitimate bots but log for monitoring
            error_log("Bot detected: " . $userAgent);
        }
    }
    
    // Check referer (basic check)
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    
    if (!empty($referer) && !empty($host)) {
        $refererHost = parse_url($referer, PHP_URL_HOST);
        if ($refererHost && $refererHost !== $host && !in_array($refererHost, getAllowedReferers())) {
            // Log suspicious referer but don't block (could be legitimate)
            error_log("Suspicious referer: " . $referer);
        }
    }
    
    // Honeypot check (if implemented in form)
    if (!empty($_POST['website']) || !empty($_POST['url'])) {
        throw new SecurityException('Bot detected');
    }
    
    // Time-based check (form should take at least 3 seconds to fill)
    if (isset($_POST['_timestamp'])) {
        $submissionTime = intval($_POST['_timestamp']);
        $currentTime = time() * 1000; // Convert to milliseconds
        
        if (($currentTime - $submissionTime) < 3000) {
            throw new SecurityException('Form submitted too quickly');
        }
    }
}

/**
 * Prepare email content for sending
 */
function prepareEmailContent($formData) {
    $serviceNames = [
        'wordpress-development' => 'WordPress Development',
        'woocommerce-store' => 'WooCommerce Store',
        'seo-optimization' => 'SEO Optimization',
        'website-security' => 'Website Security',
        'web-hosting' => 'Web Hosting',
        'website-recovery' => 'Website Recovery',
        'custom-development' => 'Custom Development',
        'consultation' => 'Consultation'
    ];
    
    $budgetRanges = [
        'under-1000' => 'Under $1,000',
        '1000-2500' => '$1,000 - $2,500',
        '2500-5000' => '$2,500 - $5,000',
        '5000-10000' => '$5,000 - $10,000',
        'over-10000' => 'Over $10,000'
    ];
    
    // Prepare data for email templates
    $emailData = [
        'client_name' => $formData['firstName'] . ' ' . $formData['lastName'],
        'client_email' => $formData['email'],
        'client_phone' => $formData['phone'] ?? 'Not provided',
        'company' => $formData['company'] ?? 'Not provided',
        'service' => $serviceNames[$formData['service']] ?? $formData['service'],
        'budget' => !empty($formData['budget']) ? $budgetRanges[$formData['budget']] : 'Not specified',
        'message' => $formData['message'],
        'newsletter_signup' => !empty($formData['newsletter']) ? 'Yes' : 'No',
        'submission_date' => date('F j, Y \a\t g:i A'),
        'client_ip' => getClientIP(),
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
        'page_url' => $formData['page_url'] ?? 'Not provided'
    ];
    
    return $emailData;
}

/**
 * Send notification emails
 */
function sendEmails($emailData) {
    $results = [];
    
    try {
        // Send notification to admin
        $adminEmailSent = sendAdminNotification($emailData);
        $results['admin_email'] = $adminEmailSent;
        
        // Send confirmation to client
        $clientEmailSent = sendClientConfirmation($emailData);
        $results['client_email'] = $clientEmailSent;
        
        // Generate tracking ID
        $results['tracking_id'] = 'CNT-' . date('Ymd') . '-' . substr(md5($emailData['client_email'] . time()), 0, 8);
        
    } catch (Exception $e) {
        error_log("Email sending error: " . $e->getMessage());
        throw new Exception("Failed to send email notifications");
    }
    
    return $results;
}

/**
 * Send admin notification email
 */
function sendAdminNotification($data) {
    $to = getenv('ADMIN_EMAIL') ?: 'info@arodx.com';
    $subject = 'New Contact Form Submission - ' . $data['service'];
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .header { background: #6633FF; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; background: #f9f9f9; }
            .field { margin-bottom: 15px; }
            .label { font-weight: bold; color: #6633FF; }
            .value { margin-left: 10px; }
            .message-content { background: white; padding: 15px; border-left: 4px solid #6633FF; margin: 15px 0; }
            .footer { background: #333; color: white; padding: 15px; text-align: center; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h2>New Contact Form Submission</h2>
        </div>
        
        <div class='content'>
            <div class='field'>
                <span class='label'>Name:</span>
                <span class='value'>{$data['client_name']}</span>
            </div>
            
            <div class='field'>
                <span class='label'>Email:</span>
                <span class='value'>{$data['client_email']}</span>
            </div>
            
            <div class='field'>
                <span class='label'>Phone:</span>
                <span class='value'>{$data['client_phone']}</span>
            </div>
            
            <div class='field'>
                <span class='label'>Company:</span>
                <span class='value'>{$data['company']}</span>
            </div>
            
            <div class='field'>
                <span class='label'>Service Interested:</span>
                <span class='value'>{$data['service']}</span>
            </div>
            
            <div class='field'>
                <span class='label'>Budget Range:</span>
                <span class='value'>{$data['budget']}</span>
            </div>
            
            <div class='field'>
                <span class='label'>Newsletter Signup:</span>
                <span class='value'>{$data['newsletter_signup']}</span>
            </div>
            
            <div class='message-content'>
                <div class='label'>Message:</div>
                <p>" . nl2br(htmlspecialchars($data['message'])) . "</p>
            </div>
            
            <div class='field'>
                <span class='label'>Submission Date:</span>
                <span class='value'>{$data['submission_date']}</span>
            </div>
            
            <div class='field'>
                <span class='label'>Client IP:</span>
                <span class='value'>{$data['client_ip']}</span>
            </div>
        </div>
        
        <div class='footer'>
            <p>This email was sent from the Arodx Agency contact form.</p>
        </div>
    </body>
    </html>
    ";
    
    $headers = [
        'From: Arodx Agency Website <noreply@' . $_SERVER['HTTP_HOST'] . '>',
        'Reply-To: ' . $data['client_email'],
        'Content-Type: text/html; charset=UTF-8',
        'X-Mailer: PHP/' . phpversion(),
        'X-Priority: 1',
        'X-MSMail-Priority: High'
    ];
    
    return mail($to, $subject, $message, implode("\r\n", $headers));
}

/**
 * Send confirmation email to client
 */
function sendClientConfirmation($data) {
    $to = $data['client_email'];
    $subject = 'Thank you for contacting Arodx Agency';
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .header { background: #6633FF; color: white; padding: 30px; text-align: center; }
            .content { padding: 30px; background: #f9f9f9; }
            .highlight { background: white; padding: 20px; border-left: 4px solid #6633FF; margin: 20px 0; }
            .button { background: #6633FF; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 15px 0; }
            .footer { background: #333; color: white; padding: 20px; text-align: center; }
            .social-links { margin: 15px 0; }
            .social-links a { color: #6633FF; text-decoration: none; margin: 0 10px; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>Thank You, {$data['client_name']}!</h1>
        </div>
        
        <div class='content'>
            <p>Thank you for contacting Arodx Agency. We've received your inquiry about <strong>{$data['service']}</strong> and will get back to you within 24 hours.</p>
            
            <div class='highlight'>
                <h3>What happens next?</h3>
                <ul>
                    <li>One of our experts will review your requirements</li>
                    <li>We'll prepare a customized proposal for your project</li>
                    <li>You'll receive a detailed response within 24 hours</li>
                    <li>We'll schedule a consultation call if needed</li>
                </ul>
            </div>
            
            <p>In the meantime, feel free to:</p>
            <ul>
                <li>Browse our <a href='https://{$_SERVER['HTTP_HOST']}/portfolio.html'>portfolio</a> for inspiration</li>
                <li>Learn more about our <a href='https://{$_SERVER['HTTP_HOST']}/services.html'>services</a></li>
                <li>Follow us on social media for tips and updates</li>
            </ul>
            
            <div style='text-align: center;'>
                <a href='https://{$_SERVER['HTTP_HOST']}' class='button'>Visit Our Website</a>
            </div>
            
            <p>If you have any urgent questions, please don't hesitate to call us at <strong>(555) 123-4567</strong>.</p>
            
            <div class='social-links'>
                <strong>Connect with us:</strong><br>
                <a href='#'>Facebook</a> |
                <a href='#'>Twitter</a> |
                <a href='#'>LinkedIn</a> |
                <a href='#'>GitHub</a>
            </div>
        </div>
        
        <div class='footer'>
            <p><strong>Arodx Agency</strong><br>
            Professional WordPress Development & Digital Solutions<br>
            Email: info@arodx.com | Phone: (555) 123-4567</p>
            
            <p style='font-size: 12px; margin-top: 15px;'>
                This email was sent because you submitted a contact form on our website.
                If you didn't submit this form, please ignore this email.
            </p>
        </div>
    </body>
    </html>
    ";
    
    $headers = [
        'From: Arodx Agency <info@' . $_SERVER['HTTP_HOST'] . '>',
        'Content-Type: text/html; charset=UTF-8',
        'X-Mailer: PHP/' . phpversion()
    ];
    
    return mail($to, $subject, $message, implode("\r\n", $headers));
}

/**
 * Log submission for tracking and analytics
 */
function logSubmission($data, $success, $error = null) {
    $logData = [
        'timestamp' => date('c'),
        'ip' => getClientIP(),
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
        'success' => $success,
        'service' => $data['service'] ?? 'Unknown',
        'email' => $data['email'] ?? 'Unknown'
    ];
    
    if ($error) {
        $logData['error'] = $error;
    }
    
    $logFile = 'contact_submissions.log';
    error_log(json_encode($logData) . "\n", 3, $logFile);
}

/**
 * Get client IP address
 */
function getClientIP() {
    $ipKeys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
    
    foreach ($ipKeys as $key) {
        if (!empty($_SERVER[$key])) {
            $ips = explode(',', $_SERVER[$key]);
            return trim($ips[0]);
        }
    }
    
    return 'Unknown';
}

/**
 * Generate unique submission ID
 */
function generateSubmissionId() {
    return 'SUB-' . date('YmdHis') . '-' . substr(md5(uniqid()), 0, 6);
}

/**
 * Get allowed referers for security check
 */
function getAllowedReferers() {
    return [
        'arodx.netlify.app',
        'arodx.com',
        'www.arodx.com',
        'localhost'
    ];
}

// ===== EXCEPTION CLASSES =====
class ValidationException extends Exception {
    private $errors = [];
    
    public function __construct($message, $errors = []) {
        parent::__construct($message);
        $this->errors = $errors;
    }
    
    public function getErrors() {
        return $this->errors;
    }
}

class SecurityException extends Exception {}
class RateLimitException extends Exception {}
?>
