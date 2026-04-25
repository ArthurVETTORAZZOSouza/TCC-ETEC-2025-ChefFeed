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

// Busca o post pelo ID
if (!isset($_GET['id'])) {
    echo "ID do post não informado.";
    exit;
}

$id = intval($_GET['id']);
$stmt = $pdo->prepare("SELECT posts.*, users.username FROM posts JOIN users ON posts.user_id = users.id WHERE posts.id = :id");
$stmt->bindParam(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$post = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$post) {
    echo "Post não encontrado.";
    exit;
}

// Atualiza o post se enviado via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $caption = trim($_POST['caption'] ?? '');

    if ($title === '') {
        $erro = "O título não pode ficar vazio.";
    } else {
        $stmt = $pdo->prepare("UPDATE posts SET title = :title, caption = :caption WHERE id = :id");
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':caption', $caption);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $sucesso = "Post atualizado com sucesso!";
        // Atualiza os dados do post para exibir no formulário
        $post['title'] = $title;
        $post['caption'] = $caption;
    }
}
?>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Editar Post - ChefFeed</title>
    <link rel="stylesheet" href="css/painelAdm.css">
    <link rel="shortcut icon" href="img/chapeu-de-chef.png">
</head>
<body>

            <!-- Conteúdo Principal -->
            <main class="admin-main">
                <div class="form-container">
                    <h2>Editar Post #<?= htmlspecialchars($id) ?></h2>
                    
                    <?php if (!empty($erro)): ?>
                        <div class="message error"><?= htmlspecialchars($erro) ?></div>
                    <?php elseif (!empty($sucesso)): ?>
                        <div class="message success"><?= htmlspecialchars($sucesso) ?></div>
                    <?php endif; ?>
                    
                    <form method="post">
                        <div class="form-group">
                            <label for="title">Título:</label>
                            <input type="text" id="title" name="title" value="<?= htmlspecialchars($post['title'] ?? '') ?>" required maxlength="255">
                        </div>
                        
                        <div class="form-group">
                            <label for="caption">Legenda:</label>
                            <textarea id="caption" name="caption" rows="5"><?= htmlspecialchars($post['caption'] ?? '') ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="author">Autor:</label>
                            <input type="text" id="author" value="<?= htmlspecialchars($post['username'] ?? '') ?>" disabled>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                            <a href="painelAdm.php" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </main>
        </div>
    </div>


</body>
</html>