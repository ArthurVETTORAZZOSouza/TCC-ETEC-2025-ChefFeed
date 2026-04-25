<?php
session_start();

if (!isset($_SESSION['id']) || !isset($_SESSION['fname'])) {
  header("Location: login.php");
  exit;
}

include "../db_conn.php";
include 'php/User.php';

// Obter ID do perfil a ser visualizado
$profile_id = isset($_GET['id']) ? (int)$_GET['id'] : $_SESSION['id'];

// Obter informações do usuário
$user = getUserById($profile_id, $conn);
if (!$user) {
  header("Location: home.php");
  exit;
}

// Substitua a consulta atual por esta:
$posts_stmt = $conn->prepare("
    SELECT p.id, p.user_id, p.title, p.image_path, p.caption, p.created_at,
           u.username, 
           u.pp,
           (SELECT COUNT(*) FROM likes WHERE post_id = p.id) AS like_count,
           (SELECT COUNT(*) FROM comments WHERE post_id = p.id) AS comment_count,
           EXISTS(SELECT 1 FROM likes WHERE post_id = p.id AND user_id = :current_user_id) AS user_liked
    FROM posts p
    JOIN users u ON p.user_id = u.id
    WHERE p.user_id = :user_id
    ORDER BY p.created_at DESC
");
$posts_stmt->execute([
  ':user_id' => $profile_id,
  ':current_user_id' => $_SESSION['id']
]);
$posts = $posts_stmt->fetchAll(PDO::FETCH_ASSOC);


// Verificar se o usuário logado é admin
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;

// Verificar se é o próprio perfil
$is_own_profile = ($_SESSION['id'] == $profile_id);

// Obter estatísticas do perfil
$stats_stmt = $conn->prepare("
    SELECT 
        (SELECT COUNT(*) FROM posts WHERE user_id = ?) AS post_count,
        (SELECT COUNT(*) FROM followers WHERE following_id = ?) AS followers_count,
        (SELECT COUNT(*) FROM followers WHERE follower_id = ?) AS following_count
");
$stats_stmt->execute([$profile_id, $profile_id, $profile_id]);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Verificar se o usuário logado segue este perfil
$follow_stmt = $conn->prepare("
    SELECT 1 FROM followers 
    WHERE follower_id = ? AND following_id = ?
");
$follow_stmt->execute([$_SESSION['id'], $profile_id]);
$is_following = $follow_stmt->fetch();



// Obter dados do usuário logado para a barra lateral
$loggedUser_stmt = $conn->prepare("SELECT fname, username, pp FROM users WHERE id = ?");
$loggedUser_stmt->execute([$_SESSION['id']]);
$loggedUser = $loggedUser_stmt->fetch(PDO::FETCH_ASSOC);




// Obter posts salvos (se for o próprio perfil)
$saved_stmt = $conn->prepare("
    SELECT p.*, 
           u.username,
           u.pp,
           (SELECT COUNT(*) FROM likes WHERE post_id = p.id) AS likes_count,
           (SELECT COUNT(*) FROM comments WHERE post_id = p.id) AS comments_count
    FROM saves s
    JOIN posts p ON s.post_id = p.id
    JOIN users u ON p.user_id = u.id
    WHERE s.user_id = ?
    ORDER BY s.created_at DESC
");
$saved_stmt->execute([$_SESSION['id']]);
$saved_posts = $saved_stmt->fetchAll(PDO::FETCH_ASSOC);

// Determinar qual tab está ativa
$active_tab = isset($_GET['tab']) && $_GET['tab'] == 'saved' ? 'saved' : 'posts';


// Endpoint para obter apenas estatísticas (AJAX)
if (isset($_GET['get_stats']) && isset($_GET['id'])) {
  $profile_id = (int)$_GET['id'];

  $stats_stmt = $conn->prepare("
      SELECT 
          (SELECT COUNT(*) FROM posts WHERE user_id = ?) AS post_count,
          (SELECT COUNT(*) FROM followers WHERE following_id = ?) AS followers_count,
          (SELECT COUNT(*) FROM followers WHERE follower_id = ?) AS following_count
  ");
  $stats_stmt->execute([$profile_id, $profile_id, $profile_id]);
  $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

  header('Content-Type: application/json');
  echo json_encode($stats);
  exit;
}


//// Processar criação de novo post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['caption']) && !isset($_POST['edit_post'])) {
  try {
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

        header("Location: perfil.php");
        exit;
      }
    }
  } catch (PDOException $e) {
    error_log("Erro ao criar post: " . $e->getMessage());
  }
}


?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($user['username']) ?> - Chef Feed</title>
  <link rel="stylesheet" href="css/perfil.css">
  <link rel="stylesheet" href="css/modalperfil.css">
  <link rel="stylesheet" href="css/sidebar.css">
  <link rel="stylesheet" href="https://unpkg.com/boxicons@latest/css/boxicons.min.css">
  <link rel="shortcut icon" href="imgf/chapeu-de-chef.png">
  <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body>
  <div class="emoji-bg"></div>

  <!-- Barra Lateral Ajustada -->
  <div class="sidebar">
    <div class="logo_content">
      <div class="logo">
        <div class="logo-icon">
          <img src="imgf/chapeu-de-chef.png" alt="Chef Feed" style="width: 40px; height: 40px;">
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
        <a href="perfil.php?id=<?= $_SESSION['id'] ?>">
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
          <i class='bx bx-sun dark-icon'></i>
          <i class='bx bx-moon light-icon'></i>
          <span class="links_name">Modo Escuro</span>
        </a>
      </li>
    </ul>

    <div class="profile_content">
      <div class="profile">
        <div class="profile_details">
          <?php
          $loggedProfilePic = !empty($loggedUser['pp']) && file_exists("../upload/" . $loggedUser['pp'])
            ? "../upload/" . htmlspecialchars($loggedUser['pp'])
            : "imgf/default-profile.png";
          ?>
          <img src="<?= $loggedProfilePic ?>" alt="Foto" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;">
          <div class="name_job">
            <div class="name"><?= htmlspecialchars($loggedUser['fname']) ?></div>
            <div class="job">@<?= htmlspecialchars($loggedUser['username']) ?></div>
          </div>
        </div>
        <a href="logout.php" class="logout-btn">
          <i class='bx bx-log-out' id="log_out"></i>
        </a>
      </div>
    </div>

  </div>

  <!-- Conteúdo Principal -->
  <div class="home_content">


    <div class="main-container">
      <div class="main-content profile-page">

        <!-- Cabeçalho do Perfil -->
        <?php
        $profilePic = !empty($user['pp']) && file_exists("../upload/" . $user['pp'])
          ? "../upload/" . htmlspecialchars($user['pp'])
          : "imgf/default-profile.png";
        ?>


        <div class="profile-container">
          <div class="profile-header">
            <img src="<?= $profilePic ?>" alt="Foto do perfil" class="profile-pic">
            <div class="profile-info">
              <div class="profile-top">
                <h2><?= htmlspecialchars($user['username']) ?></h2>
                <div class="profile-actions">
                  <?php if ($is_own_profile) : ?>
                    <a href="edit.php" class="edit-profile">Editar perfil</a>
                  <?php else : ?>
                    <button class="follow-btn <?= $is_following ? 'following' : '' ?>"
                      data-user-id="<?= $profile_id ?>"
                      data-followers-count="<?= $stats['followers_count'] ?>">
                      <?= $is_following ? 'Seguindo' : 'Seguir' ?>
                    </button>

                  <?php endif; ?>
                </div>
              </div>
              <div class="profile-stats">
                <span><b><?= $stats['post_count'] ?></b> publicações</span>
                <span><b><?= $stats['followers_count'] ?></b> seguidores</span>
                <span><b><?= $stats['following_count'] ?></b> seguindo</span>
              </div>
              <?php if (!empty($user['bio'])): ?>
                Biografia<strong>
                  <div class="profile-bio"><?= nl2br(htmlspecialchars($user['bio'])) ?></div>
                </strong>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Tabs -->
        <div class="tabs">
          <a href="?id=<?= $profile_id ?>&tab=posts" class="tab <?= $active_tab == 'posts' ? 'active' : '' ?>">
            <i class='bx bx-grid-alt'></i> PUBLICAÇÕES
          </a>
          <?php if ($is_own_profile) : ?>
            <a href="?id=<?= $profile_id ?>&tab=saved" class="tab <?= $active_tab == 'saved' ? 'active' : '' ?>">
              <i class='bx bx-bookmark'></i> SALVOS
            </a>
          <?php endif; ?>
        </div>

        <!-- Conteúdo da aba Salvos -->
        <?php if ($active_tab == 'saved' && !empty($saved_posts)) : ?>
          <div class="photo-grid" id="savedGrid">
            <?php foreach ($saved_posts as $post) : ?>
              <div class="photo-item"
                data-post-id="<?= $post['id'] ?>"
                data-image="<?= $post['image_path'] ?>"
                data-username="<?= $post['username'] ?>"
                data-userpic="<?= $post['pp'] ?>"
                data-title="<?= htmlspecialchars($post['title']) ?>"
                data-caption="<?= htmlspecialchars($post['caption']) ?>">
                <img src="../upload/posts/<?= $post['image_path'] ?>" alt="Post">
                <div class="photo-overlay">
                  <div class="overlay-stats">
                    <span>❤️ <?= $post['likes_count'] ?? 0 ?></span>
                    <span>💬 <?= $post['comments_count'] ?? 0 ?></span>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php elseif ($active_tab == 'saved') : ?>
          <div class="no-posts">
            <i class='bx bx-bookmark'></i>
            <p>Nenhum post salvo ainda</p>
          </div>
        <?php endif; ?>




        <?php if ($active_tab == 'posts' && !empty($posts)) : ?>
          <!-- Grid de Fotos -->
          <div class="photo-grid" id="photoGrid">
            <?php foreach ($posts as $post) : ?>
              <div class="photo-item"
                data-post-id="<?= $post['id'] ?>"
                data-image="<?= $post['image_path'] ?>"
                data-username="<?= $user['username'] ?>"
                data-userpic="<?= $user['pp'] ?>"
                data-caption="<?= htmlspecialchars($post['caption']) ?>">
                <!-- Botões de ação (aparecem ao passar o mouse) -->
                <?php if ($_SESSION['id'] == $post['user_id'] || $is_admin) : ?>
                  <div class="post-actions">
                    <button class="post-action-btn edit-post-btn" data-post-id="<?= $post['id'] ?>">
                      <i class='bx bx-edit'></i>
                    </button>
                    <button class="post-action-btn delete-post-btn" data-post-id="<?= $post['id'] ?>">
                      <i class='bx bx-trash'></i>
                    </button>
                  </div>
                <?php endif; ?>

                <img src="../upload/posts/<?= $post['image_path'] ?>" alt="Post">
                <div class="photo-overlay">
                  <div class="overlay-stats">
                    <span>❤️ <?= $post['like_count'] ?? 0 ?></span>
                    <span>💬 <?= $post['comment_count'] ?? 0 ?></span>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php elseif ($active_tab == 'posts') : ?>
          <div class="no-posts">
            <i class='bx bx-grid-alt  '></i>
            <p>Nenhuma Publicação Encontrada</p>
          </div>
        <?php endif; ?>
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
              <div class="post-title" id="comments-post-title"></div>
              <div class="post-caption" id="comments-post-caption"></div>
            </div>

            <div class="comments-list" id="comments-list">
              <!-- Comentários serão carregados aqui -->
            </div>

            <div class="add-comment">
              <form id="add-comment-form">
                <input type="hidden" id="comment-post-id" name="post_id">
                <div class="comment-input-container">
                  <img src="<?= $loggedProfilePic ?>" alt="Sua foto de perfil" class="user-pic">
                  <input type="text" name="comment" id="comment-input" placeholder="Adicione um comentário...">
                  <button type="submit" class="post-comment-btn">Publicar</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal de Confirmação para Deletar -->
    <div id="confirm-delete-modal" class="confirm-modal">
      <div class="confirm-content">
        <h3>Deletar Postagem</h3>
        <p>Tem certeza que deseja deletar esta postagem? Esta ação não pode ser desfeita.</p>
        <div class="confirm-buttons">
          <button id="confirm-delete-btn" class="confirm-btn confirm-delete">Deletar</button>
          <button id="cancel-delete-btn" class="confirm-btn confirm-cancel">Cancelar</button>
        </div>
      </div>
    </div>


    <!-- Modal de Criação de Post -->
    <div id="create-post-modal" class="modal">
      <div class="modal-content create-post-content">
        <span class="close-modal" id="close-create-post-modal">&times;</span>
        <h2>Criar novo post</h2>
        <form action="perfil.php" method="POST" enctype="multipart/form-data">
          <div class="modal-section">
            <div class="image-upload-area">
              <input type="file" name="post_image" id="post_image" accept="image/*" required>
              <img id="preview-image" src="#" alt="Prévia da imagem" style="display:none;max-width:100%;margin-top:10px;border-radius:8px;">
            </div>
            <input type="text" name="title" placeholder="Título obrigatório" style="width:100%;margin-bottom:10px;">
            <textarea name="caption" id="post-caption" rows="3" maxlength="2200" placeholder="Escreva uma legenda..." required style="width:100%;"></textarea>
            <button type="submit" class="share-post-btn active" style="margin-top:15px;">Compartilhar</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  </div>
  </div>
  </div>
  <script src="js/perfil.js"></script>


</body>

</html>