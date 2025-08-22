<?php
/**
 * Validation Library for Arodx Agency Contact Form
 * Comprehensive input validation and sanitization
 */

// Prevent direct access
if (!defined('ALLOW_INCLUDE')) {
    die('Direct access not permitted');
}

/**
 * Main validation class
 */
class FormValidator {
    
    private $rules = [];
    private $errors = [];
    private $data = [];
    
    /**
     * Constructor - Initialize with validation rules
     */
    public function __construct($rules = []) {
        $this->rules = $rules;
    }
    
    /**
     * Validate input data against rules
     */
    public function validate($data) {
        $this->data = $data;
        $this->errors = [];
        
        foreach ($this->rules as $field => $fieldRules) {
            $value = isset($data[$field]) ? $data[$field] : null;
            $this->validateField($field, $value, $fieldRules);
        }
        
        return empty($this->errors);
    }
    
    /**
     * Validate individual field
     */
    private function validateField($field, $value, $rules) {
        foreach ($rules as $rule) {
            $ruleName = is_array($rule) ? $rule['rule'] : $rule;
            $ruleParams = is_array($rule) && isset($rule['params']) ? $rule['params'] : [];
            $message = is_array($rule) && isset($rule['message']) ? $rule['message'] : null;
            
            if (!$this->applyRule($field, $value, $ruleName, $ruleParams, $message)) {
                // If a rule fails and it's required, no need to check other rules
                if ($ruleName === 'required') {
                    break;
                }
            }
        }
    }
    
    /**
     * Apply validation rule
     */
    private function applyRule($field, $value, $rule, $params = [], $customMessage = null) {
        $methodName = 'validate' . ucfirst($rule);
        
        if (method_exists($this, $methodName)) {
            $result = call_user_func_array([$this, $methodName], [$value, $params]);
            
            if (!$result) {
                $message = $customMessage ?: $this->getDefaultMessage($field, $rule, $params);
                $this->errors[$field][] = $message;
                return false;
            }
            
            return true;
        }
        
        throw new Exception("Validation rule '$rule' not found");
    }
    
    /**
     * Get validation errors
     */
    public function getErrors() {
        return $this->errors;
    }
    
    /**
     * Check if validation passed
     */
    public function passes() {
        return empty($this->errors);
    }
    
    /**
     * Check if validation failed
     */
    public function fails() {
        return !empty($this->errors);
    }
    
    // ===== VALIDATION RULES =====
    
    /**
     * Required field validation
     */
    protected function validateRequired($value) {
        if (is_null($value)) {
            return false;
        }
        
        if (is_string($value) && trim($value) === '') {
            return false;
        }
        
        return true;
    }
    
