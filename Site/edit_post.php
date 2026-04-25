<?php
session_start();
require_once "../db_conn.php"; // Corrigido o caminho

if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit;
}

$post_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($post_id <= 0) {
    header("Location: ../home.php");
    exit;
}

// Verificar se o post pertence ao usuário
$stmt = $conn->prepare("SELECT * FROM posts WHERE id = ?");
$stmt->execute([$post_id]);
$post = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$post || ($post['user_id'] != $_SESSION['id'] && !(isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1))) {
    header("Location: home.php");
    exit;
}

// Processar o formulário de edição se enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $caption = trim($_POST['caption']);

    // Atualizar o post no banco de dados
    $stmt = $conn->prepare("UPDATE posts SET title = ?, caption = ? WHERE id = ?");
    $stmt->execute([$title, $caption, $post_id]);

    // Redirecionar de volta para a página de perfil com o ID do usuário
    header("Location: perfil.php?id=" . $_SESSION['id']);
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Editar Postagem</title>
    <link rel="shortcut icon" href="imgf/chapeu-de-chef.png">
    <link rel="stylesheet" href="css/edit_post.css"> <!-- Corrigido o caminho -->
</head>

<body>
    <div class="edit-post-container">
        <h2>Editar Postagem</h2>
        <form method="POST">
            <div class="post-preview">
                <img src="../upload/posts/<?= htmlspecialchars($post['image_path']) ?>" alt="Post">
            </div>
            <div class="form-group">
                <label for="title">Título:</label>
                <input type="text" name="title" id="title" value="<?= htmlspecialchars($post['title']) ?>">
            </div>
            <div class="form-group">
                <label for="caption">Legenda:</label>
                <textarea id="caption" name="caption" rows="4"><?= htmlspecialchars($post['caption']) ?></textarea>
            </div>


            <button type="submit">Salvar Alterações</button>
            <a href="perfil.php" class="cancel-btn">Cancelar</a>
        </form>
    </div>
</body>

</html>