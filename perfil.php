<?php
// perfil.php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/config.php';
requireAuth();

$pdo   = getPDO();
$login = $_SESSION['login'];
$erros = [];
$ok    = '';
$pageTitle = 'Editar Perfil';

// Buscar dados atuais
$stmt = $pdo->prepare('SELECT login, nome, email FROM users WHERE login = ?');
$stmt->execute([$login]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    // ── Atualizar dados pessoais ──
    if ($acao === 'dados') {
        $nome  = trim($_POST['nome']  ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($nome  === '') $erros[] = 'O nome não pode estar vazio.';
        if ($email === '') $erros[] = 'O email não pode estar vazio.';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erros[] = 'Email inválido.';

        if (empty($erros)) {
            $pdo->prepare('UPDATE users SET nome = ?, email = ? WHERE login = ?')
                ->execute([$nome, $email, $login]);
            $_SESSION['nome'] = $nome;
            $user['nome']  = $nome;
            $user['email'] = $email;
            $ok = 'Perfil atualizado com sucesso!';
        }
    }

    // ── Alterar password ──
    if ($acao === 'password') {
        $pwd_atual = $_POST['pwd_atual']     ?? '';
        $pwd_nova  = $_POST['pwd_nova']      ?? '';
        $pwd_conf  = $_POST['pwd_confirmar'] ?? '';

        // Verificar password atual
        $s = $pdo->prepare('SELECT pwd FROM users WHERE login = ?');
        $s->execute([$login]);
        $row = $s->fetch();

        if (!password_verify($pwd_atual, $row['pwd'])) {
            $erros[] = 'A palavra-passe atual está incorreta.';
        } elseif (strlen($pwd_nova) < 6) {
            $erros[] = 'A nova palavra-passe deve ter pelo menos 6 caracteres.';
        } elseif ($pwd_nova !== $pwd_conf) {
            $erros[] = 'A confirmação não coincide com a nova palavra-passe.';
        }

        if (empty($erros)) {
            $hash = password_hash($pwd_nova, PASSWORD_BCRYPT);
            $pdo->prepare('UPDATE users SET pwd = ? WHERE login = ?')->execute([$hash, $login]);
            $ok = 'Palavra-passe alterada com sucesso!';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <h1>Editar Perfil</h1>
    <p>Atualiza os teus dados pessoais e palavra-passe.</p>
</div>

<?php if ($ok):  ?><div class="alert alert-success" data-auto-dismiss><?= htmlspecialchars($ok) ?></div><?php endif; ?>
<?php foreach ($erros as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;align-items:start">

    <!-- Dados pessoais -->
    <div class="card">
        <p class="card-title">Dados pessoais</p>
        <form method="POST">
            <input type="hidden" name="acao" value="dados">
            <div class="form-group" style="margin-bottom:.85rem">
                <label>Login</label>
                <input type="text" value="<?= htmlspecialchars($user['login']) ?>" disabled>
                <span class="form-hint">O login não pode ser alterado.</span>
            </div>
            <div class="form-group" style="margin-bottom:.85rem">
                <label for="nome">Nome completo *</label>
                <input type="text" id="nome" name="nome" required maxlength="150"
                    value="<?= htmlspecialchars($user['nome'] ?? '') ?>">
            </div>
            <div class="form-group" style="margin-bottom:.85rem">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" required maxlength="150"
                    value="<?= htmlspecialchars($user['email'] ?? '') ?>">
            </div>
            <div class="form-group" style="margin-bottom:.85rem">
                <label>Perfil</label>
                <input type="text" value="<?= htmlspecialchars(getGrupoNome()) ?>" disabled>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">💾 Guardar dados</button>
            </div>
        </form>
    </div>

    <!-- Alterar password -->
    <div class="card">
        <p class="card-title">Alterar palavra-passe</p>
        <form method="POST">
            <input type="hidden" name="acao" value="password">
            <div class="form-group" style="margin-bottom:.85rem">
                <label for="pwd_atual">Palavra-passe atual *</label>
                <input type="password" id="pwd_atual" name="pwd_atual" required autocomplete="current-password">
            </div>
            <div class="form-group" style="margin-bottom:.85rem">
                <label for="pwd_nova">Nova palavra-passe *</label>
                <input type="password" id="pwd_nova" name="pwd_nova" required minlength="6" autocomplete="new-password">
                <span class="form-hint">Mínimo 6 caracteres.</span>
            </div>
            <div class="form-group" style="margin-bottom:.85rem">
                <label for="pwd_confirmar">Confirmar nova palavra-passe *</label>
                <input type="password" id="pwd_confirmar" name="pwd_confirmar" required autocomplete="new-password">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">🔒 Alterar palavra-passe</button>
            </div>
        </form>
    </div>

</div>

<!-- Preferência de tema -->
<div class="card" style="margin-top:1.5rem;">
    <p class="card-title">Aparência</p>
    <div style="display:flex;align-items:center;gap:1rem;">
        <span style="font-size:.9rem;color:var(--gray-700)">Tema da interface</span>
        <button class="theme-toggle-big" id="themeBigToggle">
            <span id="themeBigLabel">🌙 Modo escuro</span>
        </button>
    </div>
    <p class="form-hint" style="margin-top:.5rem">A preferência é guardada automaticamente no teu browser.</p>
</div>

<style>
.theme-toggle-big {
    padding: .45rem 1rem; border-radius: 20px; border: 1px solid var(--gray-300);
    background: var(--gray-100); color: var(--gray-700); cursor: pointer;
    font-size: .875rem; transition: background .15s;
}
.theme-toggle-big:hover { background: var(--gray-200); }
</style>
<script>
const bigBtn = document.getElementById('themeBigToggle');
const bigLabel = document.getElementById('themeBigLabel');

function updateBigBtn() {
    const theme = document.documentElement.getAttribute('data-theme');
    bigLabel.textContent = theme === 'dark' ? '☀️ Modo claro' : '🌙 Modo escuro';
}
updateBigBtn();

bigBtn.addEventListener('click', () => {
    const current = document.documentElement.getAttribute('data-theme');
    const next = current === 'light' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', next);
    localStorage.setItem('tema', next);
    updateBigBtn();
    // Sync header toggle too
    const headerBtn = document.getElementById('themeToggle');
    if (headerBtn) headerBtn.dispatchEvent(new Event('synced'));
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
