<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Link GoogleFonts para Icones -->
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=arrow_forward" />
    <title>Cheffeed</title>
    <!-- Link SwiperJS CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">
    <link rel="stylesheet" href="css/sobre.css">
    <link rel="shortcut icon" href="imgf/chapeu-de-chef.png" >
        <!-- Link SwiperJS script -->
        <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
</head>

<body>
    <div class="about-container">
        <header>
            <h1>Sobre o Cheffeed</h1>
        </header>
        <main>
            <p>O <strong>Cheffeed</strong> é uma rede social dedicada a apaixonados pela culinária e gastronomia. Nosso
                objetivo é conectar chefs profissionais, amadores, entusiastas da cozinha e amantes da boa comida em um
                só lugar.</p>
            <p>De forma interativa e inovadora, proporcionamos um espaço para que os usuários compartilhem receitas,
                avaliem pratos, sigam outros cozinheiros e descubram novas tendências gastronômicas.</p>
            <p>Seja você um chef experiente ou alguém que está começando agora, o Cheffeed é o seu lugar para aprender,
                ensinar e se inspirar todos os dias.</p>
        </main>

        <footer>
            <p>&copy;
                <?php echo date("Y"); ?> Cheffeed - Todos os direitos reservados.
            </p>

            <br>
            <a href="index.php">Voltar</a> |
            <a href="login.php">Entrar</a>
        </footer>
    </div>

    <div class="swiper-container">
        <div class="card-wrapper">
            <ul class="card-list swiper-wrapper">
                <li class="card-item swiper-slide">
                    <a href="#" class="card-link">
                        <img src="imgf/Arthur.png" alt="Card Image" class="card-image">
                        <p class="badge fullstack">Full Stack</p>
                        <h2 class="card-title">Arthur Vettorazzo de Souza</h2>
                    </a>
                </li>
                <li class="card-item swiper-slide">
                    <a href="#" class="card-link">
                        <img src="imgf/Geovana.jpeg" alt="Card Image" class="card-image">
                        <p class="badge fullstack">Full Stack</p>
                        <h2 class="card-title">Geovana de Souza Carmo</h2>
                    </a>
                </li>
                <li class="card-item swiper-slide">
                    <a href="#" class="card-link">
                        <img src="imgf/Henrique.png" alt="Card Image" class="card-image">
                        <p class="badge fullstack">Full Stack</p>
                        <h2 class="card-title">Henrique Rodrigues Costas</h2>
                    </a>
                </li>
                <li class="card-item swiper-slide">
                    <a href="#" class="card-link">
                        <img src="imgf/Kleiton.jpeg" alt="Card Image" class="card-image">
                        <p class="badge mobile">Desenvolvedor Mobile</p>
                        <h2 class="card-title">Kleiton de Oliveira Ferreira</h2>
                    </a>
                </li>
                <li class="card-item swiper-slide">
                    <a href="#" class="card-link">
                        <img src="imgf/Lucass.jpeg" alt="Card Image" class="card-image">
                        <p class="badge mobile">Desenvolvedor Mobile</p>
                        <h2 class="card-title">Lucas Alencar de Almeida</h2>
                    </a>
                </li>
                <li class="card-item swiper-slide">
                    <a href="#" class="card-link">
                        <img src="imgf/Kamal.png" alt="Card Image" class="card-image">
                        <p class="badge doc">Documentação</p>
                        <h2 class="card-title">Kamal Balcazar de Souza Moraes</h2>
                    </a>
                </li>
                <li class="card-item swiper-slide">
                    <a href="#" class="card-link">
                        <img src="imgf/Gabriel.jpeg" alt="Card Image" class="card-image">
                        <p class="badge doc">Documentação</p>
                        <h2 class="card-title">Gabriel Polydoro Ferreira</h2>
                    </a>
                </li>
            </ul>

            <div class="swiper-pagination"></div>
            <div class="swiper-button-prev"></div>
            <div class="swiper-button-next"></div>
        </div>
    </div>


    <script src="js/sobre.js"></script>
</body>

</html>