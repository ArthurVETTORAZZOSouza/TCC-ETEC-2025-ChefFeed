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

// Busca o usuário pelo ID
if (!isset($_GET['id'])) {
    echo "ID do usuário não informado.";
    exit;
}

$id = intval($_GET['id']);
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt->bindParam(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    echo "Usuário não encontrado.";
    exit;
}

// Atualiza o usuário se enviado via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fname = trim($_POST['fname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $nasc = trim($_POST['nasc'] ?? '');
    $bio = trim($_POST['bio'] ?? '');

    if ($fname === '' || $username === '' || $email === '' || $nasc === '') {
        $erro = "Nenhum campo pode ficar vazio.";
    } else {
        $stmt = $pdo->prepare("UPDATE users SET fname = :fname, username = :username, email = :email, nasc = :nasc, bio = :bio WHERE id = :id");
        $stmt->bindParam(':fname', $fname);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':nasc', $nasc);
        $stmt->bindParam(':bio', $bio);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $sucesso = "Usuário atualizado com sucesso!";
        $usuario['fname'] = $fname;
        $usuario['username'] = $username;
        $usuario['email'] = $email;
        $usuario['nasc'] = $nasc;

        $usuario['bio'] = $bio;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Editar Usuário - ChefFeed</title>
    <link rel="stylesheet" href="css/painelAdm.css">
    <link rel="shortcut icon" href="img/chapeu-de-chef.png">
</head>
<body>
    <div class="admin-container">
        <main class="admin-main">
            <div class="form-container">
                <h2>Editar Usuário #<?= htmlspecialchars($id) ?></h2>
                
                <?php if (!empty($erro)): ?>
                    <div class="message error"><?= htmlspecialchars($erro) ?></div>
                <?php elseif (!empty($sucesso)): ?>
                    <div class="message success"><?= htmlspecialchars($sucesso) ?></div>
                <?php endif; ?>
                
                <form method="post">
                    <div class="form-group">
                        <label for="fname">Nome Completo:</label>
                        <input type="text" id="fname" name="fname" value="<?= htmlspecialchars($usuario['fname'] ?? '') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="username">Nome de Usuário:</label>
                        <input type="text" id="username" name="username" value="<?= htmlspecialchars($usuario['username'] ?? '') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">E-mail:</label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($usuario['email'] ?? '') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="nasc">Data de Nascimento:</label>
                        <input type="date" id="nasc" name="nasc" value="<?= htmlspecialchars($usuario['nasc'] ?? '') ?>" required>
                    </div>
    
                    
                    <div class="form-group">
                        <label for="bio">Biografia:</label>
                        <textarea id="bio" name="bio" rows="4"><?= htmlspecialchars($usuario['bio'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                        <a href="painelAdm.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>