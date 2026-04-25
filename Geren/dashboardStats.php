<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Não autorizado']);
    exit;
}
require_once 'db_connAdm.php'; // Caminho relativo para o arquivo de conexão
header('Content-Type: application/json');

// Use a variável $conn já criada em db_conn.php
echo json_encode([
    'totalUsuarios' => $conn->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'totalDenuncias' => $conn->query("SELECT COUNT(*) FROM reports")->fetchColumn(),
    'totalPosts' => $conn->query("SELECT COUNT(*) FROM posts")->fetchColumn()
]);