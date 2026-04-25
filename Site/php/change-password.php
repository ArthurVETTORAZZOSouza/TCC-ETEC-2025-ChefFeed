<?php
session_start();

// ...restante do código...

// Verifica se o usuário está logado
if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit;
}

// Inclui a conexão com o banco (corrigido com caminho absoluto)
include __DIR__ . '/../../db_conn.php';

// Verifica se a requisição é POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_SESSION['id'];
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // Verifica se as novas senhas coincidem
    if ($new !== $confirm) {
        header("Location: ../edit.php?tab=change-password&error=" . urlencode("As novas senhas não coincidem."));
        exit;
    }

    // Busca a senha atual do banco
    try {
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = :id");
        $stmt->bindParam(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verifica se usuário existe e a senha atual está correta
        if (!$user || !password_verify($current, $user['password'])) {
            header("Location: ../edit.php?tab=change-password&error=" . urlencode("Senha atual incorreta."));
            exit;
        }

        // Atualiza com a nova senha criptografada
        $hashedPassword = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = :password WHERE id = :id");
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->bindParam(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        header("Location: ../edit.php?tab=change-password&success=" . urlencode("Senha alterada com sucesso!"));
        exit;

    } catch (PDOException $e) {
        header("Location: ../edit.php?tab=change-password&error=" . urlencode("Erro no banco de dados: " . $e->getMessage()));
        exit;
    }
} else {
    // Redireciona caso o acesso não seja POST
    header("Location: ../edit.php?tab=change-password&error=" . urlencode("Requisição inválida."));
    exit;
}
?>
