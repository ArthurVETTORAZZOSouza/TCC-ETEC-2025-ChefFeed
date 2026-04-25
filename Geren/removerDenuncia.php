<?php
session_name("admin_session");
session_start();


// Verifica se o admin está logado
if (!isset($_SESSION['admin_id'])) {
    header("Location: loginAdm.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['id'])) {
    $id = (int) $_POST['id'];

    try {
        $pdo = new PDO("mysql:host=localhost;dbname=cheffeed;charset=utf8", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->prepare("DELETE FROM reports WHERE id = :id");
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        header("Location: painelAdm.php");
        exit;

    } catch (PDOException $e) {
        echo "Erro ao remover denúncia: " . $e->getMessage();
    }
}
?>
