<?php
session_start();
include '../../db_conn.php';

header('Content-Type: application/json');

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

if (!$profileId || $profileId === $userId) {
    echo json_encode(['error' => 'ID de usuário inválido']);
    exit;
}

try {
    // Verificar se o usuário alvo existe
    $stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->execute([$profileId]);
    if (!$stmt->fetch()) {
        echo json_encode(['error' => 'Usuário não encontrado']);
        exit;
    }

    // Verificar se já segue (com LOCK para evitar duplicatas)
    $conn->beginTransaction();

    $stmt = $conn->prepare("SELECT id FROM followers WHERE follower_id = ? AND following_id = ? FOR UPDATE");
    $stmt->execute([$userId, $profileId]);
    $isFollowing = $stmt->fetch();

    if ($isFollowing) {
        $stmt = $conn->prepare("DELETE FROM followers WHERE id = ?");
        $stmt->execute([$isFollowing['id']]);
        $action = 'unfollow';
    } else {
        $stmt = $conn->prepare("INSERT INTO followers (follower_id, following_id) VALUES (?, ?)");
        $stmt->execute([$userId, $profileId]);
        $action = 'follow';
    }

    // Obter a nova contagem
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM followers WHERE following_id = ?");
    $stmt->execute([$profileId]);
    $count = $stmt->fetch()['count'];

    $conn->commit();

    echo json_encode(['action' => $action, 'new_count' => $count]);
} catch (PDOException $e) {
    $conn->rollBack();
    error_log("Erro ao seguir/parar de seguir: " . $e->getMessage());
    echo json_encode(['error' => 'Erro no servidor']);
}
