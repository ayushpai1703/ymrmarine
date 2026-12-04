<?php
require __DIR__.'/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {http_response_code(405);exit;}
csrf_require(); $_SESSION=[]; session_destroy();
header('Location: ../ygsn.html',true,303);
