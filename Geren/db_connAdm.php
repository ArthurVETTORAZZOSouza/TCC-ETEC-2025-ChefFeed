<?php
// Conexão com o banco
$host = "localhost";
$database = "u849895350_cheffeed";
$user = "u849895350_cheffeed";
$password = "Melhortcc123";
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo "Erro na conexão: " . $e->getMessage();
}
?>
