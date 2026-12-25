<?php
require_once __DIR__ . '/includes/auth.php';
adm_start_session();
adm_require('dashboard');
adm_redirect('profile.php#password');
