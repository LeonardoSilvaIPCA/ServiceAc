<?php
// funcionario/pautas.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/config.php';
requireGrupo(GRUPO_FUNCIONARIO);

$pdo   = getPDO();
$login = $_SESSION['login'];
$ok    = '';
$erros = [];
$pageTitle = 'Pautas de Avaliação';

// Criar pauta
if (isset($_POST['criar_pauta'])) {
    $disc_id    = (int)($_POST['disciplina_id'] ?? 0);
    $ano_letivo = trim($_POST['ano_letivo'] ?? '');
    $epoca      = $_POST['epoca'] ?? '';

    if ($disc_id === 0) $erros[] = 'Seleciona uma disciplina.';
    if ($ano_letivo === '' || !preg_match('/^\d{4}\/\d{4}$/', $ano_letivo)) $erros[] = 'Ano letivo inválido (ex: 2024/2025).';
    if (!in_array($epoca, ['Normal','Recurso','Especial'])) $erros[] = 'Época inválida.';

    if (empty($erros)) {
        try {
            $ins = $pdo->prepare('INSERT INTO pautas (disciplina_id, ano_letivo, epoca, criado_por) VALUES (?,?,?,?)');
            $ins->execute([$disc_id, $ano_letivo, $epoca, $login]);
            $pauta_id = $pdo->lastInsertId();

            // Inserir alunos com matrícula aprovada
            $alunos = $pdo->prepare('SELECT DISTINCT m.login_aluno FROM matriculas m WHERE m.estado = "aprovada"');
            $alunos->execute();
            $ins_nota = $pdo->prepare('INSERT IGNORE INTO notas (pauta_id, login_aluno) VALUES (?,?)');
            foreach ($alunos->fetchAll() as $a) {
                $ins_nota->execute([$pauta_id, $a['login_aluno']]);
            }
            $ok = 'Pauta criada com sucesso!';
        } catch (PDOException $e) {
            $erros[] = 'Já existe uma pauta para esta disciplina, ano letivo e época.';
        }
    }
}

// Guardar notas
if (isset($_POST['guardar_notas'])) {
    $pauta_id = (int)($_POST['pauta_id'] ?? 0);
    $notas    = $_POST['nota'] ?? [];
    $upd      = $pdo->prepare('UPDATE notas SET nota_final=? WHERE pauta_id=? AND login_aluno=?');
    foreach ($notas as $aluno_login => $nota) {
        $nota = trim($nota);
        $nota_val = ($nota === '' || $nota === null) ? null : (float)$nota;
        if ($nota_val !== null && ($nota_val < 0 || $nota_val > 20)) { $erros[] = "Nota inválida para $aluno_login."; continue; }
        $upd->execute([$nota_val, $pauta_id, $aluno_login]);
    }
    if (empty($erros)) $ok = 'Notas guardadas com sucesso!';
}

// Dados
$disciplinas = $pdo->query('SELECT ID, Nome_disc FROM disciplinas ORDER BY Nome_disc')->fetchAll();
$pautas = $pdo->query('SELECT p.*, d.Nome_disc, u.nome as criador_nome FROM pautas p JOIN disciplinas d ON d.ID = p.disciplina_id JOIN users u ON u.login = p.criado_por ORDER BY p.criado_em DESC')->fetchAll();

