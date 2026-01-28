<?php
require_once __DIR__ . '/config.php';

function supabase_request($method, $path, $query = '', $body = null, $prefer = '') {
  global $CONFIG;
  $base = rtrim($CONFIG['supabase_url'], '/') . '/rest/v1';
  $url = $base . '/' . ltrim($path, '/');
  if (!empty($query)) {
    $url .= '?' . $query;
  }

  $ch = curl_init($url);
  $headers = [
    'apikey: ' . $CONFIG['supabase_service_key'],
    'Authorization: Bearer ' . $CONFIG['supabase_service_key'],
    'Content-Type: application/json',
  ];
  if (!empty($prefer)) {
    $headers[] = 'Prefer: ' . $prefer;
  }

  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
  curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
  if ($body !== null) {
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
  }

  $response = curl_exec($ch);
  $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $error = curl_error($ch);
  curl_close($ch);

  return [
    'status' => $status,
    'body' => $response,
    'error' => $error,
  ];
}

function supabase_insert($table, $data) {
  return supabase_request('POST', $table, '', $data, 'return=representation');
}
