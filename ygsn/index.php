<?php
require __DIR__.'/config/config.php';
checkAuth();
header('Location: '.ygsnHome($_SESSION['role']), true, 303);
