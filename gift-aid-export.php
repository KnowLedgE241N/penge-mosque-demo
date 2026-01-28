<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/supabase.php';

if (empty($CONFIG['export_token'])) {
  http_response_code(500);
  echo 'EXPORT_TOKEN not configured';
  exit;
}

$token = $_GET['token'] ?? '';
if (!hash_equals($CONFIG['export_token'], $token)) {
  http_response_code(403);
  echo 'Forbidden';
  exit;
}

$start = $_GET['start'] ?? '';
$end = $_GET['end'] ?? '';

$filters = [
  'select=donor_name,donor_address,donor_postcode,amount_pence,paid_at',
  'gift_aid_requested=eq.true',
  'paid=eq.true',
  'order=paid_at.asc',
];

if (!empty($start)) {
  $filters[] = 'paid_at=gte.' . $start;
}
if (!empty($end)) {
  $filters[] = 'paid_at=lte.' . $end;
}

$query = implode('&', $filters);
$response = supabase_request('GET', 'donations', $query);
if ($response['status'] >= 300) {
  http_response_code(502);
  echo 'Supabase query failed';
  exit;
}

$rows = json_decode($response['body'], true);

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="gift-aid-export.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Title', 'Name', 'House name or number', 'Postcode', 'Donation date', 'Donation amount', 'Aggregated donations', 'Sponsored event']);

foreach ($rows as $row) {
  $date = '';
  if (!empty($row['paid_at'])) {
    $date = gmdate('d/m/Y', strtotime($row['paid_at']));
  }
  $amount = number_format(((int) $row['amount_pence']) / 100, 2, '.', '');
  fputcsv($out, [
    '',
    $row['donor_name'] ?? '',
    $row['donor_address'] ?? '',
    $row['donor_postcode'] ?? '',
    $date,
    $amount,
    '',
    '',
  ]);
}

fclose($out);
