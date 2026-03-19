<?php
// funcionario/matriculas.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/config.php';
requireGrupo(GRUPO_FUNCIONARIO);

$pdo   = getPDO();
$login = $_SESSION['login'];
$ok    = '';
$erro  = '';
$pageTitle = 'Gestão de Matrículas';

// Aprovar / Rejeitar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = (int)($_POST['matricula_id'] ?? 0);
    $acao     = $_POST['acao'] ?? '';
    $obs      = trim($_POST['observacoes'] ?? '');

    if ($id > 0 && in_array($acao, ['aprovar', 'rejeitar'], true)) {
        $estado = $acao === 'aprovar' ? 'aprovada' : 'rejeitada';
        $upd = $pdo->prepare('UPDATE matriculas SET estado=?, observacoes=?, decidido_por=?, decidido_em=NOW() WHERE ID=? AND estado="pendente"');
        $upd->execute([$estado, $obs ?: null, $login, $id]);
        $ok = 'Matrícula ' . ($estado === 'aprovada' ? 'aprovada' : 'rejeitada') . ' com sucesso.';
    } else {
        $erro = 'Ação inválida.';
    }
}

// Filtro
$filtro = $_GET['estado'] ?? 'pendente';
$allowed = ['pendente', 'aprovada', 'rejeitada', 'todas'];
if (!in_array($filtro, $allowed)) $filtro = 'pendente';

$where = $filtro === 'todas' ? '' : 'WHERE m.estado = ?';
$stmt  = $pdo->prepare("SELECT m.*, c.Nome as curso_nome, u.nome as aluno_nome, u2.nome as decididor_nome
    FROM matriculas m
    JOIN cursos c ON c.ID = m.curso_id
    JOIN users u ON u.login = m.login_aluno
    LEFT JOIN users u2 ON u2.login = m.decidido_por
    $where
    ORDER BY m.criado_em DESC");
$filtro === 'todas' ? $stmt->execute() : $stmt->execute([$filtro]);
$lista = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <h1>Gestão de Matrículas</h1>
    <p>Aprova ou rejeita pedidos de matrícula dos alunos.</p>
</div>

<?php if ($ok):  ?><div class="alert alert-success" data-auto-dismiss><?= htmlspecialchars($ok) ?></div><?php endif; ?>
<?php if ($erro): ?><div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div><?php endif; ?>

<!-- Filtros -->
<div style="display:flex;gap:.5rem;margin-bottom:1.25rem;flex-wrap:wrap;">
    <?php foreach (['pendente'=>'Pendentes','aprovada'=>'Aprovadas','rejeitada'=>'Rejeitadas','todas'=>'Todas'] as $v => $l): ?>
        <a href="?estado=<?= $v ?>" class="btn btn-sm <?= $filtro === $v ? 'btn-primary' : 'btn-secondary' ?>"><?= $l ?></a>
    <?php endforeach; ?>
</div>

<div class="card">
    <?php if (empty($lista)): ?>
        <p style="color:var(--gray-500);padding:.5rem 0;">Não há matrículas para mostrar.</p>
    <?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>#</th><th>Aluno</th><th>Curso</th><th>Ano letivo</th>
                <th>Estado</th><th>Submetido em</th><th>Decidido por</th><th>Ações</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($lista as $m): ?>
        <tr>
            <td><?= $m['ID'] ?></td>
            <td><?= htmlspecialchars($m['aluno_nome'] ?: $m['login_aluno']) ?><br><small style="color:var(--gray-500)"><?= htmlspecialchars($m['login_aluno']) ?></small></td>
            <td><?= htmlspecialchars($m['curso_nome']) ?></td>
            <td><?= htmlspecialchars($m['ano_letivo']) ?></td>
            <td><span class="badge badge-<?= $m['estado'] ?>"><?= ucfirst($m['estado']) ?></span></td>
            <td><?= date('d/m/Y H:i', strtotime($m['criado_em'])) ?></td>
            <td><?= $m['decididor_nome'] ? htmlspecialchars($m['decididor_nome']) : '—' ?>
                <?php if ($m['decidido_em']): ?><br><small><?= date('d/m/Y H:i', strtotime($m['decidido_em'])) ?></small><?php endif; ?>
                <?php if ($m['observacoes']): ?><br><small style="color:var(--gray-500)"><?= htmlspecialchars($m['observacoes']) ?></small><?php endif; ?>
            </td>
            <td>
                <?php if ($m['estado'] === 'pendente'): ?>
                <form method="POST" style="display:inline">
                    <input type="hidden" name="matricula_id" value="<?= $m['ID'] ?>">
                    <div style="display:flex;flex-direction:column;gap:.35rem;min-width:180px;">
                        <input type="text" name="observacoes" placeholder="Observações (opcional)" style="font-size:.8rem;padding:.3rem .5rem;">
                        <div class="btn-group">
                            <button type="submit" name="acao" value="aprovar" class="btn btn-success btn-sm"
                                data-confirm="Aprovar esta matrícula?">✔ Aprovar</button>
                            <button type="submit" name="acao" value="rejeitar" class="btn btn-danger btn-sm"
                                data-confirm="Rejeitar esta matrícula?">✘ Rejeitar</button>
                        </div>
                    </div>
                </form>
                <?php else: ?>
                    <span style="color:var(--gray-400);font-size:.8rem;">Concluído</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
