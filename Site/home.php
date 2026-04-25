<?php
session_start();

// Conexão com banco de dados
include $_SERVER['DOCUMENT_ROOT'] . '/Proj_TCC/db_conn.php';

// Verificação da conexão
if (!isset($conn)) {
    die("Erro: Conexão com o banco não estabelecida. Verifique db_conn.php");
}

// Processar exclusão de post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_post'])) {
    try {
        $post_id = $_POST['post_id'];

        // Verificar se o post pertence ao usuário atual
        $stmt = $conn->prepare("SELECT user_id, image_path FROM posts WHERE id = :post_id");
        $stmt->execute([':post_id' => $post_id]);
        $post = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($post && $post['user_id'] == $_SESSION['id']) {
            // Excluir a imagem do servidor
            $image_path = $_SERVER['DOCUMENT_ROOT'] . '/Proj_TCC/upload/posts/' . $post['image_path'];
            if (file_exists($image_path)) {
                unlink($image_path);
            }

            // Excluir o post do banco de dados
            $stmt = $conn->prepare("DELETE FROM posts WHERE id = :post_id");
            $stmt->execute([':post_id' => $post_id]);

            // Recarregar a página para atualizar a lista de posts
            header("Location: home.php");
            exit;
        }
    } catch (PDOException $e) {
        error_log("Erro ao excluir post: " . $e->getMessage());
    }
}

// Processar edição de post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_post'])) {
    try {
        $post_id = $_POST['post_id'];
        $new_caption = $_POST['caption'];
        $new_title = $_POST['title'];

        // Verificar se o post pertence ao usuário atual
        $stmt = $conn->prepare("SELECT user_id FROM posts WHERE id = :post_id");
        $stmt->execute([':post_id' => $post_id]);
        $post = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($post && $post['user_id'] == $_SESSION['id']) {
            // Atualizar a legenda no banco de dados
            $stmt = $conn->prepare("UPDATE posts SET title = :title, caption = :caption WHERE id = :post_id");
            $stmt->execute([
                ':title' => $new_title,
                ':caption' => $new_caption,
                ':post_id' => $post_id
            ]);

            // Recarregar a página para atualizar os posts
            header("Location: home.php");
            exit;
        }
    } catch (PDOException $e) {
        error_log("Erro ao editar post: " . $e->getMessage());
    }
}

// Processar criação de novo post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['caption']) && !isset($_POST['edit_post'])) {
    try {
        // Validação do título
        if (empty($_POST['title'])) {
            // Exiba uma mensagem de erro ou redirecione de volta com erro
            echo "<script>alert('O título é obrigatório!'); window.history.back();</script>";
            exit;
        }

        if (isset($_FILES['post_image'])) {
            $target_dir = $_SERVER['DOCUMENT_ROOT'] . '/Proj_TCC/upload/posts/';
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }

            $file_name = uniqid() . '_' . basename($_FILES['post_image']['name']);
            $target_file = $target_dir . $file_name;

            if (move_uploaded_file($_FILES['post_image']['tmp_name'], $target_file)) {
                $stmt = $conn->prepare("INSERT INTO posts (user_id, title, image_path, caption) VALUES (:user_id, :title, :image_path, :caption)");
                $stmt->execute([
                    ':user_id' => $_SESSION['id'],
                    ':title' => $_POST['title'],
                    ':image_path' => $file_name,
                    ':caption' => $_POST['caption']
                ]);

                header("Location: home.php");
                exit;
            }
        }
    } catch (PDOException $e) {
        error_log("Erro ao criar post: " . $e->getMessage());
    }
}

// Buscar posts
try {
    $stmt = $conn->prepare("SELECT p.*, u.username, u.pp FROM posts p JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC");
    $stmt->execute();
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $posts = [];
    error_log("Erro ao buscar posts: " . $e->getMessage());
}

