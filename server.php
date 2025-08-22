<?php
/**
 * Server Configuration and Routing for Arodx Agency Website
 * Handles server-side operations, routing, and API endpoints
 */

// Error reporting configuration
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);

// Set timezone
date_default_timezone_set('UTC');

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Content Security Policy
$csp = "default-src 'self'; " .
       "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://unpkg.com https://cdnjs.cloudflare.com; " .
       "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://unpkg.com https://fonts.googleapis.com https://cdnjs.cloudflare.com; " .
       "font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; " .
       "img-src 'self' data: https:; " .
       "connect-src 'self'; " .
       "frame-src 'none'; " .
       "object-src 'none'; " .
       "base-uri 'self';";

header("Content-Security-Policy: $csp");

// Start session with secure settings
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 3600,
        'path' => '/',
        'domain' => $_SERVER['HTTP_HOST'],
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
    session_start();
}

// Define constants
define('ALLOW_INCLUDE', true);
define('ROOT_PATH', __DIR__);
define('PHP_PATH', ROOT_PATH . '/php');

// Simple router class
class Router {
    private $routes = [];
    
    public function get($path, $callback) {
        $this->routes['GET'][$path] = $callback;
    }
    
    public function post($path, $callback) {
        $this->routes['POST'][$path] = $callback;
    }
    
    public function route() {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // Remove trailing slash except for root
        if ($path !== '/' && substr($path, -1) === '/') {
            $path = rtrim($path, '/');
            header('Location: ' . $path, true, 301);
            exit;
        }
        
        if (isset($this->routes[$method][$path])) {
            $callback = $this->routes[$method][$path];
            
            if (is_callable($callback)) {
                return call_user_func($callback);
            } elseif (is_string($callback)) {
                return $this->serveFile($callback);
            }
        }
        
        // Handle 404
        $this->handle404();
    }
    
