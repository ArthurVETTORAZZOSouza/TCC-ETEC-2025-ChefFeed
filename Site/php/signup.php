<?php
session_start();
include "../../db_conn.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fname = $_POST['fname'];
    $nasc = $_POST['nasc'];
    $email = $_POST['email'];
    $uname = $_POST['uname'];
    $pass = password_hash($_POST['pass'], PASSWORD_DEFAULT);
    $gender = $_POST['gender'];

    // Validação básica
    if (empty($fname) || empty($uname) || empty($email) || empty($_POST['pass'])) {
        header("Location: ../cadastro.php?error=Todos os campos obrigatórios devem ser preenchidos");
        exit();
    }

    try {
        // Verifica se usuário já existe
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = :uname OR email = :email");
        $stmt->execute([':uname' => $uname, ':email' => $email]);

        if ($stmt->rowCount() > 0) {
            header("Location: ../cadastro.php?error=Usuário ou email já existem");
            exit();
        }

        // Insere no banco de dados
        $stmt = $conn->prepare("INSERT INTO users (fname, nasc, email, username, password, gender) 
                              VALUES (:fname, :nasc, :email, :uname, :pass, :gender)");

        $stmt->execute([
            ':fname' => $fname,
            ':nasc' => $nasc,
            ':email' => $email,
            ':uname' => $uname,
            ':pass' => $pass,
            ':gender' => $gender
        ]);

        // Obtém o ID do usuário recém-criado
        $user_id = $conn->lastInsertId();

        // Redireciona para a página de seleção de foto
        header("Location: ../selecionar_foto.php?user_id=" . $user_id);
        exit();
    } catch (PDOException $e) {
        error_log("Erro no cadastro: " . $e->getMessage());
        header("Location: ../cadastro.php?error=Erro ao criar conta");
        exit();
    }
}

header("Location: ../cadastro.php");
exit();
?>