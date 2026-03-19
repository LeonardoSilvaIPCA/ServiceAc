<?php
// login.php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/config.php';

if (estaAutenticado()) {
    header('Location: ' . BASE_URL . 'dashboard.php');
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $pwd   = $_POST['pwd'] ?? '';

    if ($login === '' || $pwd === '') {
        $erro = 'Preenche todos os campos.';
    } else {
        $pdo  = getPDO();
        $stmt = $pdo->prepare('SELECT login, pwd, grupo, nome, email FROM users WHERE login = ?');
        $stmt->execute([$login]);
        $user = $stmt->fetch();

        if ($user && password_verify($pwd, $user['pwd'])) {
            session_regenerate_id(true);
            $_SESSION['login']        = $user['login'];
            $_SESSION['grupo']        = (int)$user['grupo'];
            $_SESSION['nome']         = $user['nome'] ?: $user['login'];
            $_SESSION['ultimo_acesso']= time();
            header('Location: ' . BASE_URL . 'dashboard.php');
            exit;
        } else {
            $erro = 'Utilizador ou palavra-passe incorretos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — IPCA Serviços Académicos</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>
<div class="login-page">
    <div class="login-card">
        <div class="login-logo">
            <div class="icon">🎓</div>
            <h1>IPCA</h1>
            <p>Serviços Académicos</p>
        </div>

        <?php if (isset($_GET['expired'])): ?>
            <div class="alert alert-warning">A tua sessão expirou. Faz login novamente.</div>
        <?php endif; ?>
        <?php if ($erro): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= BASE_URL ?>login.php" novalidate>
            <div class="form-group">
                <label for="login">Utilizador</label>
                <input type="text" id="login" name="login" value="<?= htmlspecialchars($_POST['login'] ?? '') ?>" required autofocus autocomplete="username">
            </div>
            <div class="form-group">
                <label for="pwd">Palavra-passe</label>
                <input type="password" id="pwd" name="pwd" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-primary">Entrar</button>
        </form>

        <div class="login-hints">
            <strong>Contas de demonstração (password: <code>password</code>)</strong>
            Gestor: <code>gestor1</code> &nbsp;|&nbsp;
            Aluno: <code>aluno1</code> &nbsp;|&nbsp;
            Funcionário: <code>func1</code>
        </div>
    </div>
</div>
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>