    private function serveFile($file) {
        $fullPath = ROOT_PATH . '/' . $file;
        
        if (!file_exists($fullPath)) {
            $this->handle404();
            return;
        }
        
        $extension = pathinfo($fullPath, PATHINFO_EXTENSION);
        $mimeTypes = [
            'html' => 'text/html',
            'css' => 'text/css',
            'js' => 'application/javascript',
            'json' => 'application/json',
            'xml' => 'text/xml',
            'txt' => 'text/plain',
            'ico' => 'image/x-icon',
            'svg' => 'image/svg+xml'
        ];
        
        $contentType = $mimeTypes[$extension] ?? 'text/plain';
        header('Content-Type: ' . $contentType . '; charset=UTF-8');
        
        // Cache headers for static files
        if (in_array($extension, ['css', 'js', 'ico', 'svg'])) {
            header('Cache-Control: public, max-age=31536000'); // 1 year
            header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 31536000) . ' GMT');
        } else {
            header('Cache-Control: no-cache, must-revalidate');
        }
        
        readfile($fullPath);
    }
    
    private function handle404() {
        http_response_code(404);
        header('Content-Type: text/html; charset=UTF-8');
        
        echo '<!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>404 - Page Not Found | Arodx Agency</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
            <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
            <style>
                body { background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%); color: white; }
                .error-container { min-height: 100vh; display: flex; align-items: center; justify-content: center; }
                .error-content { text-align: center; }
                .error-code { font-size: 8rem; font-weight: bold; color: #6633FF; }
                .error-message { font-size: 1.5rem; margin: 2rem 0; }
                .btn-primary { background: #6633FF; border-color: #6633FF; }
                .btn-primary:hover { background: #5527d9; border-color: #5527d9; }
            </style>
        </head>
        <body>
            <div class="error-container">
                <div class="error-content">
                    <div class="error-code">404</div>
                    <h1>Page Not Found</h1>
                    <p class="error-message">The page you are looking for could not be found.</p>
                    <a href="/" class="btn btn-primary btn-lg">
                        <i class="fas fa-home me-2"></i>Go Home
                    </a>
                </div>
            </div>
        </body>
        </html>';
    }
}

// Health check endpoint
function healthCheck() {
    header('Content-Type: application/json');
    
    $status = [
        'status' => 'healthy',
        'timestamp' => date('c'),
        'version' => '1.0.0',
        'php_version' => PHP_VERSION,
        'memory_usage' => memory_get_usage(true),
        'uptime' => uptime()
    ];
    
    echo json_encode($status, JSON_PRETTY_PRINT);
}

// Get system uptime
function uptime() {
    if (file_exists('/proc/uptime')) {
        $uptime = file_get_contents('/proc/uptime');
        return floatval(explode(' ', $uptime)[0]);
    }
    return null;
}

// Contact form handler endpoint
function handleContactForm() {
    // Include the contact handler
    if (file_exists(PHP_PATH . '/contact-handler.php')) {
        require_once PHP_PATH . '/contact-handler.php';
    } else {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Contact handler not found']);
    }
}

// Test email configuration
function testEmail() {
    if (!isset($_GET['secret']) || $_GET['secret'] !== 'test_email_config_2024') {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied']);
        return;
    }
    
    if (file_exists(PHP_PATH . '/email-config.php')) {
        require_once PHP_PATH . '/email-config.php';
        
        header('Content-Type: application/json');
        echo json_encode(testEmailConfig());
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Email configuration not found']);
    }
}

// System information endpoint (for debugging)
function systemInfo() {
    // Only allow access with secret key
    if (!isset($_GET['secret']) || $_GET['secret'] !== 'system_info_debug_2024') {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied']);
        return;
    }
    
    header('Content-Type: application/json');
    
    $info = [
        'php_version' => PHP_VERSION,
        'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
        'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown',
        'server_name' => $_SERVER['SERVER_NAME'] ?? 'Unknown',
        'request_uri' => $_SERVER['REQUEST_URI'] ?? 'Unknown',
        'memory_limit' => ini_get('memory_limit'),
        'max_execution_time' => ini_get('max_execution_time'),
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size'),
        'extensions' => [
            'curl' => extension_loaded('curl'),
            'mbstring' => extension_loaded('mbstring'),
            'openssl' => extension_loaded('openssl'),
            'json' => extension_loaded('json'),
            'filter' => extension_loaded('filter')
        ],
        'file_permissions' => [
            'php_readable' => is_readable(PHP_PATH),
            'php_writable' => is_writable(PHP_PATH),
            'temp_writable' => is_writable(sys_get_temp_dir())
        ],
        'environment' => [
            'admin_email' => getenv('ADMIN_EMAIL') ?: 'not_set',
            'smtp_configured' => !empty(getenv('SMTP_HOST')),
            'debug_mode' => getenv('EMAIL_DEBUG') === 'true'
        ]
    ];
    
    echo json_encode($info, JSON_PRETTY_PRINT);
}

// Initialize router
$router = new Router();

// Define routes
$router->get('/', 'index.html');
$router->get('/index.html', 'index.html');
$router->get('/services.html', 'services.html');
$router->get('/portfolio.html', 'portfolio.html');
$router->get('/team.html', 'team.html');
$router->get('/contact.html', 'contact.html');

// API routes
$router->get('/health', 'healthCheck');
$router->post('/contact', 'handleContactForm');
$router->get('/test-email', 'testEmail');
$router->get('/system-info', 'systemInfo');

// Static file routes
$router->get('/css/style.css', 'css/style.css');
$router->get('/css/responsive.css', 'css/responsive.css');
$router->get('/js/main.js', 'js/main.js');
$router->get('/js/contact.js', 'js/contact.js');

// Favicon route
$router->get('/favicon.ico', function() {
    // Generate a simple SVG favicon
    header('Content-Type: image/svg+xml');
    header('Cache-Control: public, max-age=31536000');
    
    echo '<?xml version="1.0" encoding="UTF-8"?>
    <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect width="32" height="32" rx="8" fill="#6633FF"/>
        <path d="M8 12H16L24 12L20 20H12L8 20V12Z" fill="white"/>
    </svg>';
});

// Robots.txt
$router->get('/robots.txt', function() {
    header('Content-Type: text/plain');
    
    echo "User-agent: *\n";
    echo "Allow: /\n";
    echo "Disallow: /php/\n";
    echo "Disallow: /server.php\n";
    echo "Disallow: /.htaccess\n\n";
    echo "Sitemap: https://" . $_SERVER['HTTP_HOST'] . "/sitemap.xml\n";
});

// Sitemap.xml
$router->get('/sitemap.xml', function() {
    header('Content-Type: application/xml');
    
    $baseUrl = 'https://' . $_SERVER['HTTP_HOST'];
    $pages = [
        '' => '1.0',
        '/services.html' => '0.9',
        '/portfolio.html' => '0.8',
        '/team.html' => '0.7',
        '/contact.html' => '0.8'
    ];
    
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    
    foreach ($pages as $page => $priority) {
        echo "  <url>\n";
        echo "    <loc>$baseUrl$page</loc>\n";
        echo "    <lastmod>" . date('Y-m-d') . "</lastmod>\n";
        echo "    <changefreq>weekly</changefreq>\n";
        echo "    <priority>$priority</priority>\n";
        echo "  </url>\n";
    }
    
    echo '</urlset>';
});

// Handle CORS preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
    header('Access-Control-Max-Age: 86400');
    http_response_code(204);
    exit;
}

