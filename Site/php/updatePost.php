<?php
require '../../db_conn.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['id'])) {
    die(json_encode(['success' => false, 'message' => '']));
}

$post_id = $_POST['post_id'] ?? null;
$user_id = $_SESSION['id'];

// Verificar se o post existe e pertence ao usuário
$check_stmt = $conn->prepare("SELECT id FROM posts WHERE id = ? AND user_id = ?");
$check_stmt->execute([$post_id, $user_id]);

if ($check_stmt->rowCount() === 0) {
    die(json_encode(['success' => false, 'message' => 'Post não encontrado ou não autorizado']));
}

try {
    // Atualizar os dados principais do post
    $update_stmt = $conn->prepare("
        UPDATE posts SET
            title = ?,
            description = ?,
            prep_time = ?,
            cook_time = ?,
            difficulty = ?,
            updated_at = NOW()
        WHERE id = ?
    ");
    
    $update_stmt->execute([
        $_POST['title'],
        $_POST['description'],
        $_POST['prep_time'],
        $_POST['cook_time'] ?? null,
        $_POST['difficulty'],
        $post_id
    ]);
    
    // Aqui você deve adicionar a lógica para atualizar:
    // - Ingredientes
    // - Passos de preparo
    // - Categorias
    // - Fotos (se aplicável)
    
    echo json_encode([
        'success' => true,
        'message' => 'Receita atualizada com sucesso!'
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao atualizar: ' . $e->getMessage()
    ]);
}
?>