    /**
     * Email validation
     */
    protected function validateEmail($value) {
        if (empty($value)) return true; // Allow empty unless required
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Minimum length validation
     */
    protected function validateMinLength($value, $params) {
        if (empty($value)) return true; // Allow empty unless required
        $length = is_array($params) ? $params[0] : $params;
        return strlen($value) >= $length;
    }
    
    /**
     * Maximum length validation
     */
    protected function validateMaxLength($value, $params) {
        if (empty($value)) return true; // Allow empty unless required
        $length = is_array($params) ? $params[0] : $params;
        return strlen($value) <= $length;
    }
    
    /**
     * Regex pattern validation
     */
    protected function validatePattern($value, $params) {
        if (empty($value)) return true; // Allow empty unless required
        $pattern = is_array($params) ? $params[0] : $params;
        return preg_match($pattern, $value) === 1;
    }
    
    /**
     * Phone number validation
     */
    protected function validatePhone($value) {
        if (empty($value)) return true; // Allow empty unless required
        // Remove all non-digit characters for validation
        $cleaned = preg_replace('/\D/', '', $value);
        return strlen($cleaned) >= 10;
    }
    
    /**
     * URL validation
     */
    protected function validateUrl($value) {
        if (empty($value)) return true; // Allow empty unless required
        return filter_var($value, FILTER_VALIDATE_URL) !== false;
    }
    
    /**
     * Numeric validation
     */
    protected function validateNumeric($value) {
        if (empty($value)) return true; // Allow empty unless required
        return is_numeric($value);
    }
    
    /**
     * Integer validation
     */
    protected function validateInteger($value) {
        if (empty($value)) return true; // Allow empty unless required
        return filter_var($value, FILTER_VALIDATE_INT) !== false;
    }
    
    /**
     * In array validation
     */
    protected function validateIn($value, $params) {
        if (empty($value)) return true; // Allow empty unless required
        $allowedValues = is_array($params) ? $params : [$params];
        return in_array($value, $allowedValues);
    }
    
    /**
     * Alpha characters only validation
     */
    protected function validateAlpha($value) {
        if (empty($value)) return true; // Allow empty unless required
        return preg_match('/^[a-zA-Z\s]+$/', $value) === 1;
    }
    
    /**
     * Alphanumeric validation
     */
    protected function validateAlphaNumeric($value) {
        if (empty($value)) return true; // Allow empty unless required
        return preg_match('/^[a-zA-Z0-9\s]+$/', $value) === 1;
    }
    
    /**
     * No HTML tags validation
     */
    protected function validateNoHtml($value) {
        if (empty($value)) return true; // Allow empty unless required
        return $value === strip_tags($value);
    }
    
    /**
     * Safe text validation (allows basic punctuation)
     */
    protected function validateSafeText($value) {
        if (empty($value)) return true; // Allow empty unless required
        return preg_match('/^[a-zA-Z0-9\s\-_.,!?()\'"\n\r]+$/', $value) === 1;
    }
    
    // ===== DEFAULT ERROR MESSAGES =====
    
    /**
     * Get default error message for a rule
     */
    private function getDefaultMessage($field, $rule, $params = []) {
        $fieldName = ucfirst(str_replace('_', ' ', $field));
        
        $messages = [
            'required' => "$fieldName is required.",
            'email' => "$fieldName must be a valid email address.",
            'minLength' => "$fieldName must be at least " . $params[0] . " characters long.",
            'maxLength' => "$fieldName must not exceed " . $params[0] . " characters.",
            'pattern' => "$fieldName format is invalid.",
            'phone' => "$fieldName must be a valid phone number.",
            'url' => "$fieldName must be a valid URL.",
            'numeric' => "$fieldName must be a number.",
            'integer' => "$fieldName must be an integer.",
            'in' => "$fieldName must be one of: " . implode(', ', $params),
            'alpha' => "$fieldName must contain only letters and spaces.",
            'alphaNumeric' => "$fieldName must contain only letters, numbers, and spaces.",
            'noHtml' => "$fieldName cannot contain HTML tags.",
            'safeText' => "$fieldName contains invalid characters."
        ];
        
        return $messages[$rule] ?? "$fieldName is invalid.";
    }
}

/**
 * Input sanitization class
 */
class InputSanitizer {
    
    /**
     * Sanitize input data
     */
    public static function sanitize($data, $rules = []) {
        $sanitized = [];
        
        foreach ($data as $key => $value) {
            $sanitizeRules = isset($rules[$key]) ? $rules[$key] : ['trim', 'stripTags'];
            $sanitized[$key] = self::sanitizeValue($value, $sanitizeRules);
        }
        
        return $sanitized;
    }
    
    /**
     * Sanitize individual value
     */
    private static function sanitizeValue($value, $rules) {
        foreach ($rules as $rule) {
            $methodName = 'sanitize' . ucfirst($rule);
            
            if (method_exists(self::class, $methodName)) {
                $value = call_user_func([self::class, $methodName], $value);
            }
        }
        
        return $value;
    }
    
    // ===== SANITIZATION METHODS =====
    
    /**
     * Trim whitespace
     */
    public static function sanitizeTrim($value) {
        return is_string($value) ? trim($value) : $value;
    }
    
