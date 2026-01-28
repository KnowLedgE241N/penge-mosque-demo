<?php
header('Content-Type: text/plain; charset=UTF-8');

$keys = [
  'STRIPE_SECRET_KEY',
  'STRIPE_WEBHOOK_SECRET',
  'SUPABASE_URL',
  'SUPABASE_SERVICE_ROLE_KEY',
  'SITE_URL',
  'CHARITY_NAME',
  'EXPORT_TOKEN',
];

foreach ($keys as $key) {
  $value = getenv($key);
  if ($value === false || $value === '') {
    echo $key . "=MISSING\n";
    continue;
  }
  $masked = $value;
  $len = strlen($masked);
  if ($len > 8) {
    $masked = substr($masked, 0, 4) . str_repeat('*', $len - 8) . substr($masked, -4);
  } else {
    $masked = str_repeat('*', $len);
  }
  echo $key . "=" . $masked . "\n";
}
