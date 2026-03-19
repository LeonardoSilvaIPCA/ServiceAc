<?php
// index.php — redireciona para dashboard ou login
require_once __DIR__ . '/config/auth.php';
if (estaAutenticado()) {
    header('Location: ' . BASE_URL . 'dashboard.php');
} else {
    header('Location: ' . BASE_URL . 'login.php');
}
exit;
