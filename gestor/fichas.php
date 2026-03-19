<?php
// gestor/fichas.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/config.php';
requireGrupo(GRUPO_GESTOR);

$pdo   = getPDO();
$login = $_SESSION['login'];
$ok    = '';
$erros = [];
$pageTitle = 'Fichas de Aluno';

// Aprovar / Rejeitar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id   = (int)($_POST['ficha_id'] ?? 0);
    $acao = $_POST['acao'] ?? '';
    $obs  = trim($_POST['observacoes'] ?? '');

    if ($id > 0 && in_array($acao, ['aprovar', 'rejeitar'], true)) {
        $estado = $acao === 'aprovar' ? 'aprovada' : 'rejeitada';
        if ($acao === 'rejeitar' && $obs === '') {
            $erros[] = 'Ao rejeitar uma ficha deves indicar o motivo nas observações.';
        } else {
            $upd = $pdo->prepare('UPDATE ficha_aluno SET estado=?, observacoes=?, validado_por=?, validado_em=NOW() WHERE ID=? AND estado="submetida"');
            $upd->execute([$estado, $obs ?: null, $login, $id]);
            $ok = 'Ficha ' . ($estado === 'aprovada' ? 'aprovada' : 'rejeitada') . ' com sucesso.';
        }
    }
}

// Filtro
$filtro  = $_GET['estado'] ?? 'submetida';
$allowed = ['submetida', 'aprovada', 'rejeitada', 'todas'];
if (!in_array($filtro, $allowed)) $filtro = 'submetida';