    /**
     * Strip HTML tags
     */
    public static function sanitizeStripTags($value) {
        return is_string($value) ? strip_tags($value) : $value;
    }
    
    /**
     * Convert special characters to HTML entities
     */
    public static function sanitizeHtmlEntities($value) {
        return is_string($value) ? htmlspecialchars($value, ENT_QUOTES, 'UTF-8') : $value;
    }
    
    /**
     * Sanitize email
     */
    public static function sanitizeEmail($value) {
        return is_string($value) ? filter_var($value, FILTER_SANITIZE_EMAIL) : $value;
    }
    
    /**
     * Sanitize URL
     */
    public static function sanitizeUrl($value) {
        return is_string($value) ? filter_var($value, FILTER_SANITIZE_URL) : $value;
    }
    
    /**
     * Remove non-numeric characters except + - ( ) spaces
     */
    public static function sanitizePhone($value) {
        return is_string($value) ? preg_replace('/[^0-9+\-() ]/', '', $value) : $value;
    }
    
    /**
     * Remove non-alphanumeric characters except spaces
     */
    public static function sanitizeAlphaNumeric($value) {
        return is_string($value) ? preg_replace('/[^a-zA-Z0-9 ]/', '', $value) : $value;
    }
    
    /**
     * Remove potential SQL injection characters
     */
    public static function sanitizeSql($value) {
        if (!is_string($value)) return $value;
        
        $dangerous = ['--', ';', '/*', '*/', 'xp_', 'sp_', 'UNION', 'SELECT', 'INSERT', 'UPDATE', 'DELETE', 'DROP'];
        return str_ireplace($dangerous, '', $value);
    }
    
    /**
     * Sanitize text for safe storage/display
     */
    public static function sanitizeSafeText($value) {
        if (!is_string($value)) return $value;
        
        // Remove control characters except newlines and tabs
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value);
        
        // Convert to HTML entities
        $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        
        return $value;
    }
}

// ===== MAIN VALIDATION FUNCTION =====

/**
 * Main function to validate and sanitize contact form input
 */
function validateAndSanitizeInput($input) {
    // Define validation rules
    $validationRules = [
        'firstName' => [
            'required',
            ['minLength', 2],
            ['maxLength', 50],
            ['pattern', '/^[a-zA-Z\s\'-]+$/']
        ],
        'lastName' => [
            'required',
            ['minLength', 2],
            ['maxLength', 50],
            ['pattern', '/^[a-zA-Z\s\'-]+$/']
        ],
        'email' => [
            'required',
            'email',
            ['maxLength', 255]
        ],
        'phone' => [
            ['maxLength', 20],
            'phone'
        ],
        'company' => [
            ['maxLength', 100],
            'alphaNumeric'
        ],
        'service' => [
            'required',
            ['in', [
                'wordpress-development',
                'woocommerce-store',
                'seo-optimization',
                'website-security',
                'web-hosting',
                'website-recovery',
                'custom-development',
                'consultation'
            ]]
        ],
        'budget' => [
            ['in', [
                'under-1000',
                '1000-2500',
                '2500-5000',
                '5000-10000',
                'over-10000'
            ]]
        ],
        'message' => [
            'required',
            ['minLength', 10],
            ['maxLength', 5000],
            'safeText'
        ]
    ];
    
    // Define sanitization rules
    $sanitizeRules = [
        'firstName' => ['trim', 'stripTags', 'htmlEntities'],
        'lastName' => ['trim', 'stripTags', 'htmlEntities'],
        'email' => ['trim', 'email'],
        'phone' => ['trim', 'phone'],
        'company' => ['trim', 'stripTags', 'htmlEntities'],
        'service' => ['trim', 'stripTags'],
        'budget' => ['trim', 'stripTags'],
        'message' => ['trim', 'safeText'],
        'page_url' => ['trim', 'url'],
        'user_agent' => ['trim', 'stripTags']
    ];
    
    // First sanitize the input
    $sanitized = InputSanitizer::sanitize($input, $sanitizeRules);
    
    // Then validate
    $validator = new FormValidator($validationRules);
    
    if (!$validator->validate($sanitized)) {
        throw new ValidationException('Validation failed', $validator->getErrors());
    }
    
    // Additional business rule validations
    validateBusinessRules($sanitized);
    
    return $sanitized;
}

