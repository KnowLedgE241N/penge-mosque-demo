<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/supabase.php';

function verify_stripe_signature($payload, $sig_header, $secret, $tolerance = 300) {
  $parts = explode(',', $sig_header);
  $timestamp = null;
  $signatures = [];
  foreach ($parts as $part) {
    $kv = explode('=', $part, 2);
    if (count($kv) !== 2) {
      continue;
    }
    if ($kv[0] === 't') {
      $timestamp = $kv[1];
    } elseif ($kv[0] === 'v1') {
      $signatures[] = $kv[1];
    }
  }

  if ($timestamp === null || empty($signatures)) {
    return false;
  }

  if (abs(time() - (int) $timestamp) > $tolerance) {
    return false;
  }

  $signed_payload = $timestamp . '.' . $payload;
  $expected = hash_hmac('sha256', $signed_payload, $secret);
  foreach ($signatures as $sig) {
    if (hash_equals($expected, $sig)) {
      return true;
    }
  }
  return false;
}

$payload = @file_get_contents('php://input');
$sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

if (!verify_stripe_signature($payload, $sig_header, $CONFIG['stripe_webhook_secret'])) {
  http_response_code(400);
  echo 'Invalid signature';
  exit;
}

$event = json_decode($payload, true);
if (!isset($event['type'])) {
  http_response_code(400);
  echo 'Invalid event';
  exit;
}

if ($event['type'] === 'checkout.session.completed') {
  $session = $event['data']['object'];
  if (($session['payment_status'] ?? '') !== 'paid') {
    http_response_code(200);
    echo 'Not paid';
    exit;
  }

  $metadata = $session['metadata'] ?? [];
  $gift_aid = ($metadata['gift_aid'] ?? '0') === '1';
  $gift_aid_scope = $metadata['gift_aid_scope'] ?? 'single';

  $donation = [
    'stripe_session_id' => $session['id'],
    'stripe_payment_intent_id' => $session['payment_intent'] ?? null,
    'amount_pence' => $session['amount_total'] ?? 0,
    'currency' => $session['currency'] ?? 'gbp',
    'purpose' => $metadata['purpose'] ?? 'General Donation',
    'donor_name' => $metadata['donor_name'] ?? ($session['customer_details']['name'] ?? ''),
    'donor_email' => $metadata['donor_email'] ?? ($session['customer_details']['email'] ?? ''),
    'donor_address' => $metadata['donor_address'] ?? '',
    'donor_postcode' => $metadata['donor_postcode'] ?? '',
    'gift_aid_requested' => $gift_aid,
    'gift_aid_scope' => $gift_aid_scope,
    'paid' => true,
    'paid_at' => isset($session['created']) ? gmdate('c', (int) $session['created']) : gmdate('c'),
  ];

  $insert = supabase_insert('donations', $donation);
  if ($insert['status'] >= 300) {
    http_response_code(200);
    echo 'Donation insert skipped';
    exit;
  }

  $rows = json_decode($insert['body'], true);
  $donation_id = $rows[0]['id'] ?? null;

  if ($gift_aid && $donation_id) {
    $declaration_text = 'I am a UK taxpayer and understand that if I pay less Income Tax and/or Capital Gains Tax than the amount of Gift Aid claimed on all my donations in that tax year, it is my responsibility to pay any difference.';
    $giftaid = [
      'donation_id' => $donation_id,
      'donor_name' => $donation['donor_name'],
      'donor_email' => $donation['donor_email'],
      'donor_address' => $donation['donor_address'],
      'donor_postcode' => $donation['donor_postcode'],
      'charity_name' => $CONFIG['charity_name'],
      'declaration_text' => $declaration_text,
      'declaration_scope' => $gift_aid_scope,
      'uk_taxpayer_confirmed' => true,
      'declared_at' => gmdate('c'),
    ];
    supabase_insert('giftaid_declarations', $giftaid);
  }
}

http_response_code(200);
echo 'ok';
