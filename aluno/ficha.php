<?php
// aluno/ficha.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/config.php';
requireGrupo(GRUPO_ALUNO);

$pdo    = getPDO();
$login  = $_SESSION['login'];
$erros  = [];
$ok     = '';
$pageTitle = 'Minha Ficha de Aluno';

// Buscar ficha existente
$stmt = $pdo->prepare('SELECT * FROM ficha_aluno WHERE login_aluno = ? ORDER BY ID DESC LIMIT 1');
$stmt->execute([$login]);
$ficha = $stmt->fetch();

// Pode editar se não existe ou está em rascunho/rejeitada
$podeEditar = !$ficha || in_array($ficha['estado'], ['rascunho', 'rejeitada'], true);

// Cursos
$cursos = $pdo->query('SELECT ID, Nome FROM cursos WHERE Ativo = 1 ORDER BY Nome')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $podeEditar) {
    $acao           = $_POST['acao'] ?? 'guardar';
    $nome_completo  = trim($_POST['nome_completo'] ?? '');
    $data_nasc      = $_POST['data_nascimento'] ?? '';
    $nacionalidade  = trim($_POST['nacionalidade'] ?? '');
    $telefone       = trim($_POST['telefone'] ?? '');
    $morada         = trim($_POST['morada'] ?? '');
    $cp             = trim($_POST['codigo_postal'] ?? '');
    $localidade     = trim($_POST['localidade'] ?? '');
    $curso_id       = (int)($_POST['curso_id'] ?? 0);

    // Validações
    if ($nome_completo === '') $erros[] = 'O nome completo é obrigatório.';
    if ($data_nasc === '')     $erros[] = 'A data de nascimento é obrigatória.';
    if ($curso_id === 0)       $erros[] = 'Seleciona um curso.';
    if ($telefone !== '' && !preg_match('/^[\d\s\+\-]{6,20}$/', $telefone))
        $erros[] = 'Telefone inválido.';

    // Upload foto
    $foto_path = $ficha['foto_path'] ?? null;
    if (!empty($_FILES['foto']['name'])) {
        $file     = $_FILES['foto'];
        $allowed  = ['image/jpeg', 'image/png'];
        $maxSize  = 2 * 1024 * 1024;
        if (!in_array($file['type'], $allowed))   $erros[] = 'A foto deve ser JPG ou PNG.';
        elseif ($file['size'] > $maxSize)         $erros[] = 'A foto não pode exceder 2MB.';
        elseif ($file['error'] !== UPLOAD_ERR_OK) $erros[] = 'Erro no upload da fotografia.';
        else {
            $ext      = $file['type'] === 'image/png' ? 'png' : 'jpg';
            $filename = 'foto_' . $login . '_' . time() . '.' . $ext;
            $dest     = __DIR__ . '/../uploads/fotos/' . $filename;
            if (move_uploaded_file($file['tmp_name'], $dest)) {
                // Remover foto anterior
                if ($foto_path && file_exists(__DIR__ . '/../uploads/fotos/' . basename($foto_path))) {
                    @unlink(__DIR__ . '/../uploads/fotos/' . basename($foto_path));
                }
                $foto_path = 'uploads/fotos/' . $filename;
            } else {
                $erros[] = 'Erro ao guardar a fotografia.';
            }
        }
    }

    if (empty($erros)) {
        $estado = ($acao === 'submeter') ? 'submetida' : 'rascunho';

        if ($ficha) {
            $upd = $pdo->prepare('UPDATE ficha_aluno SET nome_completo=?, data_nascimento=?, nacionalidade=?, telefone=?, morada=?, codigo_postal=?, localidade=?, curso_id=?, foto_path=?, estado=?, observacoes=NULL, validado_por=NULL, validado_em=NULL WHERE ID=?');
            $upd->execute([$nome_completo, $data_nasc ?: null, $nacionalidade, $telefone, $morada, $cp, $localidade, $curso_id, $foto_path, $estado, $ficha['ID']]);
        } else {
            $ins = $pdo->prepare('INSERT INTO ficha_aluno (login_aluno, nome_completo, data_nascimento, nacionalidade, telefone, morada, codigo_postal, localidade, curso_id, foto_path, estado) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
            $ins->execute([$login, $nome_completo, $data_nasc ?: null, $nacionalidade, $telefone, $morada, $cp, $localidade, $curso_id, $foto_path, $estado]);
        }

        // Refrescar ficha
        $stmt->execute([$login]);
        $ficha = $stmt->fetch();
        $podeEditar = in_array($ficha['estado'], ['rascunho', 'rejeitada'], true);
        $ok = $acao === 'submeter' ? 'Ficha submetida com sucesso! Aguarda validação do Gestor Pedagógico.' : 'Ficha guardada como rascunho.';
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <h1>Ficha de Aluno</h1>
    <p>Preenche os teus dados pessoais e submete para validação.</p>
</div>

<?php if ($ficha): ?>
    <div class="alert alert-info" style="display:flex;align-items:center;gap:.75rem;">
        Estado atual:
        <span class="badge badge-<?= $ficha['estado'] ?>"><?= ucfirst($ficha['estado']) ?></span>
        <?php if ($ficha['estado'] === 'rejeitada' && $ficha['observacoes']): ?>
            &nbsp;— Motivo: <em><?= htmlspecialchars($ficha['observacoes']) ?></em>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($ok): ?>
    <div class="alert alert-success" data-auto-dismiss><?= htmlspecialchars($ok) ?></div>
<?php endif; ?>

<?php foreach ($erros as $e): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<div class="card">
    <form method="POST" action="<?= BASE_URL ?>aluno/ficha.php" enctype="multipart/form-data">
        <div class="form-grid">

            <div class="form-group span2">
                <label for="nome_completo">Nome completo *</label>
                <input type="text" id="nome_completo" name="nome_completo" required maxlength="150"
                    value="<?= htmlspecialchars($ficha['nome_completo'] ?? '') ?>"
                    <?= !$podeEditar ? 'disabled' : '' ?>>
            </div>

            <div class="form-group">
                <label for="data_nascimento">Data de nascimento *</label>
                <input type="date" id="data_nascimento" name="data_nascimento" required
                    value="<?= htmlspecialchars($ficha['data_nascimento'] ?? '') ?>"
                    <?= !$podeEditar ? 'disabled' : '' ?>>
            </div>

            <div class="form-group">
                <label for="nacionalidade">Nacionalidade</label>
                <input type="text" id="nacionalidade" name="nacionalidade" maxlength="100"
                    value="<?= htmlspecialchars($ficha['nacionalidade'] ?? '') ?>"
                    <?= !$podeEditar ? 'disabled' : '' ?>>
            </div>

            <div class="form-group">
                <label for="telefone">Telefone</label>
                <input type="text" id="telefone" name="telefone" maxlength="20"
                    value="<?= htmlspecialchars($ficha['telefone'] ?? '') ?>"
                    <?= !$podeEditar ? 'disabled' : '' ?>>
            </div>

            <div class="form-group">
                <label for="curso_id">Curso pretendido *</label>
                <select id="curso_id" name="curso_id" required <?= !$podeEditar ? 'disabled' : '' ?>>
                    <option value="">— Seleciona um curso —</option>
                    <?php foreach ($cursos as $c): ?>
                        <option value="<?= $c['ID'] ?>" <?= ($ficha['curso_id'] ?? 0) == $c['ID'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['Nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group span2">
                <label for="morada">Morada</label>
                <input type="text" id="morada" name="morada" maxlength="255"
                    value="<?= htmlspecialchars($ficha['morada'] ?? '') ?>"
                    <?= !$podeEditar ? 'disabled' : '' ?>>
            </div>

            <div class="form-group">
                <label for="codigo_postal">Código postal</label>
                <input type="text" id="codigo_postal" name="codigo_postal" maxlength="20"
                    value="<?= htmlspecialchars($ficha['codigo_postal'] ?? '') ?>"
                    <?= !$podeEditar ? 'disabled' : '' ?>>
            </div>

            <div class="form-group">
                <label for="localidade">Localidade</label>
                <input type="text" id="localidade" name="localidade" maxlength="100"
                    value="<?= htmlspecialchars($ficha['localidade'] ?? '') ?>"
                    <?= !$podeEditar ? 'disabled' : '' ?>>
            </div>

            <div class="form-group">
                <label for="foto">Fotografia (JPG/PNG, máx. 2MB)</label>
                <?php if (!empty($ficha['foto_path'])): ?>
                    <img src="<?= BASE_URL ?><?= htmlspecialchars($ficha['foto_path']) ?>" class="photo-preview" alt="Foto atual">
                <?php else: ?>
                    <div class="no-photo">Sem foto</div>
                <?php endif; ?>
                <?php if ($podeEditar): ?>
                    <input type="file" id="foto" name="foto" accept="image/jpeg,image/png" style="margin-top:.5rem;">
                    <span class="form-hint">Formatos aceites: JPG, PNG. Tamanho máximo: 2MB.</span>
                <?php endif; ?>
            </div>

        </div>

        <?php if ($podeEditar): ?>
        <div class="form-actions">
            <button type="submit" name="acao" value="guardar" class="btn btn-secondary">💾 Guardar rascunho</button>
            <button type="submit" name="acao" value="submeter" class="btn btn-primary"
                data-confirm="Tens a certeza que queres submeter a ficha para validação?">
                📤 Submeter para validação
            </button>
        </div>
        <?php else: ?>
        <p style="margin-top:1rem;color:var(--gray-500);font-size:.875rem;">
            A ficha está em estado <strong><?= $ficha['estado'] ?></strong> e não pode ser editada.
            <?php if ($ficha['estado'] === 'aprovada'): ?>
                Podes agora efetuar um <a href="<?= BASE_URL ?>aluno/matricula.php">pedido de matrícula</a>.
            <?php endif; ?>
        </p>
        <?php endif; ?>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
