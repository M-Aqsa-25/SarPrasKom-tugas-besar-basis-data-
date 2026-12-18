<?php
require 'config/auth.php';
require 'config/google_oauth.php';

if (!is_google_oauth_configured()) {
    header('Location: login.php?oauth_error=not_configured');
    exit;
}

$state = bin2hex(random_bytes(24));
$_SESSION['google_oauth_state'] = $state;

header('Location: ' . google_build_auth_url($state));
exit;
