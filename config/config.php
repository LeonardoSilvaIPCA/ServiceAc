<?php
// config/config.php — Configuração central

// Calcula o BASE_URL comparando o caminho físico do projeto com o document root
$projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$documentRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));

// Remove o document root do caminho do projeto para obter o path relativo
$relativePath = str_replace($documentRoot, '', $projectRoot);
$relativePath = trim($relativePath, '/');

// BASE_URL: ex. "ipca/" ou "ipca/ipca/"
$basePath = ($relativePath !== '') ? '/' . $relativePath . '/' : '/';

define('BASE_URL', $basePath);
define('BASE_PATH', $projectRoot . '/');
