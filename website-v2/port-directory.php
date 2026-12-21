<?php
// Preserve existing navigation, bookmarks and port-specific URLs.
$port = $_GET['port'] ?? '';
$query = is_string($port) && preg_match('/^[0-9]{1,12}$/D', $port) ? '?port='.rawurlencode($port) : '';
header('Location: global-presence.php'.$query.'#pd-directory', true, 302);
exit;
