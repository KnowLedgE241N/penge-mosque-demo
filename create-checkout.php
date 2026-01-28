<?php
require_once __DIR__ . '/config.php';

function bad_request($message) {
  http_response_code(400);
  echo $message;
  exit;
}

$amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
if ($amount <= 0) {
  bad_request('Invalid amount.');
}

$purpose = trim($_POST['purpose'] ?? 'General Donation');
$donor_name = trim($_POST['donor_name'] ?? '');
$donor_email = trim($_POST['donor_email'] ?? '');
$donor_address = trim($_POST['donor_address'] ?? '');
$donor_postcode = trim($_POST['donor_postcode'] ?? '');
$gift_aid = isset($_POST['gift_aid']) && $_POST['gift_aid'] === '1';
$gift_aid_scope = trim($_POST['gift_aid_scope'] ?? 'single');

if ($donor_name === '' || $donor_email === '') {
  bad_request('Name and email are required.');
}

if ($gift_aid && ($donor_address === '' || $donor_postcode === '')) {
  bad_request('Address and postcode are required for Gift Aid.');
}

if ($gift_aid && !in_array($gift_aid_scope, ['single', 'past_4_years_and_this', 'future'], true)) {
  bad_request('Invalid Gift Aid selection.');
}

$amount_pence = (int) round($amount * 100);
if ($amount_pence < 100) {
  bad_request('Minimum donation is £1.');
}

$success_url = $CONFIG['site_url'] . '/thank-you.html?session_id={CHECKOUT_SESSION_ID}';
$cancel_url = $CONFIG['site_url'] . '/donations.html?canceled=1';

$post_fields = http_build_query([
  'mode' => 'payment',
  'success_url' => $success_url,
  'cancel_url' => $cancel_url,
  'line_items[0][price_data][currency]' => 'gbp',
  'line_items[0][price_data][unit_amount]' => $amount_pence,
  'line_items[0][price_data][product_data][name]' => 'Donation - ' . $purpose,
  'line_items[0][quantity]' => 1,
  'customer_email' => $donor_email,
  'metadata[donor_name]' => $donor_name,
  'metadata[donor_email]' => $donor_email,
  'metadata[donor_address]' => $donor_address,
  'metadata[donor_postcode]' => $donor_postcode,
  'metadata[purpose]' => $purpose,
  'metadata[gift_aid]' => $gift_aid ? '1' : '0',
  'metadata[gift_aid_scope]' => $gift_aid_scope,
  'payment_intent_data[metadata][donor_name]' => $donor_name,
  'payment_intent_data[metadata][donor_email]' => $donor_email,
  'payment_intent_data[metadata][donor_address]' => $donor_address,
  'payment_intent_data[metadata][donor_postcode]' => $donor_postcode,
  'payment_intent_data[metadata][purpose]' => $purpose,
  'payment_intent_data[metadata][gift_aid]' => $gift_aid ? '1' : '0',
  'payment_intent_data[metadata][gift_aid_scope]' => $gift_aid_scope,
]);

$ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post_fields);
curl_setopt($ch, CURLOPT_USERPWD, $CONFIG['stripe_secret_key'] . ':');

$response = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($response === false || $status >= 400) {
  http_response_code(502);
  echo 'Stripe error. ' . $error;
  exit;
}

$session = json_decode($response, true);
if (!isset($session['url'])) {
  http_response_code(502);
  echo 'Stripe response missing Checkout URL.';
  exit;
}

header('Location: ' . $session['url'], true, 303);
exit;
