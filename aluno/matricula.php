<?php
// aluno/matricula.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/config.php';
requireGrupo(GRUPO_ALUNO);

$pdo   = getPDO();
$login = $_SESSION['login'];
$erros = [];
$ok    = '';
$pageTitle = 'Pedido de Matrícula';

// Verificar ficha aprovada
$ficha = $pdo->prepare('SELECT * FROM ficha_aluno WHERE login_aluno = ? AND estado = "aprovada" LIMIT 1');
$ficha->execute([$login]);
$fichaAprovada = $ficha->fetch();

// Pedidos existentes
$pedidos = $pdo->prepare('SELECT m.*, c.Nome as curso_nome FROM matriculas m JOIN cursos c ON c.ID = m.curso_id WHERE m.login_aluno = ? ORDER BY m.criado_em DESC');
$pedidos->execute([$login]);
$listaPedidos = $pedidos->fetchAll();

// Tem pedido pendente ou aprovado?
$temAtivo = false;
foreach ($listaPedidos as $p) {
    if (in_array($p['estado'], ['pendente', 'aprovada'], true)) { $temAtivo = true; break; }
}

$cursos = $pdo->query('SELECT ID, Nome FROM cursos WHERE Ativo = 1 ORDER BY Nome')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$fichaAprovada) {
        $erros[] = 'A tua ficha de aluno ainda não foi aprovada. Não podes submeter uma matrícula.';
    } elseif ($temAtivo) {
        $erros[] = 'Já tens um pedido de matrícula ativo.';
    } else {
        $curso_id    = (int)($_POST['curso_id'] ?? 0);
        $ano_letivo  = trim($_POST['ano_letivo'] ?? '');

        if ($curso_id === 0)    $erros[] = 'Seleciona um curso.';
        if ($ano_letivo === '') $erros[] = 'Indica o ano letivo.';
        elseif (!preg_match('/^\d{4}\/\d{4}$/', $ano_letivo)) $erros[] = 'Formato do ano letivo inválido (ex: 2024/2025).';

        if (empty($erros)) {
            $ins = $pdo->prepare('INSERT INTO matriculas (login_aluno, curso_id, ano_letivo, estado) VALUES (?,?,?,?)');
            $ins->execute([$login, $curso_id, $ano_letivo, 'pendente']);
            $pedidos->execute([$login]);
            $listaPedidos = $pedidos->fetchAll();
            $temAtivo = true;
            $ok = 'Pedido de matrícula submetido com sucesso! Aguarda aprovação dos Serviços Académicos.';
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <h1>Pedido de Matrícula</h1>
    <p>Submete o teu pedido de inscrição num curso.</p>
</div>

<?php if (!$fichaAprovada): ?>
    <div class="alert alert-warning">
        ⚠️ A tua ficha de aluno ainda não foi aprovada. Submete e aguarda a validação antes de pedires a matrícula.
        <a href="<?= BASE_URL ?>aluno/ficha.php" style="margin-left:.5rem;">Ir para a ficha</a>
    </div>
<?php endif; ?>

<?php if ($ok): ?>
    <div class="alert alert-success" data-auto-dismiss><?= htmlspecialchars($ok) ?></div>
<?php endif; ?>
<?php foreach ($erros as $e): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<?php if ($fichaAprovada && !$temAtivo): ?>
<div class="card">
    <p class="card-title">Novo pedido de matrícula</p>
    <form method="POST" action="<?= BASE_URL ?>aluno/matricula.php">
        <div class="form-grid">
            <div class="form-group">
                <label for="curso_id">Curso *</label>
                <select id="curso_id" name="curso_id" required>
                    <option value="">— Seleciona —</option>
                    <?php foreach ($cursos as $c): ?>
                        <option value="<?= $c['ID'] ?>"><?= htmlspecialchars($c['Nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="ano_letivo">Ano letivo *</label>
                <input type="text" id="ano_letivo" name="ano_letivo" placeholder="ex: 2024/2025" maxlength="10" value="2024/2025">
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary" data-confirm="Confirmas o pedido de matrícula?">📤 Submeter pedido</button>
        </div>
    </form>
</div>
<?php endif; ?>

<?php if ($listaPedidos): ?>
<div class="card" style="margin-top:1.5rem;">
    <p class="card-title">Histórico de pedidos</p>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Curso</th>
                    <th>Ano letivo</th>
                    <th>Estado</th>
                    <th>Observações</th>
                    <th>Decidido em</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($listaPedidos as $p): ?>
                <tr>
                    <td><?= htmlspecialchars($p['curso_nome']) ?></td>
                    <td><?= htmlspecialchars($p['ano_letivo']) ?></td>
                    <td><span class="badge badge-<?= $p['estado'] ?>"><?= ucfirst($p['estado']) ?></span></td>
                    <td><?= $p['observacoes'] ? htmlspecialchars($p['observacoes']) : '—' ?></td>
                    <td><?= $p['decidido_em'] ? date('d/m/Y H:i', strtotime($p['decidido_em'])) : '—' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>