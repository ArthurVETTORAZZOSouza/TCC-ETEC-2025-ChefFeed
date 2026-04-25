<?php
session_start();
require_once "../db_conn.php"; // Corrigido o caminho

header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['success' => false, 'error' => 'Não autenticado']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$post_id = isset($data['post_id']) ? (int)$data['post_id'] : 0;

if ($post_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'ID de post inválido']);
    exit;
}

try {
    // Verificar se o usuário é o dono do post ou admin
    $stmt = $conn->prepare("SELECT user_id FROM posts WHERE id = ?");
    $stmt->execute([$post_id]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$post) {
        echo json_encode(['success' => false, 'error' => 'Post não encontrado']);
        exit;
    }

    $is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
    $is_owner = ($_SESSION['id'] == $post['user_id']);

    if (!$is_owner && !$is_admin) {
        echo json_encode(['success' => false, 'error' => 'Não autorizado']);
        exit;
    }

    // Iniciar transação
    $conn->beginTransaction();

    // Deletar likes
    $conn->prepare("DELETE FROM likes WHERE post_id = ?")->execute([$post_id]);
    
    // Deletar comentários
    $conn->prepare("DELETE FROM comments WHERE post_id = ?")->execute([$post_id]);
    
    // Deletar saves
    $conn->prepare("DELETE FROM saves WHERE post_id = ?")->execute([$post_id]);
    
    // Obter o caminho da imagem para deletar do servidor
    $stmt = $conn->prepare("SELECT image_path FROM posts WHERE id = ?");
    $stmt->execute([$post_id]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);
    $image_path = "../upload/posts/" . $post['image_path'];
    
    // Deletar o post
    $conn->prepare("DELETE FROM posts WHERE id = ?")->execute([$post_id]);
    
    // Commit da transação
    $conn->commit();
    
    // Deletar a imagem do servidor
    if (file_exists($image_path)) {
        unlink($image_path);
    }

    echo json_encode(['success' => true, 'redirect_url' => 'perfil.php?id=' . $_SESSION['id']]);
} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode(['success' => false, 'error' => 'Erro no banco de dados: ' . $e->getMessage()]);
}