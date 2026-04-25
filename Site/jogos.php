<?php
session_start();

if (isset($_SESSION['id']) && isset($_SESSION['fname'])) {

    include "../db_conn.php";
    include 'php/User.php';
    $user = getUserById($_SESSION['id'], $conn);


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cheffeed - Culinary Games</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/jogos.css">
</head>

<body>
    <main>
        <section class="hero">
            <h1>Bem-Vindo ao <span>Cheffeed</span> Games</h1>
            <p>Jogue nossos emocionantes jogos culinários!</p>
            <a href="home.php">Voltar</a>
        </section>

        <div class="game-container">
            <div class="game-card">
                <div class="card-inner">
                    <div class="card-front">
                        <img src="imgf/jogogarçomcorredor.png" alt="Jogo Garçom Corredor">
                    </div>
                    <div class="card-back">
                        <a href="garcom-corredor.php" class="game-link">Clique aqui para jogar</a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <p>© 2025 Cheffeed. Todos os direitos reservados.</p>
    </footer>
</body>

</html>
<?php
}
?>