$where = $filtro === 'todas' ? '' : 'WHERE f.estado = ?';
$stmt  = $pdo->prepare("
    SELECT f.*, c.Nome as curso_nome, u.nome as aluno_nome, uv.nome as validador_nome
    FROM ficha_aluno f
    JOIN cursos c ON c.ID = f.curso_id
    JOIN users u ON u.login = f.login_aluno
    LEFT JOIN users uv ON uv.login = f.validado_por
    $where
    ORDER BY f.criado_em DESC
");
$filtro === 'todas' ? $stmt->execute() : $stmt->execute([$filtro]);
$fichas = $stmt->fetchAll();

// Detalhe de uma ficha
$detalhe = null;
if (isset($_GET['ver'])) {
    $sd = $pdo->prepare('SELECT f.*, c.Nome as curso_nome, u.nome as aluno_nome, uv.nome as validador_nome FROM ficha_aluno f JOIN cursos c ON c.ID=f.curso_id JOIN users u ON u.login=f.login_aluno LEFT JOIN users uv ON uv.login=f.validado_por WHERE f.ID=?');
    $sd->execute([(int)$_GET['ver']]);
    $detalhe = $sd->fetch();
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <h1>Fichas de Aluno</h1>
    <p>Valida e aprova as fichas submetidas pelos alunos.</p>
</div>

<?php if ($ok):  ?><div class="alert alert-success" data-auto-dismiss><?= htmlspecialchars($ok) ?></div><?php endif; ?>
<?php foreach ($erros as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<?php if ($detalhe): ?>
<!-- Painel de detalhe -->
<div class="card" style="margin-bottom:1.5rem;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
        <p class="card-title" style="margin:0">Detalhe da ficha — <?= htmlspecialchars($detalhe['aluno_nome'] ?: $detalhe['login_aluno']) ?></p>
        <a href="<?= BASE_URL ?>gestor/fichas.php?estado=<?= $filtro ?>" class="btn btn-secondary btn-sm">✕ Fechar</a>
    </div>

    <div style="display:grid;grid-template-columns:auto 1fr;gap:.4rem 1.5rem;font-size:.9rem;margin-bottom:1.25rem;">
        <strong>Login:</strong>     <span><?= htmlspecialchars($detalhe['login_aluno']) ?></span>
        <strong>Nome:</strong>      <span><?= htmlspecialchars($detalhe['nome_completo']) ?></span>
        <strong>Nascimento:</strong><span><?= $detalhe['data_nascimento'] ? date('d/m/Y', strtotime($detalhe['data_nascimento'])) : '—' ?></span>
        <strong>Nacionalidade:</strong><span><?= htmlspecialchars($detalhe['nacionalidade'] ?? '—') ?></span>
        <strong>Telefone:</strong>  <span><?= htmlspecialchars($detalhe['telefone'] ?? '—') ?></span>
        <strong>Morada:</strong>    <span><?= htmlspecialchars($detalhe['morada'] ?? '—') ?><?= $detalhe['codigo_postal'] ? ', ' . htmlspecialchars($detalhe['codigo_postal']) : '' ?><?= $detalhe['localidade'] ? ' ' . htmlspecialchars($detalhe['localidade']) : '' ?></span>
        <strong>Curso:</strong>     <span><?= htmlspecialchars($detalhe['curso_nome']) ?></span>
        <strong>Estado:</strong>    <span class="badge badge-<?= $detalhe['estado'] ?>"><?= ucfirst($detalhe['estado']) ?></span>
        <?php if ($detalhe['validado_em']): ?>
        <strong>Validado por:</strong><span><?= htmlspecialchars($detalhe['validador_nome'] ?? $detalhe['validado_por']) ?> em <?= date('d/m/Y H:i', strtotime($detalhe['validado_em'])) ?></span>
        <?php endif; ?>
        <?php if ($detalhe['observacoes']): ?>
        <strong>Observações:</strong><span><?= htmlspecialchars($detalhe['observacoes']) ?></span>
        <?php endif; ?>
    </div>

    <?php if (!empty($detalhe['foto_path'])): ?>
        <img src="<?= BASE_URL ?><?= htmlspecialchars($detalhe['foto_path']) ?>" class="photo-preview" alt="Foto do aluno">
    <?php endif; ?>

    <?php if ($detalhe['estado'] === 'submetida'): ?>
    <form method="POST" style="margin-top:1.25rem;border-top:1px solid var(--gray-200);padding-top:1.25rem;">
        <input type="hidden" name="ficha_id" value="<?= $detalhe['ID'] ?>">
        <div class="form-group" style="margin-bottom:.85rem;max-width:500px">
            <label>Observações / Justificação</label>
            <textarea name="observacoes" rows="3" placeholder="Opcional para aprovação, obrigatório para rejeição…"></textarea>
        </div>
        <div class="btn-group">
            <button type="submit" name="acao" value="aprovar" class="btn btn-success"
                data-confirm="Aprovar a ficha deste aluno?">✔ Aprovar ficha</button>
            <button type="submit" name="acao" value="rejeitar" class="btn btn-danger"
                data-confirm="Rejeitar esta ficha?">✘ Rejeitar ficha</button>
        </div>
    </form>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Filtros -->
<div style="display:flex;gap:.5rem;margin-bottom:1.25rem;flex-wrap:wrap;">
    <?php foreach (['submetida'=>'Submetidas','aprovada'=>'Aprovadas','rejeitada'=>'Rejeitadas','todas'=>'Todas'] as $v => $l): ?>
        <a href="?estado=<?= $v ?>" class="btn btn-sm <?= $filtro === $v ? 'btn-primary' : 'btn-secondary' ?>"><?= $l ?></a>
    <?php endforeach; ?>
</div>

<div class="card">
    <?php if (empty($fichas)): ?>
        <p style="color:var(--gray-500)">Não há fichas para mostrar neste estado.</p>
    <?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Aluno</th><th>Curso pretendido</th><th>Estado</th><th>Submetida em</th><th>Validado por</th><th>Ações</th></tr>
        </thead>
        <tbody>
        <?php foreach ($fichas as $f): ?>
        <tr <?= isset($_GET['ver']) && $_GET['ver'] == $f['ID'] ? 'style="background:var(--gray-100)"' : '' ?>>
            <td>
                <?= htmlspecialchars($f['aluno_nome'] ?: $f['login_aluno']) ?>
                <br><small style="color:var(--gray-500)"><?= htmlspecialchars($f['login_aluno']) ?></small>
            </td>
            <td><?= htmlspecialchars($f['curso_nome']) ?></td>
            <td><span class="badge badge-<?= $f['estado'] ?>"><?= ucfirst($f['estado']) ?></span></td>
            <td><?= date('d/m/Y H:i', strtotime($f['criado_em'])) ?></td>
            <td>
                <?= $f['validador_nome'] ? htmlspecialchars($f['validador_nome']) : '—' ?>
                <?php if ($f['validado_em']): ?>
                    <br><small><?= date('d/m/Y H:i', strtotime($f['validado_em'])) ?></small>
                <?php endif; ?>
            </td>
            <td>
                <a href="?estado=<?= $filtro ?>&ver=<?= $f['ID'] ?>" class="btn btn-secondary btn-sm">🔍 Ver</a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