/**
 * Additional business-specific validation rules
 */
function validateBusinessRules($data) {
    $errors = [];
    
    // Check if email domain exists (optional check)
    if (!empty($data['email'])) {
        $domain = substr(strrchr($data['email'], "@"), 1);
        if (!checkdnsrr($domain, "MX") && !checkdnsrr($domain, "A")) {
            // Don't block but log for review
            error_log("Suspicious email domain: " . $domain);
        }
    }
    
    // Check for spam patterns in message
    if (!empty($data['message'])) {
        $spamPatterns = [
            '/\b(viagra|cialis|casino|poker|loan|mortgage)\b/i',
            '/\b(click here|visit now|act now|limited time)\b/i',
            '/\b(make money|work from home|free money)\b/i',
            '/(http:\/\/|https:\/\/|www\.)[^\s]+/i' // Multiple URLs
        ];
        
        $urlCount = preg_match_all('/(http:\/\/|https:\/\/|www\.)[^\s]+/i', $data['message']);
        if ($urlCount > 2) {
            $errors['message'][] = 'Message cannot contain multiple URLs.';
        }
        
        foreach ($spamPatterns as $pattern) {
            if (preg_match($pattern, $data['message'])) {
                error_log("Potential spam detected: " . substr($data['message'], 0, 100));
                // Don't block immediately, but flag for review
                break;
            }
        }
    }
    
    // Check for too many uppercase characters
    if (!empty($data['message'])) {
        $uppercaseRatio = strlen(preg_replace('/[^A-Z]/', '', $data['message'])) / strlen($data['message']);
        if ($uppercaseRatio > 0.5) {
            $errors['message'][] = 'Please avoid excessive use of capital letters.';
        }
    }
    
    if (!empty($errors)) {
        throw new ValidationException('Business rule validation failed', $errors);
    }
}

/**
 * Validate security token (basic implementation)
 */
function validateSecurityToken($token) {
    if (empty($token)) {
        return false;
    }
    
    try {
        $decoded = base64_decode($token);
        $parts = explode(':', $decoded);
        
        if (count($parts) !== 2) {
            return false;
        }
        
        $timestamp = intval($parts[0]);
        $currentTime = time() * 1000; // Convert to milliseconds
        
        // Token should not be older than 1 hour
        if (($currentTime - $timestamp) > 3600000) {
            return false;
        }
        
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// ===== UTILITY FUNCTIONS =====

/**
 * Check if value is empty for validation purposes
 */
function isEmpty($value) {
    return $value === null || $value === '' || (is_array($value) && empty($value));
}

/**
 * Clean and validate file uploads (for future use)
 */
function validateFileUpload($file, $allowedTypes = [], $maxSize = 5242880) {
    if (empty($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['valid' => true, 'message' => 'No file uploaded'];
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['valid' => false, 'message' => 'File upload error: ' . $file['error']];
    }
    
    if ($file['size'] > $maxSize) {
        return ['valid' => false, 'message' => 'File size exceeds maximum allowed size'];
    }
    
    if (!empty($allowedTypes)) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $allowedTypes)) {
            return ['valid' => false, 'message' => 'File type not allowed'];
        }
    }
    
    return ['valid' => true, 'message' => 'File is valid'];
}

/**
 * Generate CSRF token for forms
 */
function generateCSRFToken() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $token = bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $token;
    
    return $token;
}

/**
 * Validate CSRF token
 */
function validateCSRFToken($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Custom exception classes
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
