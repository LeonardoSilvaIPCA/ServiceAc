<?php
// includes/header.php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/config.php';
$grupoNome = getGrupoNome();
$loginAtual = $_SESSION['login'] ?? '';
$nomeAtual  = $_SESSION['nome']  ?? $loginAtual;
$b = BASE_URL;
?>
<!DOCTYPE html>
<html lang="pt" data-theme="light">
<script>document.documentElement.setAttribute('data-theme',localStorage.getItem('tema')||'light')</script>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'IPCA — Serviços Académicos') ?></title>
    <link rel="stylesheet" href="<?= $b ?>assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="header-inner">
        <a href="<?= $b ?>dashboard.php" class="logo">
            <span class="logo-icon">🎓</span>
            <span class="logo-text">IPCA <span class="logo-sub">Serviços Académicos</span></span>
        </a>
        <nav class="main-nav">
            <?php if (isAluno()): ?>
                <a href="<?= $b ?>aluno/ficha.php">Minha Ficha</a>
                <a href="<?= $b ?>aluno/matricula.php">Matrícula</a>
                <a href="<?= $b ?>aluno/estado.php">Estado dos Pedidos</a>
            <?php elseif (isFuncionario()): ?>
                <a href="<?= $b ?>funcionario/matriculas.php">Matrículas</a>
                <a href="<?= $b ?>funcionario/pautas.php">Pautas</a>
            <?php elseif (isGestor()): ?>
                <a href="<?= $b ?>gestor/cursos.php">Cursos</a>
                <a href="<?= $b ?>gestor/disciplinas.php">Disciplinas</a>
                <a href="<?= $b ?>gestor/plano_estudos.php">Plano de Estudos</a>
                <a href="<?= $b ?>gestor/fichas.php">Fichas de Aluno</a>
            <?php endif; ?>
        </nav>
        <div class="user-info">
            <button class="theme-toggle" id="themeToggle" title="Alternar tema claro/escuro">
                <span class="theme-icon-moon">🌙</span>
                <span class="theme-icon-sun">☀️</span>
            </button>
            <span class="user-badge <?= isGestor() ? 'badge-gestor' : (isFuncionario() ? 'badge-func' : 'badge-aluno') ?>">
                <?= htmlspecialchars($grupoNome) ?>
            </span>
            <a href="<?= $b ?>perfil.php" class="user-name-link" title="Editar perfil">
                <?= htmlspecialchars($nomeAtual) ?> <span class="edit-icon">✏️</span>
            </a>
            <a href="<?= $b ?>logout.php" class="btn-logout">Sair</a>
        </div>
    </div>
</header>
<main class="site-main">
