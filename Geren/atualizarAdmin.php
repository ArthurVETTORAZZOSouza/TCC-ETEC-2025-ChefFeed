<?php
session_name("admin_session");
session_start();


// Verifica se o admin está logado
if (!isset($_SESSION['admin_id'])) {
    header("Location: loginAdm.php");
    exit;
}

require_once '../db_conn.php';

$adminId = $_POST['id'];
$name = $_POST['name'];
$email = $_POST['email'];
$currentPassword = $_POST['current_password'] ?? '';
$newPassword = $_POST['new_password'] ?? '';

try {
    $pdo = new PDO("mysql:host=localhost;dbname=cheffeed;charset=utf8", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Verificar se o email já está em uso por outro admin
    $stmt = $pdo->prepare("SELECT id FROM adm WHERE email = ? AND id != ?");
    $stmt->execute([$email, $adminId]);
    if ($stmt->fetch()) {
        $_SESSION['error_message'] = 'Este email já está em uso por outro administrador.';
        header("Location: painelAdm.php");
        exit;
    }

    // Atualizar informações básicas
    if ($newPassword) {
        // Verificar senha atual se estiver alterando a senha
        $stmt = $pdo->prepare("SELECT password FROM adm WHERE id = ?");
        $stmt->execute([$adminId]);
        $admin = $stmt->fetch();
        
        if (!password_verify($currentPassword, $admin['password'])) {
            $_SESSION['error_message'] = 'Senha atual incorreta.';
            header("Location: painelAdm.php");
            exit;
        }
        
        // Atualizar com nova senha
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE adm SET name = ?, email = ?, password = ? WHERE id = ?");
        $stmt->execute([$name, $email, $hashedPassword, $adminId]);
    } else {
        // Atualizar sem alterar senha
        $stmt = $pdo->prepare("UPDATE adm SET name = ?, email = ? WHERE id = ?");
        $stmt->execute([$name, $email, $adminId]);
    }

    // Atualizar dados na sessão
    $_SESSION['admin_name'] = $name;
    $_SESSION['admin_email'] = $email;
    
    $_SESSION['success_message'] = 'Perfil atualizado com sucesso!';
    header("Location: painelAdm.php");
    exit;

} catch (PDOException $e) {
    die("Erro na conexão: " . $e->getMessage());
}
