<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json(405, ['verified' => false, 'error' => 'Method not allowed. Only POST is accepted.']);
}

// Check credentials
if (strpos(RAZORPAY_KEY_ID, 'REPLACE') !== false || strpos(RAZORPAY_KEY_SECRET, 'REPLACE') !== false) {
    send_json(500, [
        'verified' => false,
        'error' => 'Razorpay API credentials not configured.'
    ]);
}

$rawInput = file_get_contents('php://input');
$body = json_decode($rawInput, true);

if (!is_array($body)) {
    send_json(400, ['verified' => false, 'error' => 'Invalid JSON payload.']);
}

$orderId = isset($body['razorpay_order_id']) ? trim($body['razorpay_order_id']) : '';
$paymentId = isset($body['razorpay_payment_id']) ? trim($body['razorpay_payment_id']) : '';
$signature = isset($body['razorpay_signature']) ? trim($body['razorpay_signature']) : '';
$lead = isset($body['lead']) && is_array($body['lead']) ? $body['lead'] : [];

if (empty($orderId) || empty($paymentId) || empty($signature)) {
    send_json(400, ['verified' => false, 'error' => 'Missing payment verification parameters.']);
}

// 1. Verify HMAC SHA256 signature
$expectedSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, RAZORPAY_KEY_SECRET);

if (!hash_equals($expectedSignature, $signature)) {
    send_json(400, ['verified' => false, 'error' => 'Payment signature verification failed.']);
}

// 2. Fetch payment details from Razorpay to confirm capture & correct amount
$payment = razorpay_api_request('payments/' . urlencode($paymentId), null, 'GET');

if (isset($payment['error']) || empty($payment['id'])) {
    send_json(400, ['verified' => false, 'error' => 'Could not verify payment with Razorpay.']);
}

// The product (and so the price) comes from the order notes we set on the server, not from the browser.
$order = razorpay_api_request('orders/' . urlencode($orderId), null, 'GET');
if (isset($order['error']) || empty($order['id'])) {
    send_json(400, ['verified' => false, 'error' => 'Could not load the order from Razorpay.']);
}
$product = get_product(isset($order['notes']['product_key']) ? $order['notes']['product_key'] : '');

if ($payment['order_id'] !== $orderId || 
    intval($payment['amount']) !== $product['amount_paise'] || 
    $payment['currency'] !== 'INR' || 
    $payment['status'] !== 'captured') {
    send_json(400, [
        'verified' => false, 
        'error' => 'Payment status is not captured for the expected order amount.'
    ]);
}

// 3. Forward lead to Lead Webhook URL
if (!empty(LEAD_WEBHOOK_URL)) {
    if (!empty($product['utm_source'])) {
        $lead['utm_source'] = $product['utm_source'];
    }
    $webhookPayload = array_merge($lead, [
        'payment_status' => 'paid',
        'payment_amount_inr' => $product['amount_paise'] / 100,
        'product' => $product['label'],
        'product_key' => $product['key'],
        'customer_name' => isset($order['notes']['lead_name']) ? $order['notes']['lead_name'] : '',
        'customer_email' => isset($order['notes']['lead_email']) ? $order['notes']['lead_email'] : '',
        'customer_whatsapp' => isset($order['notes']['lead_whatsapp']) ? $order['notes']['lead_whatsapp'] : '',
        'razorpay_order_id' => $orderId,
        'razorpay_payment_id' => $paymentId,
        'paid_at' => date('c')
    ]);

    $ch = curl_init(LEAD_WEBHOOK_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($webhookPayload));
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
    @curl_exec($ch);
    curl_close($ch);
}

send_json(200, ['verified' => true]);
