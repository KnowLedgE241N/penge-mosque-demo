<?php
function env_or_fail($key) {
  $val = getenv($key);
  if ($val === false || $val === '') {
    http_response_code(500);
    echo "Missing environment variable: " . $key;
    exit;
  }
  return $val;
}

function get_base_url() {
  $env = getenv('SITE_URL');
  if (!empty($env)) {
    return rtrim($env, '/');
  }
  $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
  $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
  return $scheme . '://' . $host;
}

$CONFIG = [
  'stripe_secret_key' => env_or_fail('STRIPE_SECRET_KEY'),
  'stripe_webhook_secret' => env_or_fail('STRIPE_WEBHOOK_SECRET'),
  'supabase_url' => env_or_fail('SUPABASE_URL'),
  'supabase_service_key' => env_or_fail('SUPABASE_SERVICE_ROLE_KEY'),
  'site_url' => get_base_url(),
  'charity_name' => getenv('CHARITY_NAME') ?: 'Penge Mosque & Islamic Centre',
  'export_token' => getenv('EXPORT_TOKEN') ?: '',
];
