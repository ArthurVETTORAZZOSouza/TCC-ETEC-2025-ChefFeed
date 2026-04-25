<?php
session_start();
include "../../db_conn.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uname = $_POST['uname'];
    $pass = $_POST['pass'];

    if (empty($uname) || empty($pass)) {
        header("Location: ../login.php?error=Usuário e senha são obrigatórios&uname=".urlencode($uname));
        exit();
    }

    try {
        // Verifica usuário
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = :uname");
        $stmt->execute([':uname' => $uname]);
        $user = $stmt->fetch();

        if ($user && password_verify($pass, $user['password'])) {
            $_SESSION['id'] = $user['id'];
            $_SESSION['fname'] = $user['fname'];
            header("Location: ../home.php");
            exit();
        }

        header("Location: ../login.php?error=Usuário ou senha incorretos&uname=".urlencode($uname));
        exit();
    } catch (PDOException $e) {
        error_log("Login error: " . $e->getMessage());
        header("Location: ../login.php?error=Erro no servidor");
        exit();
    }
}

header("Location: ../login.php");
exit();
?>