// Pauta selecionada para editar notas
$pauta_sel = isset($_GET['pauta']) ? (int)$_GET['pauta'] : null;
$notasList = [];
if ($pauta_sel) {
    $stmt = $pdo->prepare('SELECT n.*, u.nome as aluno_nome FROM notas n JOIN users u ON u.login = n.login_aluno WHERE n.pauta_id = ? ORDER BY u.nome');
    $stmt->execute([$pauta_sel]);
    $notasList = $stmt->fetchAll();
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <h1>Pautas de Avaliação</h1>
    <p>Cria pautas e lança notas finais dos alunos.</p>
</div>

<?php if ($ok):  ?><div class="alert alert-success" data-auto-dismiss><?= htmlspecialchars($ok) ?></div><?php endif; ?>
<?php foreach ($erros as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<!-- Criar pauta -->
<div class="card">
    <p class="card-title">Criar nova pauta</p>
    <form method="POST">
        <div class="form-grid">
            <div class="form-group">
                <label for="disciplina_id">Disciplina *</label>
                <select id="disciplina_id" name="disciplina_id" required>
                    <option value="">— Seleciona —</option>
                    <?php foreach ($disciplinas as $d): ?>
                        <option value="<?= $d['ID'] ?>"><?= htmlspecialchars($d['Nome_disc']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="ano_letivo">Ano letivo *</label>
                <input type="text" id="ano_letivo" name="ano_letivo" placeholder="2024/2025" value="2024/2025">
            </div>
            <div class="form-group">
                <label for="epoca">Época *</label>
                <select id="epoca" name="epoca" required>
                    <option value="Normal">Normal</option>
                    <option value="Recurso">Recurso</option>
                    <option value="Especial">Especial</option>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" name="criar_pauta" class="btn btn-primary">➕ Criar pauta</button>
        </div>
    </form>
</div>

<!-- Lista de pautas -->
<div class="card" style="margin-top:1.5rem;">
    <p class="card-title">Pautas existentes</p>
    <?php if (empty($pautas)): ?>
        <p style="color:var(--gray-500)">Ainda não foram criadas pautas.</p>
    <?php else: ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>#</th><th>Disciplina</th><th>Ano letivo</th><th>Época</th><th>Criado por</th><th>Data</th><th>Ações</th></tr></thead>
        <tbody>
        <?php foreach ($pautas as $p): ?>
        <tr <?= $pauta_sel == $p['ID'] ? 'style="background:var(--gray-50)"' : '' ?>>
            <td><?= $p['ID'] ?></td>
            <td><?= htmlspecialchars($p['Nome_disc']) ?></td>
            <td><?= htmlspecialchars($p['ano_letivo']) ?></td>
            <td><span class="badge badge-<?= $p['epoca'] ?>"><?= $p['epoca'] ?></span></td>
            <td><?= htmlspecialchars($p['criador_nome']) ?></td>
            <td><?= date('d/m/Y H:i', strtotime($p['criado_em'])) ?></td>
            <td><a href="?pauta=<?= $p['ID'] ?>" class="btn btn-secondary btn-sm">📝 Lançar notas</a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<!-- Lançar notas -->
<?php if ($pauta_sel && !empty($notasList)): ?>
<?php $pautaInfo = $pdo->prepare('SELECT p.*, d.Nome_disc FROM pautas p JOIN disciplinas d ON d.ID = p.disciplina_id WHERE p.ID = ?'); $pautaInfo->execute([$pauta_sel]); $pi = $pautaInfo->fetch(); ?>
<div class="card" style="margin-top:1.5rem;">
    <p class="card-title">
        Notas — <?= htmlspecialchars($pi['Nome_disc']) ?> &nbsp;|&nbsp; <?= htmlspecialchars($pi['ano_letivo']) ?> &nbsp;|&nbsp;
        <span class="badge badge-<?= $pi['epoca'] ?>"><?= $pi['epoca'] ?></span>
    </p>
    <form method="POST">
        <input type="hidden" name="pauta_id" value="<?= $pauta_sel ?>">
        <div class="table-wrap">
        <table>
            <thead><tr><th>Aluno</th><th>Login</th><th>Nota final (0–20)</th><th>Resultado</th></tr></thead>
            <tbody>
            <?php foreach ($notasList as $n): ?>
            <tr>
                <td><?= htmlspecialchars($n['aluno_nome'] ?: $n['login_aluno']) ?></td>
                <td><?= htmlspecialchars($n['login_aluno']) ?></td>
                <td>
                    <input type="number" name="nota[<?= htmlspecialchars($n['login_aluno']) ?>]"
                        class="nota-input" min="0" max="20" step="0.1"
                        value="<?= $n['nota_final'] !== null ? number_format($n['nota_final'], 1) : '' ?>"
                        placeholder="—">
                </td>
                <td>
                    <?php if ($n['nota_final'] !== null): ?>
                        <?php if ($n['nota_final'] >= 10): ?>
                            <span style="color:var(--success)">✔ Aprovado</span>
                        <?php else: ?>
                            <span style="color:var(--danger)">✘ Reprovado</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span style="color:var(--gray-400)">—</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <div class="form-actions">
            <button type="submit" name="guardar_notas" class="btn btn-primary">💾 Guardar notas</button>
            <a href="<?= BASE_URL ?>funcionario/pautas.php" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>
<?php elseif ($pauta_sel): ?>
<div class="alert alert-warning" style="margin-top:1rem;">Não há alunos com matrícula aprovada para adicionar a esta pauta.</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
