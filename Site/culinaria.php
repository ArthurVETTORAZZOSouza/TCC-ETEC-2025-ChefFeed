<?php
session_start();

if (isset($_SESSION['id']) && isset($_SESSION['fname'])) {
    include "../db_conn.php";
    include 'php/User.php';
    $user = getUserById($_SESSION['id'], $conn);

    // Parâmetros de busca e filtro
    $searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
    $category = isset($_GET['category']) ? $_GET['category'] : 'all';
    $difficulty = isset($_GET['difficulty']) ? $_GET['difficulty'] : 'all';
    $maxTime = isset($_GET['time']) ? intval($_GET['time']) : 0;

    // Construir a consulta SQL
    try {
        $query = "
            SELECT p.*, u.username, u.pp, 
                   COUNT(l.id) as like_count,
                   SUM(CASE WHEN l.user_id = :current_user_id THEN 1 ELSE 0 END) as user_liked
            FROM posts p 
            JOIN users u ON p.user_id = u.id 
            LEFT JOIN likes l ON p.id = l.post_id
            WHERE 1=1
        ";

        $params = [':current_user_id' => $_SESSION['id']];

        // Adicionar condições de filtro
        if (!empty($searchTerm)) {
            $query .= " AND (p.title LIKE :searchTerm OR p.caption LIKE :searchTerm)";
            $params[':searchTerm'] = '%' . $searchTerm . '%';
        }

        if ($category !== 'all') {
            $query .= " AND p.category = :category";
            $params[':category'] = $category;
        }

        if ($difficulty !== 'all') {
            $query .= " AND p.difficulty = :difficulty";
            $params[':difficulty'] = $difficulty;
        }

        if ($maxTime > 0) {
            $query .= " AND p.preparation_time <= :maxTime";
            $params[':maxTime'] = $maxTime;
        }

        $query .= " GROUP BY p.id ORDER BY p.created_at DESC";

        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $posts = [];
        error_log("Erro ao buscar posts: " . $e->getMessage());
    }
?>

    <!DOCTYPE html>
    <html lang="pt-BR">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="css/culinaria.css?v=<?= time() ?>">
        <link rel="shortcut icon" href="imgf/chapeu-de-chef.png">
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Dancing+Script:wght@700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
        <link rel="stylesheet" href="https://unpkg.com/boxicons@latest/css/boxicons.min.css">
        </head>

    <body>
        <div class="emoji-bg" id="emoji-bg"></div>

        <div class="sidebar">
            <div class="logo_content">
                <div class="logo">
                    <div class="logo-icon">
                        <img src="imgf/chapeu-de-chef.png" alt="" class="logo">
                    </div>
                    <div class="logo_name">Chef Feed</div>
                </div>
                <i class='bx bx-menu' id="btn"></i>
            </div>

            <ul class="nav_list">
                <li>
                    <a href="home.php">
                        <i class='bx bx-home'></i>
                        <span class="links_name">Página Principal</span>
                        <span class="tooltip">Página Principal</span>
                    </a>
                </li>

                <li>
                    <a href="culinaria.php">
                        <i class='bx bx-compass'></i>
                        <span class="links_name">Culinária</span>
                        <span class="tooltip">Culinária</span>
                    </a>
                </li>
                <li>
                    <a href="perfil.php">
                        <i class='bx bx-user'></i>
                        <span class="links_name">Perfil</span>
                        <span class="tooltip">Perfil</span>
                    </a>
                </li>
                <li>
                    <a href="jogos.php">
                        <i class='bx bx-game'></i>
                        <span class="links_name">Jogos</span>
                        <span class="tooltip">Jogos</span>
                    </a>
                </li>

                <li id="dark-mode-toggle">
                    <a href="#">
                        <i class='bx bx-moon dark-icon'></i>
                        <i class='bx bx-sun light-icon'></i>
                        <span class="links_name">Modo Escuro</span>
                    </a>
                </li>

            </ul>

            <div class="profile_content">
                <div class="profile">
                    <div class="profile_details">
                        <?php
                        $profilePic = !empty($user['pp']) && file_exists(__DIR__ . "/../upload/" . $user['pp'])
                            ? "../upload/" . htmlspecialchars($user['pp'])
                            : "imgf/default-profile.png";
                        ?>
                        <img src="<?= $profilePic ?>" alt="Foto de perfil">
                        <div class="name_job">
                            <div class="name"><?= htmlspecialchars($user['username']) ?></div>
                            <div class="job">@<?= htmlspecialchars($user['username']) ?></div>
                        </div>
                    </div>
                    <a href="logout.php" class="logout-btn">
                        <i class='bx bx-log-out' id="log_out"></i>
                    </a>
                </div>
            </div>

            <!-- Modal de Configurações -->

        </div>

        <div class="home_content"> <!-- Adicione esta div envolvendo o conteúdo principal -->

            <?php if ($user) { ?>
                <main>
                    <div class="search-container">
                        <form id="searchForm" method="GET" class="search-bar">
                            <input type="text" name="search" id="searchInput" placeholder="Pesquise por receitas..."
                                value="<?= htmlspecialchars($searchTerm) ?>">
                            <button type="submit" id="searchButton">
                                <i class="fas fa-search"></i>
                                <span>Buscar</span>
                            </button>
                            <?php if (!empty($searchTerm)): ?>
                                <button type="button" class="clear-search" id="clearSearch" title="Limpar busca">
                                    <i class="fas fa-times"></i>
                                </button>
                            <?php endif; ?>
                        </form>
                    </div>
        </div>

        <div class="recipes-container" id="recipesContainer">
            <?php if (!empty($posts)): ?>
                <?php foreach ($posts as $post): ?>
                    <div class="recipe-card" data-post-id="<?= $post['id'] ?>">
                        <img src="../upload/posts/<?= htmlspecialchars($post['image_path']) ?>" alt="<?= htmlspecialchars($post['title']) ?>" class="recipe-image">
                        <div class="recipe-content">
                            <h3 class="recipe-title"><?= htmlspecialchars($post['title']) ?></h3>

                            <div class="recipe-author">
                                <img src="<?= !empty($post['pp']) ? '../upload/' . htmlspecialchars($post['pp']) : 'imgf/default-profile.png' ?>" alt="Autor" class="author-avatar">
                                <span class="author-name"><?= htmlspecialchars($post['username']) ?></span>
                            </div>

                            <p class="recipe-description"><?= htmlspecialchars($post['caption']) ?></p>

                            <div class="recipe-actions">
                                <div>
                                    <button class="like-btn <?= $post['user_liked'] ? 'liked' : '' ?>" data-post-id="<?= $post['id'] ?>">
                                        <i class="fas fa-heart"></i>
                                    </button>
                                    <span class="like-count">
                                        <?= $post['like_count'] > 0 ? $post['like_count'] . ' curtida' . ($post['like_count'] > 1 ? 's' : '') : 'Nenhuma curtida' ?>
                                    </span>
                                </div>
                                <button class="view-recipe-btn" data-post-id="<?= $post['id'] ?>">
                                    Ver Receita
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <p>
                        <?php if (!empty($searchTerm) || $category !== 'all' || $difficulty !== 'all' || $maxTime > 0): ?>
                            Nenhuma receita encontrada com os filtros atuais
                        <?php else: ?>
                            Nenhuma receita encontrada
                        <?php endif; ?>
                    </p>
                    <?php if (!empty($searchTerm) || $category !== 'all' || $difficulty !== 'all' || $maxTime > 0): ?>
                        <button onclick="window.location.href='culinaria.php'" class="view-recipe-btn" style="margin-top: 15px;">
                            Limpar Filtros
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        </main>
        <!-- Modal para receita completa -->
        <div id="recipeModal" class="recipe-modal">
            <div class="recipe-modal-content">
                <div class="recipe-modal-header">
                    <img id="modalRecipeImage" src="" alt="Receita" class="recipe-modal-image">
                    <button class="close-modal">&times;</button>
                </div>
                <div class="recipe-modal-body">
                    <h2 id="modalRecipeTitle" class="recipe-modal-title"></h2>

                    <div class="recipe-modal-author">
                        <img id="modalRecipeAvatar" src="" alt="Autor" class="recipe-modal-avatar">
                        <span id="modalRecipeUsername" class="recipe-modal-username"></span>
                    </div>

                    <div class="recipe-modal-meta">
                        <div>
                            <span id="modalRecipeCategory"></span>
                            <span id="modalRecipeDifficulty" style="margin-left: 15px;"></span>
                            <?php if (!empty($post['preparation_time'])): ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <p id="modalRecipeDescription" class="recipe-modal-description"></p>


                </div>
            </div>
        </div>
    <?php } else {
                header("Location: login.php");
                exit;
            } ?>

    <script src="js/culinaria.js"></script>
    </body>

    </html>

<?php } else {
    header("Location: login.php");
    exit;
} ?>