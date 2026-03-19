<?php
// gestor/disciplinas.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/config.php';
requireGrupo(GRUPO_GESTOR);

$pdo   = getPDO();
$ok    = '';
$erros = [];
$pageTitle = 'Gestão de Disciplinas';

$editDisc = null;
if (isset($_GET['editar'])) {
    $s = $pdo->prepare('SELECT * FROM disciplinas WHERE ID = ?');
    $s->execute([(int)$_GET['editar']]);
    $editDisc = $s->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao     = $_POST['acao'] ?? '';
    $nome     = trim($_POST['nome'] ?? '');
    $codigo   = trim($_POST['codigo'] ?? '');
    $creditos = (int)($_POST['creditos'] ?? 6);
    $id       = (int)($_POST['id'] ?? 0);

    if (in_array($acao, ['criar', 'editar'], true)) {
        if ($nome === '') $erros[] = 'O nome da disciplina é obrigatório.';
        if ($creditos < 1 || $creditos > 30) $erros[] = 'Créditos inválidos (1–30).';
        if (empty($erros)) {
            if ($acao === 'criar') {
                $pdo->prepare('INSERT INTO disciplinas (Nome_disc, Codigo, Creditos) VALUES (?,?,?)')->execute([$nome, $codigo ?: null, $creditos]);
                $ok = 'Disciplina criada.';
            } else {
                $pdo->prepare('UPDATE disciplinas SET Nome_disc=?, Codigo=?, Creditos=? WHERE ID=?')->execute([$nome, $codigo ?: null, $creditos, $id]);
                $ok = 'Disciplina atualizada.';
                $editDisc = null;
            }
        }
    } elseif ($acao === 'apagar' && $id > 0) {
        try {
            $pdo->prepare('DELETE FROM disciplinas WHERE ID=?')->execute([$id]);
            $ok = 'Disciplina removida.';
        } catch (PDOException) {
            $erros[] = 'Não é possível remover esta disciplina — está associada a um plano de estudos ou pauta.';
        }
    }
}

$discs = $pdo->query('SELECT * FROM disciplinas ORDER BY Nome_disc')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <h1>Gestão de Disciplinas</h1>
    <p>Gere as unidades curriculares disponíveis.</p>
</div>

<?php if ($ok):  ?><div class="alert alert-success" data-auto-dismiss><?= htmlspecialchars($ok) ?></div><?php endif; ?>
<?php foreach ($erros as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<div class="form-grid" style="gap:1.5rem;align-items:start">
<div class="card">
    <p class="card-title"><?= $editDisc ? 'Editar disciplina' : 'Nova disciplina' ?></p>
    <form method="POST">
        <input type="hidden" name="acao" value="<?= $editDisc ? 'editar' : 'criar' ?>">
        <?php if ($editDisc): ?><input type="hidden" name="id" value="<?= $editDisc['ID'] ?>"><?php endif; ?>
        <div class="form-group" style="margin-bottom:.85rem">
            <label>Nome *</label>
            <input type="text" name="nome" required maxlength="200" value="<?= htmlspecialchars($editDisc['Nome_disc'] ?? '') ?>">
        </div>
        <div class="form-group" style="margin-bottom:.85rem">
            <label>Código</label>
            <input type="text" name="codigo" maxlength="20" value="<?= htmlspecialchars($editDisc['Codigo'] ?? '') ?>">
        </div>
        <div class="form-group" style="margin-bottom:.85rem">
            <label>Créditos ECTS</label>
            <input type="number" name="creditos" min="1" max="30" value="<?= (int)($editDisc['Creditos'] ?? 6) ?>">
        </div>
        <div class="btn-group">
            <button type="submit" class="btn btn-primary"><?= $editDisc ? '💾 Guardar' : '➕ Criar' ?></button>
            <?php if ($editDisc): ?><a href="<?= BASE_URL ?>gestor/disciplinas.php" class="btn btn-secondary">Cancelar</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <p class="card-title">Disciplinas (<?= count($discs) ?>)</p>
    <div class="table-wrap">
    <table>
        <thead><tr><th>#</th><th>Nome</th><th>Código</th><th>ECTS</th><th>Ações</th></tr></thead>
        <tbody>
        <?php foreach ($discs as $d): ?>
        <tr>
            <td><?= $d['ID'] ?></td>
            <td><?= htmlspecialchars($d['Nome_disc']) ?></td>
            <td><?= htmlspecialchars($d['Codigo'] ?? '—') ?></td>
            <td><?= $d['Creditos'] ?></td>
            <td>
                <div class="btn-group">
                    <a href="?editar=<?= $d['ID'] ?>" class="btn btn-secondary btn-sm">✏️</a>
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="acao" value="apagar">
                        <input type="hidden" name="id" value="<?= $d['ID'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="Apagar esta disciplina?">🗑️</button>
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
