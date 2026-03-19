<?php
// gestor/plano_estudos.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/config.php';
requireGrupo(GRUPO_GESTOR);

$pdo   = getPDO();
$ok    = '';
$erros = [];
$pageTitle = 'Plano de Estudos';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao     = $_POST['acao'] ?? '';
    $curso_id = (int)($_POST['curso_id'] ?? 0);
    $disc_id  = (int)($_POST['disc_id'] ?? 0);
    $ano      = (int)($_POST['ano'] ?? 1);
    $semestre = (int)($_POST['semestre'] ?? 1);
    $id       = (int)($_POST['id'] ?? 0);

    if ($acao === 'adicionar') {
        if ($curso_id === 0) $erros[] = 'Seleciona um curso.';
        if ($disc_id  === 0) $erros[] = 'Seleciona uma disciplina.';
        if ($ano < 1 || $ano > 5) $erros[] = 'Ano inválido.';
        if ($semestre < 1 || $semestre > 2) $erros[] = 'Semestre inválido.';
        if (empty($erros)) {
            try {
                $pdo->prepare('INSERT INTO plano_estudos (CURSOS, DISCIPLINA, Ano, Semestre) VALUES (?,?,?,?)')->execute([$curso_id, $disc_id, $ano, $semestre]);
                $ok = 'Disciplina adicionada ao plano de estudos.';
            } catch (PDOException) {
                $erros[] = 'Esta disciplina já está no plano para este curso/ano/semestre.';
            }
        }
    } elseif ($acao === 'remover' && $id > 0) {
        $pdo->prepare('DELETE FROM plano_estudos WHERE ID=?')->execute([$id]);
        $ok = 'Disciplina removida do plano de estudos.';
    }
}

$cursos = $pdo->query('SELECT ID, Nome FROM cursos WHERE Ativo=1 ORDER BY Nome')->fetchAll();
$discs  = $pdo->query('SELECT ID, Nome_disc FROM disciplinas ORDER BY Nome_disc')->fetchAll();

$filtro_curso = (int)($_GET['curso'] ?? 0);
$where = $filtro_curso > 0 ? 'WHERE pe.CURSOS = ?' : '';
$stmt  = $pdo->prepare("SELECT pe.*, c.Nome as curso_nome, d.Nome_disc, d.Creditos FROM plano_estudos pe JOIN cursos c ON c.ID = pe.CURSOS JOIN disciplinas d ON d.ID = pe.DISCIPLINA $where ORDER BY c.Nome, pe.Ano, pe.Semestre");
$filtro_curso > 0 ? $stmt->execute([$filtro_curso]) : $stmt->execute();
$plano = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <h1>Plano de Estudos</h1>
    <p>Associa disciplinas aos cursos por ano e semestre.</p>
</div>

<?php if ($ok):  ?><div class="alert alert-success" data-auto-dismiss><?= htmlspecialchars($ok) ?></div><?php endif; ?>
<?php foreach ($erros as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<div class="card">
    <p class="card-title">Adicionar disciplina ao plano</p>
    <form method="POST">
        <input type="hidden" name="acao" value="adicionar">
        <div class="form-grid">
            <div class="form-group">
                <label>Curso *</label>
                <select name="curso_id" required>
                    <option value="">— Seleciona —</option>
                    <?php foreach ($cursos as $c): ?>
                        <option value="<?= $c['ID'] ?>"><?= htmlspecialchars($c['Nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Disciplina *</label>
                <select name="disc_id" required>
                    <option value="">— Seleciona —</option>
                    <?php foreach ($discs as $d): ?>
                        <option value="<?= $d['ID'] ?>"><?= htmlspecialchars($d['Nome_disc']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Ano curricular</label>
                <select name="ano">
                    <?php for ($i=1;$i<=4;$i++): ?>
                        <option value="<?=$i?>"><?=$i?>º ano</option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Semestre</label>
                <select name="semestre">
                    <option value="1">1º semestre</option>
                    <option value="2">2º semestre</option>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">➕ Adicionar</button>
        </div>
    </form>
</div>

<!-- Filtro por curso -->
<div style="margin:1.25rem 0 .75rem;display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
    <span style="font-size:.875rem;color:var(--gray-500)">Filtrar:</span>
    <a href="<?= BASE_URL ?>gestor/plano_estudos.php" class="btn btn-sm <?= !$filtro_curso ? 'btn-primary' : 'btn-secondary' ?>">Todos</a>
    <?php foreach ($cursos as $c): ?>
        <a href="?curso=<?= $c['ID'] ?>" class="btn btn-sm <?= $filtro_curso == $c['ID'] ? 'btn-primary' : 'btn-secondary' ?>">
            <?= htmlspecialchars($c['Nome']) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="card">
    <p class="card-title">Plano atual (<?= count($plano) ?> entradas)</p>
    <?php if (empty($plano)): ?>
        <p style="color:var(--gray-500)">Nenhuma disciplina associada.</p>
    <?php else: ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Curso</th><th>Disciplina</th><th>ECTS</th><th>Ano</th><th>Semestre</th><th>Ação</th></tr></thead>
        <tbody>
        <?php foreach ($plano as $pe): ?>
        <tr>
            <td><?= htmlspecialchars($pe['curso_nome']) ?></td>
            <td><?= htmlspecialchars($pe['Nome_disc']) ?></td>
            <td><?= $pe['Creditos'] ?></td>
            <td><?= $pe['Ano'] ?>º</td>
            <td><?= $pe['Semestre'] ?>º</td>
            <td>
                <form method="POST" style="display:inline">
                    <input type="hidden" name="acao" value="remover">
                    <input type="hidden" name="id" value="<?= $pe['ID'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm" data-confirm="Remover do plano de estudos?">🗑️</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
