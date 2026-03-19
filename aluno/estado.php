<?php
// aluno/estado.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/config.php';
requireGrupo(GRUPO_ALUNO);

$pdo   = getPDO();
$login = $_SESSION['login'];
$pageTitle = 'Estado dos Pedidos';

$ficha = $pdo->prepare('SELECT f.*, c.Nome as curso_nome, u.nome as validador_nome FROM ficha_aluno f JOIN cursos c ON c.ID = f.curso_id LEFT JOIN users u ON u.login = f.validado_por WHERE f.login_aluno = ? ORDER BY f.ID DESC LIMIT 1');
$ficha->execute([$login]);
$fichaRow = $ficha->fetch();

$mats = $pdo->prepare('SELECT m.*, c.Nome as curso_nome, u.nome as decididor_nome FROM matriculas m JOIN cursos c ON c.ID = m.curso_id LEFT JOIN users u ON u.login = m.decidido_por WHERE m.login_aluno = ? ORDER BY m.criado_em DESC');
$mats->execute([$login]);
$matrRows = $mats->fetchAll();

$notas = $pdo->prepare('SELECT n.nota_final, d.Nome_disc, p.ano_letivo, p.epoca FROM notas n JOIN pautas p ON p.ID = n.pauta_id JOIN disciplinas d ON d.ID = p.disciplina_id WHERE n.login_aluno = ? ORDER BY p.ano_letivo DESC, d.Nome_disc');
$notas->execute([$login]);
$notasRows = $notas->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <h1>Estado dos Meus Pedidos</h1>
    <p>Consulta o estado da tua ficha, matrículas e notas.</p>
</div>

<!-- Ficha -->
<div class="card">
    <p class="card-title">Ficha de Aluno</p>
    <?php if ($fichaRow): ?>
    <table>
        <thead><tr><th>Curso</th><th>Estado</th><th>Observações</th><th>Validado por</th><th>Validado em</th></tr></thead>
        <tbody>
        <tr>
            <td><?= htmlspecialchars($fichaRow['curso_nome']) ?></td>
            <td><span class="badge badge-<?= $fichaRow['estado'] ?>"><?= ucfirst($fichaRow['estado']) ?></span></td>
            <td><?= $fichaRow['observacoes'] ? htmlspecialchars($fichaRow['observacoes']) : '—' ?></td>
            <td><?= $fichaRow['validador_nome'] ? htmlspecialchars($fichaRow['validador_nome']) : '—' ?></td>
            <td><?= $fichaRow['validado_em'] ? date('d/m/Y H:i', strtotime($fichaRow['validado_em'])) : '—' ?></td>
        </tr>
        </tbody>
    </table>
    <?php else: ?>
        <p style="color:var(--gray-500)">Ainda não preencheste a ficha. <a href="<?= BASE_URL ?>aluno/ficha.php">Preencher agora</a></p>
    <?php endif; ?>
</div>

<!-- Matrículas -->
<div class="card">
    <p class="card-title">Pedidos de Matrícula</p>
    <?php if ($matrRows): ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Curso</th><th>Ano letivo</th><th>Estado</th><th>Observações</th><th>Decidido por</th><th>Decidido em</th></tr></thead>
        <tbody>
        <?php foreach ($matrRows as $m): ?>
        <tr>
            <td><?= htmlspecialchars($m['curso_nome']) ?></td>
            <td><?= htmlspecialchars($m['ano_letivo']) ?></td>
            <td><span class="badge badge-<?= $m['estado'] ?>"><?= ucfirst($m['estado']) ?></span></td>
            <td><?= $m['observacoes'] ? htmlspecialchars($m['observacoes']) : '—' ?></td>
            <td><?= $m['decididor_nome'] ? htmlspecialchars($m['decididor_nome']) : '—' ?></td>
            <td><?= $m['decidido_em'] ? date('d/m/Y H:i', strtotime($m['decidido_em'])) : '—' ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php else: ?>
        <p style="color:var(--gray-500)">Ainda não tens pedidos de matrícula. <a href="<?= BASE_URL ?>aluno/matricula.php">Fazer pedido</a></p>
    <?php endif; ?>
</div>

<!-- Notas -->
<div class="card">
    <p class="card-title">Notas / Avaliações</p>
    <?php if ($notasRows): ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Disciplina</th><th>Ano letivo</th><th>Época</th><th>Nota final</th><th>Resultado</th></tr></thead>
        <tbody>
        <?php foreach ($notasRows as $n): ?>
        <?php $nota = $n['nota_final']; ?>
        <tr>
            <td><?= htmlspecialchars($n['Nome_disc']) ?></td>
            <td><?= htmlspecialchars($n['ano_letivo']) ?></td>
            <td><span class="badge badge-<?= $n['epoca'] ?>"><?= htmlspecialchars($n['epoca']) ?></span></td>
            <td><strong><?= $nota !== null ? number_format($nota, 1) : '—' ?></strong></td>
            <td>
                <?php if ($nota === null): ?>
                    <span style="color:var(--gray-500)">Por lançar</span>
                <?php elseif ($nota >= 10): ?>
                    <span style="color:var(--success)">✔ Aprovado</span>
                <?php else: ?>
                    <span style="color:var(--danger)">✘ Reprovado</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php else: ?>
        <p style="color:var(--gray-500)">Ainda não tens notas registadas.</p>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