if (isset($_SESSION['id']) && isset($_SESSION['fname'])) {
    include "../db_conn.php";
    include 'php/User.php';
    $user = getUserById($_SESSION['id'], $conn);

    // Buscar sugestões
    try {
        $suggestions_stmt = $conn->prepare("
            SELECT 
                u.id, 
                u.username, 
                u.fname, 
                u.pp,
                COUNT(f.id) AS follower_count,
                EXISTS(
                    SELECT 1 FROM followers 
                    WHERE follower_id = :current_user_id 
                    AND following_id = u.id
                ) AS is_following
            FROM users u
            LEFT JOIN followers f ON f.following_id = u.id
            WHERE u.id != :current_user_id
            GROUP BY u.id
            ORDER BY RAND()
            LIMIT 5
        ");
        $suggestions_stmt->execute([':current_user_id' => $_SESSION['id']]);
        $suggestions = $suggestions_stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $suggestions = [];
        error_log("Erro ao buscar sugestões: " . $e->getMessage());
    }



    // Processar curtida/descurtida
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_like'])) {
        try {
            $post_id = $_POST['post_id'];
            $user_id = $_SESSION['id'];

            // Verificar se o usuário já curtiu o post
            $stmt = $conn->prepare("SELECT id FROM likes WHERE user_id = :user_id AND post_id = :post_id");
            $stmt->execute([':user_id' => $user_id, ':post_id' => $post_id]);
            $like = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($like) {
                // Descurtir
                $stmt = $conn->prepare("DELETE FROM likes WHERE id = :id");
                $stmt->execute([':id' => $like['id']]);
                $response = ['action' => 'unlike'];
            } else {
                // Curtir
                $stmt = $conn->prepare("INSERT INTO likes (user_id, post_id) VALUES (:user_id, :post_id)");
                $stmt->execute([':user_id' => $user_id, ':post_id' => $post_id]);
                $response = ['action' => 'like'];
            }

            // Obter a nova contagem de curtidas
            $stmt = $conn->prepare("SELECT COUNT(*) as like_count FROM likes WHERE post_id = :post_id");
            $stmt->execute([':post_id' => $post_id]);
            $like_count = $stmt->fetch(PDO::FETCH_ASSOC)['like_count'];
            $response['like_count'] = $like_count;

            header('Content-Type: application/json');
            echo json_encode($response);
            exit;
        } catch (PDOException $e) {
            error_log("Erro ao processar curtida: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao processar curtida']);
            exit;
        }
    }

    // Modifique a consulta de posts para incluir informações de curtida e salvamento
    try {
        $stmt = $conn->prepare("
        SELECT 
            p.*, 
            u.username, 
            u.pp,
            COUNT(l.id) as like_count,
            SUM(CASE WHEN l.user_id = :current_user_id THEN 1 ELSE 0 END) as user_liked,
            SUM(CASE WHEN s.user_id = :current_user_id THEN 1 ELSE 0 END) as user_saved
        FROM posts p 
        JOIN users u ON p.user_id = u.id 
        LEFT JOIN likes l ON p.id = l.post_id
        LEFT JOIN saves s ON p.id = s.post_id
        GROUP BY p.id
        ORDER BY p.created_at DESC
    ");
        $stmt->execute([':current_user_id' => $_SESSION['id']]);
        $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $posts = [];
        error_log("Erro ao buscar posts: " . $e->getMessage());
    }

    // Adicione este código no início do home.php, após a conexão com o banco de dados

    // Processar envio de comentário
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment'])) {
        try {
            $post_id = $_POST['post_id'];
            $user_id = $_SESSION['id'];
            $comment = trim($_POST['comment']);

            if (!empty($comment)) {
                // Verifique se o post existe
                $stmt = $conn->prepare("SELECT id FROM posts WHERE id = :post_id");
                $stmt->execute([':post_id' => $post_id]);
                $post_exists = $stmt->fetch();

                if (!$post_exists) {
                    throw new Exception("Post não encontrado");
                }

                // Insira o comentário
                $stmt = $conn->prepare("INSERT INTO comments (post_id, user_id, comment, created_at) VALUES (?, ?, ?, NOW())");
                $stmt->execute([$post_id, $user_id, $comment]);
                $comment_id = $conn->lastInsertId();

                // Obter informações do usuário
                $stmt = $conn->prepare("SELECT username, pp FROM users WHERE id = :user_id");
                $stmt->execute([':user_id' => $user_id]);
                $user_info = $stmt->fetch(PDO::FETCH_ASSOC);

                // Retornar o novo comentário para exibição
                $new_comment = [
                    'post_id'    => $post_id,
                    'user_id'    => $user_id, // Adicione esta linha
                    'comment_id' => $comment_id, // Adicione esta linha (pegue o ID do comentário inserido)
                    'username'   => $user_info['username'],
                    'pp'         => $user_info['pp'],
                    'comment'    => $comment,
                    'created_at' => date('Y-m-d H:i:s')
                ];

                header('Content-Type: application/json');
                echo json_encode($new_comment);
                exit;
            } else {
                header('Content-Type: application/json');
                echo json_encode(['error' => 'O comentário não pode estar vazio']);
                exit;
            }
        } catch (Exception $e) {
            error_log("Erro ao adicionar comentário: " . $e->getMessage());
            header('Content-Type: application/json');
            echo json_encode([
                'error' => 'Erro ao adicionar comentário',
                'details' => $e->getMessage()
            ]);
            exit;
        }
    }

    // Buscar comentários para um post
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['get_comments'])) {
        try {
            $post_id = $_GET['post_id'];

            $stmt = $conn->prepare("
            SELECT c.*, u.username, u.pp 
            FROM comments c 
            JOIN users u ON c.user_id = u.id 
            WHERE c.post_id = :post_id 
            ORDER BY c.created_at DESC
        ");
            $stmt->execute([':post_id' => $post_id]);
            $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

            header('Content-Type: application/json');
            echo json_encode($comments);
            exit;
        } catch (PDOException $e) {
            error_log("Erro ao buscar comentários: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao buscar comentários']);
            exit;
        }
    }



    // Adicione este código na seção de processamento de POST (perto das outras ações como curtir/comentar)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_save'])) {
        try {
            $post_id = $_POST['post_id'];
            $user_id = $_SESSION['id'];

            // Verificar se o usuário já salvou o post
            $stmt = $conn->prepare("SELECT id FROM saves WHERE user_id = :user_id AND post_id = :post_id");
            $stmt->execute([':user_id' => $user_id, ':post_id' => $post_id]);
            $save = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($save) {
                // Remover dos salvos
                $stmt = $conn->prepare("DELETE FROM saves WHERE id = :id");
                $stmt->execute([':id' => $save['id']]);
                $response = ['action' => 'unsave'];
            } else {
                // Adicionar aos salvos
                $stmt = $conn->prepare("INSERT INTO saves (user_id, post_id) VALUES (:user_id, :post_id)");
                $stmt->execute([':user_id' => $user_id, ':post_id' => $post_id]);
                $response = ['action' => 'save'];
            }

            header('Content-Type: application/json');
            echo json_encode($response);
            exit;
        } catch (PDOException $e) {
            error_log("Erro ao processar salvamento: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao processar salvamento']);
            exit;
        }
    }


    // Processar pesquisa de usuários
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['search'])) {
        try {
            $searchTerm = trim($_GET['search']);
            if (empty($searchTerm)) {
                echo json_encode([]);
                exit;
            }

            // Pesquisa por username OU fname (nome completo)
            $stmt = $conn->prepare("SELECT id, username, fname, pp FROM users 
                               WHERE username LIKE :search OR username LIKE :search 
                               LIMIT 5");
            $searchParam = '%' . $searchTerm . '%';
            $stmt->execute([':search' => $searchParam]);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Log para depuração (remova depois de testar)
            error_log("Termo pesquisado: " . $searchTerm);
            error_log("Resultados encontrados: " . print_r($results, true));

            header('Content-Type: application/json');
            echo json_encode($results);
            exit;
        } catch (PDOException $e) {
            error_log("Erro na pesquisa: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Erro na pesquisa', 'details' => $e->getMessage()]);
            exit;
        }
    }

    // Processar denúncia de post
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_post'])) {
        try {
            $post_id = $_POST['post_id'];
            $reason = trim($_POST['reason']);
            $user_id = $_SESSION['id'];

            if (empty($reason)) {
                echo json_encode(['error' => true, 'message' => 'Por favor, descreva o motivo da denúncia']);
                exit;
            }

            // Verificar se o usuário já denunciou este post
            $stmt = $conn->prepare("SELECT id FROM reports WHERE user_id = :user_id AND post_id = :post_id");
            $stmt->execute([':user_id' => $user_id, ':post_id' => $post_id]);
            $existing_report = $stmt->fetch();

            if ($existing_report) {
                echo json_encode(['error' => true, 'message' => 'Você já denunciou este post anteriormente']);
                exit;
            }

            // Inserir denúncia no banco de dados
            $stmt = $conn->prepare("INSERT INTO reports (user_id, post_id, reason) VALUES (:user_id, :post_id, :reason)");
            $stmt->execute([
                ':user_id' => $user_id,
                ':post_id' => $post_id,
                ':reason' => $reason
            ]);

            echo json_encode(['success' => true, 'message' => 'Denúncia enviada com sucesso. Obrigado por ajudar a manter nossa comunidade segura.']);
            exit;
        } catch (PDOException $e) {
            error_log("Erro ao processar denúncia: " . $e->getMessage());
            echo json_encode(['error' => true, 'message' => 'Erro ao processar denúncia']);
            exit;
        }
    }


    // Processar exclusão de comentário
    if (isset($_POST['delete_comment']) && isset($_POST['comment_id'])) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['id'])) {
            echo json_encode(['error' => 'Usuário não autenticado']);
            exit;
        }
        $comment_id = intval($_POST['comment_id']);
        $user_id = $_SESSION['id'];
        $stmt = $conn->prepare("SELECT c.user_id, p.user_id as post_owner FROM comments c JOIN posts p ON c.post_id = p.id WHERE c.id = ?");
        $stmt->execute([$comment_id]);
        $comment = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$comment) {
            echo json_encode(['error' => 'Comentário não encontrado']);
            exit;
        }

        if ($comment['user_id'] == $user_id || $comment['post_owner'] == $user_id) {
            $del = $conn->prepare("DELETE FROM comments WHERE id = ?");
            $del->execute([$comment_id]);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['error' => 'Permissão negada']);
        }
        exit;
    }
