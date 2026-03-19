<?php
// dashboard.php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/config.php';
requireAuth();

$pdo = getPDO();
$pageTitle = 'Dashboard';

// Stats por perfil
if (isAluno()) {
    $ficha = $pdo->prepare('SELECT estado FROM ficha_aluno WHERE login_aluno = ? ORDER BY ID DESC LIMIT 1');
    $ficha->execute([$_SESSION['login']]);
    $fichaRow = $ficha->fetch();

    $mat = $pdo->prepare('SELECT estado FROM matriculas WHERE login_aluno = ? ORDER BY ID DESC LIMIT 1');
    $mat->execute([$_SESSION['login']]);
    $matRow = $mat->fetch();

    $notas = $pdo->prepare('SELECT COUNT(*) as total FROM notas WHERE login_aluno = ?');
    $notas->execute([$_SESSION['login']]);
    $notasCount = $notas->fetchColumn();

} elseif (isFuncionario()) {
    $pendentes = $pdo->query('SELECT COUNT(*) FROM matriculas WHERE estado = "pendente"')->fetchColumn();
    $pautas    = $pdo->query('SELECT COUNT(*) FROM pautas')->fetchColumn();
    $total_mat = $pdo->query('SELECT COUNT(*) FROM matriculas')->fetchColumn();

} elseif (isGestor()) {
    $cursos    = $pdo->query('SELECT COUNT(*) FROM cursos WHERE Ativo = 1')->fetchColumn();
    $discs     = $pdo->query('SELECT COUNT(*) FROM disciplinas')->fetchColumn();
    $fichas_p  = $pdo->query('SELECT COUNT(*) FROM ficha_aluno WHERE estado = "submetida"')->fetchColumn();
    $alunos    = $pdo->query('SELECT COUNT(*) FROM users WHERE grupo = 2')->fetchColumn();
}

include __DIR__ . '/includes/header.php';
?>
<div class="welcome-banner">
    <h2>Olá, <?= htmlspecialchars($_SESSION['nome']) ?>!</h2>
    <p><?= htmlspecialchars(getGrupoNome()) ?> — <?= date('d \d\e F \d\e Y') ?></p>
</div>

<?php if (isset($_GET['erro']) && $_GET['erro'] === 'acesso'): ?>
    <div class="alert alert-danger">Não tens permissão para aceder a essa página.</div>
<?php endif; ?>

<?php if (isAluno()): ?>
<div class="stats-grid">
    <div class="stat-card <?= ($fichaRow['estado'] ?? '') === 'aprovada' ? 'green' : 'blue' ?>">
        <div class="stat-label">Ficha de Aluno</div>
        <div class="stat-value"><?= $fichaRow ? ucfirst($fichaRow['estado']) : 'Por preencher' ?></div>
    </div>
    <div class="stat-card <?= ($matRow['estado'] ?? '') === 'aprovada' ? 'green' : 'amber' ?>">
        <div class="stat-label">Matrícula</div>
        <div class="stat-value"><?= $matRow ? ucfirst($matRow['estado']) : 'Sem pedido' ?></div>
    </div>
    <div class="stat-card blue">
        <div class="stat-label">Notas Registadas</div>
        <div class="stat-value"><?= $notasCount ?></div>
    </div>
</div>
<div class="card">
    <p class="card-title">Acesso rápido</p>
    <div class="btn-group">
        <a href="<?= BASE_URL ?>aluno/ficha.php" class="btn btn-primary">📋 Minha Ficha</a>
        <a href="<?= BASE_URL ?>aluno/matricula.php" class="btn btn-secondary">📝 Pedido de Matrícula</a>
        <a href="<?= BASE_URL ?>aluno/estado.php" class="btn btn-secondary">🔍 Estado dos Pedidos</a>
    </div>
</div>

<?php elseif (isFuncionario()): ?>
<div class="stats-grid">
    <div class="stat-card amber">
        <div class="stat-label">Matrículas Pendentes</div>
        <div class="stat-value"><?= $pendentes ?></div>
    </div>
    <div class="stat-card blue">
        <div class="stat-label">Total Matrículas</div>
        <div class="stat-value"><?= $total_mat ?></div>
    </div>
    <div class="stat-card green">
        <div class="stat-label">Pautas Criadas</div>
        <div class="stat-value"><?= $pautas ?></div>
    </div>
</div>
<div class="card">
    <p class="card-title">Acesso rápido</p>
    <div class="btn-group">
        <a href="<?= BASE_URL ?>funcionario/matriculas.php" class="btn btn-primary">📋 Gerir Matrículas</a>
        <a href="<?= BASE_URL ?>funcionario/pautas.php" class="btn btn-secondary">📊 Pautas de Avaliação</a>
    </div>
</div>

<?php elseif (isGestor()): ?>
<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-label">Cursos Ativos</div>
        <div class="stat-value"><?= $cursos ?></div>
    </div>
    <div class="stat-card blue">
        <div class="stat-label">Disciplinas</div>
        <div class="stat-value"><?= $discs ?></div>
    </div>
    <div class="stat-card amber">
        <div class="stat-label">Fichas por Validar</div>
        <div class="stat-value"><?= $fichas_p ?></div>
    </div>
    <div class="stat-card green">
        <div class="stat-label">Alunos Registados</div>
        <div class="stat-value"><?= $alunos ?></div>
    </div>
</div>
<div class="card">
    <p class="card-title">Acesso rápido</p>
    <div class="btn-group">
        <a href="<?= BASE_URL ?>gestor/cursos.php" class="btn btn-primary">🎓 Gerir Cursos</a>
        <a href="<?= BASE_URL ?>gestor/disciplinas.php" class="btn btn-secondary">📚 Disciplinas</a>
        <a href="<?= BASE_URL ?>gestor/plano_estudos.php" class="btn btn-secondary">📋 Plano de Estudos</a>
        <a href="<?= BASE_URL ?>gestor/fichas.php" class="btn btn-secondary">👤 Fichas de Aluno</a>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
