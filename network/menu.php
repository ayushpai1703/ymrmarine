<?php
require __DIR__.'/bootstrap.php';
$user=ygsnCurrentUser();
if ($user) accountMenu($user); else http_response_code(204);
