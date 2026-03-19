<?php
// gestor/cursos.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/config.php';
requireGrupo(GRUPO_GESTOR);

$pdo   = getPDO();
$ok    = '';
$erros = [];
$pageTitle = 'Gestão de Cursos';

// Editar
$editCurso = null;
if (isset($_GET['editar'])) {
    $s = $pdo->prepare('SELECT * FROM cursos WHERE ID = ?');
    $s->execute([(int)$_GET['editar']]);
    $editCurso = $s->fetch();
}

// Ações POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao     = $_POST['acao'] ?? '';
    $nome     = trim($_POST['nome'] ?? '');
    $descricao= trim($_POST['descricao'] ?? '');
    $id       = (int)($_POST['id'] ?? 0);

    if (in_array($acao, ['criar', 'editar'], true)) {
        if ($nome === '') $erros[] = 'O nome do curso é obrigatório.';
        if (empty($erros)) {
            if ($acao === 'criar') {
                $pdo->prepare('INSERT INTO cursos (Nome, Descricao, Ativo) VALUES (?,?,1)')->execute([$nome, $descricao]);
                $ok = 'Curso criado com sucesso.';
            } else {
                $pdo->prepare('UPDATE cursos SET Nome=?, Descricao=? WHERE ID=?')->execute([$nome, $descricao, $id]);
                $ok = 'Curso atualizado.';
                $editCurso = null;
            }
        }
    } elseif ($acao === 'toggle' && $id > 0) {
        $pdo->prepare('UPDATE cursos SET Ativo = NOT Ativo WHERE ID=?')->execute([$id]);
        $ok = 'Estado do curso alterado.';
    }
}

$cursos = $pdo->query('SELECT * FROM cursos ORDER BY Nome')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <h1>Gestão de Cursos</h1>
    <p>Cria, edita e gere os cursos disponíveis.</p>
</div>

<?php if ($ok):  ?><div class="alert alert-success" data-auto-dismiss><?= htmlspecialchars($ok) ?></div><?php endif; ?>
<?php foreach ($erros as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<div class="form-grid" style="gap:1.5rem;align-items:start">
<!-- Formulário -->
<div class="card">
    <p class="card-title"><?= $editCurso ? 'Editar curso' : 'Novo curso' ?></p>
    <form method="POST">
        <input type="hidden" name="acao" value="<?= $editCurso ? 'editar' : 'criar' ?>">
        <?php if ($editCurso): ?>
            <input type="hidden" name="id" value="<?= $editCurso['ID'] ?>">
        <?php endif; ?>
        <div class="form-group" style="margin-bottom:.85rem">
            <label for="nome">Nome do curso *</label>
            <input type="text" id="nome" name="nome" required maxlength="200"
                value="<?= htmlspecialchars($editCurso['Nome'] ?? '') ?>">
        </div>
        <div class="form-group" style="margin-bottom:.85rem">
            <label for="descricao">Descrição</label>
            <textarea id="descricao" name="descricao" rows="3"><?= htmlspecialchars($editCurso['Descricao'] ?? '') ?></textarea>
        </div>
        <div class="btn-group">
            <button type="submit" class="btn btn-primary"><?= $editCurso ? '💾 Guardar' : '➕ Criar' ?></button>
            <?php if ($editCurso): ?>
                <a href="<?= BASE_URL ?>gestor/cursos.php" class="btn btn-secondary">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Lista -->
<div class="card">
    <p class="card-title">Cursos (<?= count($cursos) ?>)</p>
    <div class="table-wrap">
    <table>
        <thead><tr><th>#</th><th>Nome</th><th>Estado</th><th>Ações</th></tr></thead>
        <tbody>
        <?php foreach ($cursos as $c): ?>
        <tr>
            <td><?= $c['ID'] ?></td>
            <td>
                <?= htmlspecialchars($c['Nome']) ?>
                <?php if ($c['Descricao']): ?>
                    <br><small style="color:var(--gray-500)"><?= htmlspecialchars(mb_substr($c['Descricao'], 0, 60)) ?>...</small>
                <?php endif; ?>
            </td>
            <td>
                <span class="badge <?= $c['Ativo'] ? 'badge-aprovada' : 'badge-rejeitada' ?>">
                    <?= $c['Ativo'] ? 'Ativo' : 'Inativo' ?>
                </span>
            </td>
            <td>
                <div class="btn-group">
                    <a href="?editar=<?= $c['ID'] ?>" class="btn btn-secondary btn-sm">✏️ Editar</a>
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="acao" value="toggle">
                        <input type="hidden" name="id" value="<?= $c['ID'] ?>">
                        <button type="submit" class="btn btn-sm <?= $c['Ativo'] ? 'btn-danger' : 'btn-success' ?>"
                            data-confirm="<?= $c['Ativo'] ? 'Desativar' : 'Ativar' ?> este curso?">
                            <?= $c['Ativo'] ? '🚫 Desativar' : '✔ Ativar' ?>
                        </button>
                    </form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
