<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Redirigir según el estado de login
if (Auth::isLoggedIn()) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;
?>