?>


    <!DOCTYPE html>
    <html lang="pt-br">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Chef Feed</title>
        <link rel="shortcut icon" href="imgf/chapeu-de-chef.png">
        <link rel="stylesheet" href="css/home.css?v=<?= time() ?>">
        <link rel="stylesheet" href="https://unpkg.com/boxicons@latest/css/boxicons.min.css">
        <script src="https://unpkg.com/lucide@latest"></script>

        <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=arrow_forward" />
    </head>

    <body>
        <div class="emoji-bg"></div>

        <!-- Barra Lateral -->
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
                    <a href="#" id="create-post-link">
                        <i class='bx bx-plus-circle'></i>
                        <span class="links_name">Criar</span>
                        <span class="tooltip">Criar</span>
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
                        <img src="<?= $profilePic ?>" alt="Foto">
                        <div class="name_job">
                            <div class="name"><?= htmlspecialchars($user['fname']) ?></div>
                            <div class="job">@<?= htmlspecialchars($user['username']) ?></div>
                        </div>
                    </div>
                    <a href="logout.php" class="logout-btn">
                        <i class='bx bx-log-out' id="log_out"></i>
                    </a>
                </div>
            </div>

            <!-- Modal de Configurações -->
            <div id="settings-modal" class="modal">
                <div class="modal-content settings-content">
                    <span class="fechar-modal">&times;</span>
                    <h2>Configurações</h2>
                    <div class="setting-item">
                        <label class="switch">
                            <input type="checkbox" id="dark-mode-toggle">
                            <span class="slider round"></span>
                        </label>
                        <span>Modo Escuro</span>
                    </div>
                    <div class="setting-item">
                        <i data-lucide="help-circle"></i>
                        <a href="#" class="setting-link">Ajuda</a>
                    </div>
                    <div class="setting-item">
                        <i data-lucide="flag"></i>
                        <a href="#" class="setting-link">Denunciar</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Conteúdo Principal -->
        <div class="home_content">
            <!-- Barra de Pesquisa -->
            <div class="barra-de-pesquisa">
                <div class="busca-container">
                    <i class='bx bx-search'></i>
                    <input type="text" class="busca-topo" placeholder="Pesquisar perfis..." id="search-bar">
                    <div id="search-results" class="search-results"></div>
                </div>
            </div>

            <div class="main-container">
                <div class="posts-feed">
                    <?php if (!empty($posts)) : ?>
                        <?php foreach ($posts as $post) : ?>
                            <div class="post" data-post-id="<?= $post['id'] ?>" data-user-id="<?= $post['user_id'] ?>">
                                <div class="post-header">
                                    <a href="perfil.php?id=<?= $post['user_id'] ?>">
                                        <img src="<?= !empty($post['pp']) ? '../upload/' . htmlspecialchars($post['pp']) : 'imgf/default-profile.png' ?>" alt="Foto" class="post-profile-pic">
                                    </a>
                                    <a href="perfil.php?id=<?= $post['user_id'] ?>" class="post-username"><?= htmlspecialchars($post['username']) ?></a>

                                    <?php if ((int)$post['user_id'] !== (int)$_SESSION['id']) : ?>
                                        <!-- Botão de denúncia - aparece apenas se o post não for do usuário logado -->
                                        <div class="post-options">
                                            <button class="options-btn report-btn"><i class='bx bx-flag'></i></button>
                                            <div class="options-menu report-menu">
                                                <button class="option-item report-post-btn" data-post-id="<?= $post['id'] ?>">Denunciar Post</button>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <!-- Opções de editar/excluir - aparece apenas para o dono do post -->
                                        <div class="post-options">
                                            <button class="options-btn"><i class='bx bx-dots-horizontal-rounded'></i></button>
                                            <div class="options-menu">
                                                <a class="option-item" href="edit_post.php?id=<?= $post['id'] ?>">Editar</a>
                                                <!-- Substitua o formulário de exclusão do post por este bloco -->
                                                <form method="POST" class="option-item delete-post" onsubmit="return confirm('Tem certeza que deseja excluir este post? Esta ação não pode ser desfeita.');">
                                                    <input type="hidden" name="post_id" value="<?= $post['id'] ?>">
                                                    <button type="submit" name="delete_post" style="background: none; border: none; color: inherit; cursor: pointer; text-align: left; width: 100%;">Excluir</button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="post-image-container">
                                    <img src="../upload/posts/<?= htmlspecialchars($post['image_path']) ?>" alt="Post" class="post-image">
                                </div>

                                <?php if (!empty($post['title'])) : ?>
                                    <div class="post-title"><?= htmlspecialchars($post['title']) ?></div>
                                <?php endif; ?>

                                <div class="post-content">
                                    <div class="post-actions">
                                        <button class="action-btn like-btn <?= $post['user_liked'] ? 'liked' : '' ?>" data-post-id="<?= $post['id'] ?>">
                                            <i class='bx bx-heart'></i>
                                        </button>

                                        <button class="action-btn"><i class='bx bx-message-rounded'></i></button>

                                        <button class="action-btn save-btn <?= $post['user_saved'] ? 'saved' : '' ?>" data-post-id="<?= $post['id'] ?>">
                                            <i class='bx bx-bookmark'></i>
                                        </button>

                                    </div>
                                    <div class="post-likes">
                                        <?= $post['like_count'] > 0 ? 'Curtido por ' . $post['like_count'] . ' pessoa' . ($post['like_count'] > 1 ? 's' : '') : 'Nenhuma curtida' ?>
                                    </div>
                                    <div class="post-text">
                                        <strong><?= htmlspecialchars($post['username']) ?></strong>
                                        <?= htmlspecialchars($post['caption']) ?>
                                    </div>
                                    <div class="post-time"><?= date('d/m/Y H:i', strtotime($post['created_at'])) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <div class="no-posts">
                            <i class='bx bx-camera'></i>
                            <p>Nenhum post encontrado</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="suggestions-sidebar">
                <!-- Perfil do usuário atual -->
                <div class="user-profile">
                    <a href="perfil.php">
                        <img src="<?= $profilePic ?>" alt="Foto">
                    </a>
                    <div class="user-info">
                        <a href="perfil.php" class="username"><?= htmlspecialchars($user['username']) ?></a>

                    </div>

                </div>

                <!-- Sugestões -->
                <div class="suggestions-section">
                    <div class="suggestions-header">
                        <span>Sugestões para você</span>

                    </div>

                    <div class="suggestions-list">
                        <?php if (!empty($suggestions)): ?>
                            <?php foreach ($suggestions as $suggestion): ?>
                                <div class="suggestion-item" data-user-id="<?= $suggestion['id'] ?>">
                                    <div class="suggestion-user">
                                        <a href="perfil.php?id=<?= $suggestion['id'] ?>">
                                            <img src="<?= !empty($suggestion['pp']) ? '../upload/' . htmlspecialchars($suggestion['pp']) : 'imgf/default-profile.png' ?>"
                                                alt="Foto" class="suggestion-pic">
                                        </a>
                                        <div class="suggestion-info">
                                            <a href="perfil.php?id=<?= $suggestion['id'] ?>" class="suggestion-username">
                                                <?= htmlspecialchars($suggestion['username']) ?>
                                            </a>
                                            <span class="suggestion-followers">
                                                Seguido por <?= $suggestion['follower_count'] ?> pessoa<?= $suggestion['follower_count'] != 1 ? 's' : '' ?>
                                            </span>
                                        </div>
                                    </div>
                                    <button class="follow-btn <?= $suggestion['is_following'] ? 'following' : '' ?>">
                                        <?= $suggestion['is_following'] ? 'Seguindo' : 'Seguir' ?>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-suggestions">
                                <p>Nenhuma sugestão disponível no momento</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>


        <!-- Modal de Comentários -->
        <div id="comments-modal" class="modal">
            <div class="modal-content comments-content">
                <span class="close-comments-modal">&times;</span>
                <div class="comments-container">
                    <div class="comments-image-section">
                        <img id="comments-post-image" src="" alt="Post">
                    </div>
                    <div class="comments-section">
                        <div class="comments-header">
                            <div class="post-user-info">
                                <img id="comments-post-user-pic" src="" alt="Foto">
                                <span id="comments-post-username"></span>
                            </div>
                            <div class="post-caption" id="comments-post-caption"></div>
                        </div>

                        <div class="comments-list" id="comments-list">
                            <!-- Comentários serão carregados aqui -->
                        </div>

                        <div class="add-comment">
                            <form id="add-comment-form">
                                <input type="hidden" id="comment-post-id" name="post_id">
                                <div class="comment-input-container">
                                    <img src="<?= $profilePic ?>" alt="Foto" class="user-pic">
                                    <input type="text" name="comment" id="comment-input" placeholder="Adicione um comentário...">
                                    <button type="submit" class="post-comment-btn">Publicar</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Criação de Post -->
        <div id="create-post-modal" class="modal">
            <div class="modal-content create-post-content">
                <span class="close-modal">&times;</span>
                <form id="post-form" method="POST" enctype="multipart/form-data">
                    <!-- Primeira Parte - Seleção de Imagem -->
                    <div id="image-selection-section" class="modal-section">
                        <h2>Criar novo post</h2>
                        <div class="image-upload-area" id="drop-area">
                            <i class='bx bx-images'></i>
                            <p>Arraste as fotos aqui</p>
                            <input type="file" id="file-input" name="post_image" accept="image/*" style="display: none;" required>
                            <button type="button" class="select-file-btn" id="select-file-btn">Selecionar do computador</button>
                        </div>
                        <button type="button" class="next-btn" id="next-btn" disabled>Avançar</button>
                    </div>

                    <!-- Segunda Parte - Visualização e Legenda -->
                    <div id="caption-section" class="modal-section" style="display: none;">
                        <div class="preview-container">
                            <div class="image-preview">
                                <img id="selected-image-preview" src="" alt="Pré-visualização">
                            </div>
                            <div class="caption-area">
                                <div class="user-info">
                                    <img src="<?= $profilePic ?>" alt="Foto" class="user-pic">
                                    <span><?= htmlspecialchars($user['username']) ?></span>
                                </div>
                                <input type="text" id="post-title" name="title" placeholder="Adicione um título..." class="post-title-input" required>
                                <textarea id="post-caption" name="caption" placeholder="Escreva uma legenda..." rows="8"></textarea>
                                <div class="character-count"><span id="char-count">0</span>/2,200</div>
                                <button type="submit" class="share-post-btn" id="share-post-btn">Compartilhar</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal de Edição de Post -->
        <div id="edit-post-modal" class="modal">
            <div class="modal-content">
                <span class="close-edit-modal">&times;</span>
                <h2>Editar Post</h2>
                <form method="POST" id="edit-post-form">
                    <input type="hidden" name="post_id" id="edit-post-id">
                    <div class="image-preview-container">
                        <img id="edit-post-image" src="" alt="Post" style="max-width: 100%; max-height: 300px;">
                    </div>
                    <input type="text" name="title" id="edit-post-title" placeholder="Título do post" style="width: 100%; margin-bottom: 10px;">
                    <textarea name="caption" id="edit-post-caption" rows="5" style="width: 100%; margin-top: 15px;"></textarea>
                    <button type="submit" name="edit_post" class="save-edit-btn">Salvar Alterações</button>
                </form>
            </div>
        </div>

        <!-- Modal de Denúncia -->
        <div id="report-modal" class="modal">
            <div class="modal-content">
                <span class="close-report-modal">&times;</span>
                <h2>Denunciar Post</h2>
                <form id="report-form" method="POST">
                    <input type="hidden" id="report-post-id" name="post_id">
                    <div class="form-group">
                        <label for="report-reason">Motivo da denúncia:</label>
                        <textarea id="report-reason" name="reason" placeholder="Descreva o motivo da denúncia..." required></textarea>
                    </div>
                    <button type="submit" class="submit-report-btn">Enviar Denúncia</button>
                </form>
            </div>
        </div>
    <script>
    window.loggedUserId = <?= $_SESSION['id'] ?>;
    </script>
    <script src="js/home.js?v=<?= time() ?>"></script>
        <script>
            const btn = document.querySelector("#btn");
            const sidebar = document.querySelector(".sidebar");


            btn.addEventListener("click", () => {
                sidebar.classList.toggle("active");
            });
        </script>
        
    </body>

    </html>
<?php
} else {
    header("Location: login.php");
    exit;
}
?>