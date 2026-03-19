<?php
require_once __DIR__ . '/config/config.php';
echo '<pre>';
echo 'BASE_URL: ' . BASE_URL . "\n";
echo 'BASE_PATH: ' . BASE_PATH . "\n";
echo 'DOCUMENT_ROOT: ' . $_SERVER['DOCUMENT_ROOT'] . "\n";
echo 'SCRIPT_NAME: ' . $_SERVER['SCRIPT_NAME'] . "\n";
echo 'Project realpath: ' . realpath(__DIR__) . "\n";
echo '</pre>';
echo '<p>CSS deve carregar de: <code>' . BASE_URL . 'assets/css/style.css</code></p>';
echo '<link rel="stylesheet" href="' . BASE_URL . 'assets/css/style.css">';
echo '<p style="font-family:sans-serif">Se este texto tiver estilos, o CSS está a funcionar.</p>';
echo '<p><a href="' . BASE_URL . 'login.php">Ir para o login</a></p>';
