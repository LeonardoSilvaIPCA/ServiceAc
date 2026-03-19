<?php
// config/auth.php — Gestão de sessão e autorização
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 3600,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

define('GRUPO_GESTOR',     1);
define('GRUPO_ALUNO',      2);
define('GRUPO_FUNCIONARIO',3);

function estaAutenticado(): bool {
    return isset($_SESSION['login']) && !empty($_SESSION['login']);
}

function requireAuth(): void {
    if (!estaAutenticado()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
    // Expiração de sessão — 1 hora de inatividade
    if (isset($_SESSION['ultimo_acesso']) && (time() - $_SESSION['ultimo_acesso']) > 3600) {
        session_unset();
        session_destroy();
        header('Location: ' . BASE_URL . 'login.php?expired=1');
        exit;
    }
    $_SESSION['ultimo_acesso'] = time();
}

function requireGrupo(int ...$grupos): void {
    requireAuth();
    if (!in_array($_SESSION['grupo'], $grupos, true)) {
        header('Location: ' . BASE_URL . 'dashboard.php?erro=acesso');
        exit;
    }
}

function getGrupoNome(): string {
    return match((int)($_SESSION['grupo'] ?? 0)) {
        GRUPO_GESTOR      => 'Gestor Pedagógico',
        GRUPO_ALUNO       => 'Aluno',
        GRUPO_FUNCIONARIO => 'Funcionário dos Serviços Académicos',
        default           => 'Desconhecido',
    };
}

function isGestor(): bool     { return (int)($_SESSION['grupo'] ?? 0) === GRUPO_GESTOR; }
function isAluno(): bool      { return (int)($_SESSION['grupo'] ?? 0) === GRUPO_ALUNO; }
function isFuncionario(): bool{ return (int)($_SESSION['grupo'] ?? 0) === GRUPO_FUNCIONARIO; }
