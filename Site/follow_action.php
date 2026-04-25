<?php
session_start();
include $_SERVER['DOCUMENT_ROOT'] . '/Proj_TCC/db_conn.php';

if (!isset($_SESSION['id']) || !isset($_POST['user_id']) || !isset($_POST['action'])) {
    echo json_encode(['success' => false, 'message' => 'Requisição inválida']);
    exit;
}

$followerId = $_SESSION['id'];
$followingId = $_POST['user_id'];
$action = $_POST['action'];

try {
    if ($action === 'follow') {
        // Verificar se já está seguindo
        $stmt = $conn->prepare("SELECT id FROM followers WHERE follower_id = :follower_id AND following_id = :following_id");
        $stmt->execute([':follower_id' => $followerId, ':following_id' => $followingId]);
        
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Você já segue este usuário']);
            exit;
        }
        
        // Seguir o usuário
        $stmt = $conn->prepare("INSERT INTO followers (follower_id, following_id) VALUES (:follower_id, :following_id)");
        $stmt->execute([':follower_id' => $followerId, ':following_id' => $followingId]);
        
        echo json_encode(['success' => true, 'message' => 'Usuário seguido com sucesso']);
    } else {
        // Parar de seguir
        $stmt = $conn->prepare("DELETE FROM followers WHERE follower_id = :follower_id AND following_id = :following_id");
        $stmt->execute([':follower_id' => $followerId, ':following_id' => $followingId]);
        
        echo json_encode(['success' => true, 'message' => 'Você parou de seguir este usuário']);
    }
} catch (PDOException $e) {
    error_log("Erro ao processar follow/unfollow: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erro no servidor']);
}
?>