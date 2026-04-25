<?php
session_name("admin_session");
session_start();


// Verifica se o admin está logado
if (!isset($_SESSION['admin_id'])) {
    header("Location: loginAdm.php");
    exit;
}

require_once 'db.php';

$adminId = $_POST['id'];

try {
    $pdo = new PDO("mysql:host=localhost;dbname=cheffeed;charset=utf8", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Verificar se é o último admin (não permitir excluir se for o único)
    $stmt = $pdo->query("SELECT COUNT(*) FROM admins");
    $adminCount = $stmt->fetchColumn();
    
    if ($adminCount <= 1) {
        $_SESSION['error_message'] = 'Não é possível excluir a única conta de administrador.';
        header("Location: painelAdm.php");
        exit;
    }

    // Excluir o admin
    $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
    $stmt->execute([$adminId]);

    // Encerrar sessão
    session_unset();
    session_destroy();
    
    header("Location: loginAdm.php?account_deleted=1");
    exit;

} catch (PDOException $e) {
    die("Erro na conexão: " . $e->getMessage());
}
