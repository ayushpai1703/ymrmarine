<?php
require __DIR__.'/bootstrap.php';
$user=ygsnCurrentUser();
if (!$user) {http_response_code(403);exit;}
$photo=ygsnDemoRead()['market_accounts'][$user['id']]['picture'] ?? '';
if ($photo !== '') {header('Content-Type: image/jpeg');echo base64_decode($photo);exit;}
header('Content-Type: image/svg+xml');
echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48"><rect width="48" height="48" rx="24" fill="#e4f2ff"/><circle cx="24" cy="18" r="8" fill="#3976aa"/><path d="M8 44a16 16 0 0 1 32 0" fill="#3976aa"/></svg>';
