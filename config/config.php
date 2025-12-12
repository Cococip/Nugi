<?php
// Application Configuration
session_start();

// Set Content Security Policy header early (before any output)
// Note: 'unsafe-eval' is required for jsPDF and html2canvas libraries
// which use eval() internally for dynamic code generation.
// All application code uses function references in setTimeout/setInterval,
// not string evaluation, to maintain security best practices.
//
// IMPORTANT: Browser may show CSP warnings in console about 'eval()' usage.
// These warnings come from external libraries (jsPDF, html2canvas) and are expected.
// The CSP header already allows 'unsafe-eval' for these libraries, so functionality
// is not affected. The warnings are informational only.
if (!headers_sent()) {
    header("Content-Security-Policy: " .
        "default-src 'self'; " .
        "script-src 'self' 'unsafe-inline' 'unsafe-eval' " .
            "https://cdn.jsdelivr.net " .
            "https://code.jquery.com " .
            "https://cdnjs.cloudflare.com " .
            "https://unpkg.com " .
            "https://ajax.googleapis.com; " .
        "style-src 'self' 'unsafe-inline' " .
            "https://cdn.jsdelivr.net " .
            "https://cdnjs.cloudflare.com " .
            "https://fonts.googleapis.com; " .
        "font-src 'self' data: " .
            "https://cdnjs.cloudflare.com " .
            "https://fonts.gstatic.com " .
            "https://cdn.jsdelivr.net; " .
        "img-src 'self' data: blob: https: http:; " .
        "connect-src 'self' " .
            "https://cdn.jsdelivr.net " .
            "https://cdnjs.cloudflare.com " .
            "https://code.jquery.com " .
            "https://unpkg.com " .
            "https://api.openweathermap.org; " .
        "frame-src 'self'; " .
        "object-src 'none'; " .
        "base-uri 'self'; " .
        "form-action 'self'; " .
        "frame-ancestors 'self'"
    );
}

// Base URL
define('BASE_URL', 'http://localhost/NutriLabs/');
define('BASE_PATH', __DIR__ . '/../');

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Error Reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Security
define('API_KEY_LENGTH', 64);
define('SESSION_LIFETIME', 3600 * 8); // 8 hours
define('API_RATE_LIMIT', 100); // requests per hour

// File Upload
define('UPLOAD_MAX_SIZE', 50 * 1024 * 1024); // 50MB (increased for large Excel files)
define('ALLOWED_EXCEL_TYPES', ['application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/csv']);

// Export Path
define('EXPORT_PATH', BASE_PATH . 'exports/');
if (!file_exists(EXPORT_PATH)) {
    mkdir(EXPORT_PATH, 0777, true);
}

// Include database
require_once __DIR__ . '/database.php';