// Security middleware
function securityMiddleware() {
    // Block common attack patterns
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    $queryString = $_SERVER['QUERY_STRING'] ?? '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $suspiciousPatterns = [
        '/\.\./i',                    // Directory traversal
        '/script>/i',                 // Script injection
        '/union.*select/i',           // SQL injection
        '/exec\(/i',                  // Code execution
        '/system\(/i',                // System commands
        '/\$_GET\[/i',               // PHP superglobals
        '/\$_POST\[/i',              // PHP superglobals
        '/base64_decode/i',          // Base64 attacks
        '/eval\(/i',                 // Code evaluation
        '/file_get_contents/i'       // File inclusion
    ];
    
    $input = $requestUri . ' ' . $queryString . ' ' . $userAgent;
    
    foreach ($suspiciousPatterns as $pattern) {
        if (preg_match($pattern, $input)) {
            error_log("Security: Blocked suspicious request from " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
            http_response_code(403);
            echo json_encode(['error' => 'Access denied']);
            exit;
        }
    }
    
    // Rate limiting for API endpoints
    $apiEndpoints = ['/contact', '/health', '/test-email'];
    $currentPath = parse_url($requestUri, PHP_URL_PATH);
    
    if (in_array($currentPath, $apiEndpoints)) {
        $clientIP = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $rateLimitKey = 'rate_limit_' . md5($clientIP . $currentPath);
        
        if (!rateLimit($rateLimitKey, 60, 10)) { // 10 requests per minute
            http_response_code(429);
            header('Retry-After: 60');
            echo json_encode(['error' => 'Rate limit exceeded']);
            exit;
        }
    }
}

// Simple rate limiting function
function rateLimit($key, $period, $limit) {
    $file = sys_get_temp_dir() . '/' . $key;
    $now = time();
    
    if (file_exists($file)) {
        $data = json_decode(file_get_contents($file), true);
        $data = array_filter($data, function($timestamp) use ($now, $period) {
            return ($now - $timestamp) < $period;
        });
        
        if (count($data) >= $limit) {
            return false;
        }
        
        $data[] = $now;
    } else {
        $data = [$now];
    }
    
    file_put_contents($file, json_encode($data));
    return true;
}

// Apply security middleware
securityMiddleware();

// Route the request
$router->route();

// Cleanup old rate limit files (run occasionally)
if (rand(1, 100) === 1) {
    cleanupRateLimitFiles();
}

function cleanupRateLimitFiles() {
    $tempDir = sys_get_temp_dir();
    $files = glob($tempDir . '/rate_limit_*');
    
    foreach ($files as $file) {
        if (filemtime($file) < (time() - 3600)) { // Older than 1 hour
            unlink($file);
        }
    }
    
    // Also cleanup contact rate limit files
    $files = glob($tempDir . '/contact_rate_limit_*');
    foreach ($files as $file) {
        if (filemtime($file) < (time() - 3600)) {
            unlink($file);
        }
    }
}

// Register shutdown function for cleanup and logging
register_shutdown_function(function() {
    // Log any fatal errors
    $error = error_get_last();
    if ($error && $error['type'] === E_ERROR) {
        error_log("Fatal error: " . $error['message'] . " in " . $error['file'] . " on line " . $error['line']);
    }
});
?>
