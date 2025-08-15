<?php

$CONFIG = require __DIR__.'/Config.php';

if (!headers_sent() && !empty($CONFIG['debug'])) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
}

require __DIR__.'/helpers.php';
require __DIR__.'/DB.php';
require __DIR__.'/Auth.php';
require __DIR__.'/Users.php';
require __DIR__.'/DropboxService.php';

session_name($CONFIG['session_name'] ?? 'dbxmini_single');
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

if (empty($CONFIG['dropbox']['redirect_uri'])) {
    $CONFIG['dropbox']['redirect_uri'] = base_url(['action'=>'oauth_callback']);
}

ensure_schema_seed();