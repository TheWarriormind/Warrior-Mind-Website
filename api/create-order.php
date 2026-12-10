<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json(405, ['error' => 'Method not allowed. Only POST is accepted.']);
}

// Check credentials
if (strpos(RAZORPAY_KEY_ID, 'REPLACE') !== false || strpos(RAZORPAY_KEY_SECRET, 'REPLACE') !== false) {
    send_json(500, [
        'error' => 'Razorpay API credentials not configured. Please set RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET in api/config.php or .env file.'
    ]);
}

$rawInput = file_get_contents('php://input');
$body = json_decode($rawInput, true);

if (!is_array($body) || !isset($body['lead'])) {
    send_json(400, ['error' => 'Invalid request payload. Lead data is required.']);
}

$lead = $body['lead'];
$name = trim(isset($lead['name']) ? $lead['name'] : '');
$whatsapp = trim(isset($lead['whatsapp']) ? $lead['whatsapp'] : '');
$email = trim(isset($lead['email']) ? $lead['email'] : '');

if (empty($name) || empty($whatsapp)) {
    send_json(400, ['error' => 'Please provide a valid name and WhatsApp number.']);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    send_json(400, ['error' => 'Please provide a valid email address.']);
}

// Work out where the visitor came from, for the Razorpay notes.
// Uses the utm_source from the link (e.g. ?utm_source=instagram), then the referrer as a fallback.
function traffic_source_label($lead) {
    $src = strtolower(trim(isset($lead['utm_source']) && is_string($lead['utm_source']) ? $lead['utm_source'] : ''));
    $ref = strtolower(isset($lead['referrer']) && is_string($lead['referrer']) ? $lead['referrer'] : '');

    if ($src !== '') {
        if (strpos($src, 'insta') !== false || preg_match('/^ig([_\-].*)?$/', $src)) return 'Insta';
        if (strpos($src, 'youtube') !== false || preg_match('/^yt([_\-].*)?$/', $src)) return 'YT';
        return substr(preg_replace('/[^a-z0-9_\-. ]/', '', $src), 0, 60);
    }
    if (strpos($ref, 'instagram.') !== false) return 'Insta';
    if (strpos($ref, 'youtube.') !== false || strpos($ref, 'youtu.be') !== false) return 'YT';
    return 'Direct';
}

$utmSource = traffic_source_label($lead);
if ($utmSource === '') $utmSource = 'Direct';

$product = get_product(isset($body['product']) ? $body['product'] : '');

if (!empty($product['utm_source'])) {
    $utmSource = $product['utm_source'];
}

$receiptId = 'wm_' . time() . '_' . substr(bin2hex(random_bytes(3)), 0, 6);

$orderPayload = [
    'amount' => $product['amount_paise'],
    'currency' => 'INR',
    'receipt' => $receiptId,
    'notes' => [
        'product' => $product['label'],
        'product_key' => $product['key'],
        'source' => 'landing-page',
        'lead_name' => substr($name, 0, 40),
        'lead_email' => substr($email, 0, 120),
        'lead_whatsapp' => isset($lead['whatsapp_full']) ? $lead['whatsapp_full'] : $whatsapp,
        'utm_source' => $utmSource
    ]
];

$order = razorpay_api_request('orders', $orderPayload, 'POST');

if (isset($order['error']) || empty($order['id'])) {
    $errorMsg = isset($order['error']['description']) ? $order['error']['description'] :
                (isset($order['error']) && is_string($order['error']) ? $order['error'] : 'Failed to create payment order with Razorpay.');
    send_json(500, ['error' => $errorMsg]);
}

send_json(200, [
    'order_id' => $order['id'],
    'amount' => $order['amount'],
    'currency' => $order['currency'],
    'key_id' => RAZORPAY_KEY_ID,
    'utm_source' => $utmSource
]);
