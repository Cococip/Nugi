<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Disable public registration - hanya admin yang bisa menambah user
// Redirect ke login dengan pesan
$_SESSION['error_message'] = 'Registrasi ditutup. Silakan hubungi administrator untuk membuat akun baru.';
header('Location: ' . BASE_URL . 'login.php');
exit;
