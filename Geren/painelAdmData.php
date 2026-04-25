<?php
session_name("admin_session");
session_start();


// Verifica se o admin está logado
if (!isset($_SESSION['admin_id'])) {
    header("Location: loginAdm.php");
    exit;
}
try {
    $pdo = new PDO("mysql:host=localhost;dbname=cheffeed;charset=utf8", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $totalUsuarios = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $totalPosts = $pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
    $totalDenuncias = $pdo->query("SELECT COUNT(*) FROM reports")->fetchColumn();

    $ultimosUsuarios = $pdo->query("SELECT id, username, email, nasc FROM users ORDER BY id DESC LIMIT 3")
                           ->fetchAll(PDO::FETCH_ASSOC);

    $denunciasRecentes = $pdo->query("SELECT reports.id, reason, users.username, reports.created_at
                                       FROM reports
                                       LEFT JOIN users ON reports.user_id = users.id
                                       ORDER BY reports.id DESC LIMIT 3")
                             ->fetchAll(PDO::FETCH_ASSOC);

    $ultimosPosts = $pdo->query("SELECT posts.id, posts.title, users.username, posts.created_at
                                  FROM posts
                                  JOIN users ON posts.user_id = users.id
                                  ORDER BY posts.id DESC LIMIT 3")
                         ->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'totalUsuarios' => $totalUsuarios,
        'totalPosts' => $totalPosts,
        'totalDenuncias' => $totalDenuncias,
        'ultimosUsuarios' => $ultimosUsuarios,
        'denunciasRecentes' => $denunciasRecentes,
        'ultimosPosts' => $ultimosPosts
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>