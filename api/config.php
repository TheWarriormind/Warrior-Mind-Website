<?php
/**
 * Razorpay & Webhook Configuration for Hostinger / PHP environments
 * The Warrior Mind - ₹49 Paid Masterclass
 */

// Set header for JSON response
header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

// Helper to read .env file if it exists in current or parent directory
function load_env_file($path) {
    if (!file_exists($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($key, $val) = explode('=', $line, 2);
            $key = trim($key);
            $val = trim($val);
            if (!getenv($key)) {
                putenv("$key=$val");
                $_ENV[$key] = $val;
            }
        }
    }
}

load_env_file(__DIR__ . '/../.env');
load_env_file(__DIR__ . '/.env');

// Helper to retrieve env vars with multiple fallbacks
function get_env_var($key, $default = '') {
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return $val;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return $_ENV[$key];
    }
    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return $_SERVER[$key];
    }
    return $default;
}

// Razorpay Credentials:
// Priority: Environment variables -> .env file. Never commit real keys to this file.
define('RAZORPAY_KEY_ID', get_env_var('RAZORPAY_KEY_ID', 'REPLACE_WITH_KEY_ID'));
define('RAZORPAY_KEY_SECRET', get_env_var('RAZORPAY_KEY_SECRET', 'REPLACE_WITH_KEY_SECRET'));
define('LEAD_WEBHOOK_URL', get_env_var('LEAD_WEBHOOK_URL', 'https://automation.theadvanceblog.in/webhook/rr-insta'));
define('EXPECTED_AMOUNT_PAISE', 4900); // ₹49 masterclass (default product)

// Products sold on the site. Prices are fixed here on the server; the browser only sends the product key.
$PRODUCTS = [
    'masterclass' => [
        'amount_paise' => 4900, // ₹49
        'label' => 'Warrior Mind Webinar',
    ],
    'warrior-mind-system' => [
        'amount_paise' => 499900, // ₹4,999
        'label' => 'The Warrior Mind System - 18-Day Program',
        'utm_source' => 'Webinar', // fixed traffic source for this product's Razorpay notes
    ],
];

// Look up a product by key; unknown or missing keys fall back to the ₹49 masterclass.
function get_product($key) {
    global $PRODUCTS;
    $key = is_string($key) ? $key : '';
    if (!isset($PRODUCTS[$key])) $key = 'masterclass';
    return array_merge(['key' => $key], $PRODUCTS[$key]);
}

// Helper: send JSON response and exit
function send_json($status, $data) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// Helper: Make cURL request to Razorpay REST API
function razorpay_api_request($endpoint, $payload = null, $method = 'GET') {
    $url = 'https://api.razorpay.com/v1/' . ltrim($endpoint, '/');
    $ch = curl_init($url);

    $headers = [
        'Content-Type: application/json',
        'Authorization: Basic ' . base64_encode(RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET)
    ];

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);

    if (strtoupper($method) === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($payload) ? $payload : json_encode($payload));
        }
    } elseif (strtoupper($method) !== 'GET') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        return ['error' => 'cURL error: ' . $curlError, 'http_code' => 500];
    }

    $data = json_decode($response, true);
    if (!is_array($data)) {
        return ['error' => 'Invalid JSON from Razorpay', 'raw' => $response, 'http_code' => $httpCode];
    }

    $data['http_code'] = $httpCode;
    return $data;
}
