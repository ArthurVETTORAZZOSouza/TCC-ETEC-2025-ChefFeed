<?php
session_name("admin_session");
session_start();


// Verifica se o admin está logado
if (!isset($_SESSION['admin_id'])) {
    header("Location: loginAdm.php");
    exit;
}
// Conexão com o banco
$pdo = new PDO("mysql:host=localhost;dbname=cheffeed;charset=utf8", 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Busca a denúncia pelo ID
if (!isset($_GET['id'])) {
    echo "ID da denúncia não informado.";
    exit;
}

$id = intval($_GET['id']);
$stmt = $pdo->prepare("SELECT reports.*, users.username FROM reports LEFT JOIN users ON reports.user_id = users.id WHERE reports.id = :id");
$stmt->bindParam(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$denuncia = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$denuncia) {
    echo "Denúncia não encontrada.";
    exit;
}

// Atualiza a denúncia se enviado via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = trim($_POST['reason'] ?? '');

    if ($reason === '') {
        $erro = "O motivo não pode ficar vazio.";
    } else {
        $stmt = $pdo->prepare("UPDATE reports SET reason = :reason WHERE id = :id");
        $stmt->bindParam(':reason', $reason);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $sucesso = "Denúncia atualizada com sucesso!";
        $denuncia['reason'] = $reason;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Editar Denúncia - ChefFeed</title>
    <link rel="stylesheet" href="css/painelAdm.css">
    <link rel="shortcut icon" href="img/chapeu-de-chef.png">
    
</head>
<body>
    <div class="admin-container">
        <main class="admin-main">
            <div class="form-container">
                <h2>Editar Denúncia #<?= htmlspecialchars($id) ?></h2>
                
                <?php if (!empty($erro)): ?>
                    <div class="message error"><?= htmlspecialchars($erro) ?></div>
                <?php elseif (!empty($sucesso)): ?>
                    <div class="message success"><?= htmlspecialchars($sucesso) ?></div>
                <?php endif; ?>
                
                <form method="post">
                    <div class="form-group">
                        <label>Usuário:</label>
                        <input type="text" value="<?= htmlspecialchars($denuncia['username'] ?? 'N/A') ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label>Motivo:</label>
                        <textarea name="reason" rows="4" required><?= htmlspecialchars($denuncia['reason'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Status:</label>
                        <select name="status" required>
                            <option value="Pendente" <?= ($denuncia['status'] ?? '') == 'Pendente' ? 'selected' : '' ?>>Pendente</option>
                            <option value="Em Análise" <?= ($denuncia['status'] ?? '') == 'Em Análise' ? 'selected' : '' ?>>Em Análise</option>
                            <option value="Resolvida" <?= ($denuncia['status'] ?? '') == 'Resolvida' ? 'selected' : '' ?>>Resolvida</option>
                        </select>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Salvar</button>
                        <a href="painelAdm.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>