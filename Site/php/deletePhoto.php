<?php
session_start();
require_once '../../db_conn.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['id'])) {
    $photoId = $_POST['photo_id'];
    
    try {
        // Verificar se a foto pertence a um post do usuário
        $stmt = $conn->prepare("
            SELECT p.user_id 
            FROM post_photos pp
            JOIN posts p ON pp.post_id = p.id
            WHERE pp.id = :photo_id AND p.user_id = :user_id
        ");
        $stmt->execute([
            ':photo_id' => $photoId,
            ':user_id' => $_SESSION['id']
        ]);
        $photo = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$photo) {
            echo json_encode(['success' => false, 'message' => 'Foto não encontrada ou sem permissão']);
            exit;
        }
        
        // Obter o caminho da foto
        $stmt = $conn->prepare("SELECT photo_url FROM post_photos WHERE id = :photo_id");
        $stmt->execute([':photo_id' => $photoId]);
        $photoData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Excluir do banco de dados
        $conn->prepare("DELETE FROM post_photos WHERE id = :photo_id")->execute([':photo_id' => $photoId]);
        
        // Excluir o arquivo físico
        if (file_exists('../' . $photoData['photo_url'])) {
            unlink('../' . $photoData['photo_url']);
        }
        
        echo json_encode(['success' => true, 'message' => 'Foto removida com sucesso']);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Erro ao remover foto: ' . $e->getMessage()]);
    }
}
?>