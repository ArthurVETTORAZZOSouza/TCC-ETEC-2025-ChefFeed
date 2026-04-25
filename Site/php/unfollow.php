<?php

header('Content-Type: application/json');

session_start();
include '../../db_conn.php';

if (!isset($_SESSION['id'])) {
    echo json_encode(['error' => 'Não autenticado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Método não permitido']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$userId = $_SESSION['id'];
$profileId = filter_var($data['user_id'], FILTER_VALIDATE_INT);

if (!$profileId) {
    echo json_encode(['error' => 'ID de usuário inválido']);
    exit;
}

try {
    $conn->beginTransaction();

    $stmt = $conn->prepare("SELECT id FROM followers WHERE follower_id = ? AND following_id = ? FOR UPDATE");
    $stmt->execute([$userId, $profileId]);
    $follow = $stmt->fetch();

    if (!$follow) {
        echo json_encode(['error' => 'Não estava seguindo']);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM followers WHERE id = ?");
    $stmt->execute([$follow['id']]);

    // Obter nova contagem
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM followers WHERE following_id = ?");
    $stmt->execute([$profileId]);
    $count = $stmt->fetch()['count'];

    $conn->commit();

    echo json_encode(['success' => true, 'new_count' => $count]);
} catch (PDOException $e) {
    $conn->rollBack();
    error_log("Erro ao parar de seguir: " . $e->getMessage());
    echo json_encode(['error' => 'Erro no servidor']);
}
