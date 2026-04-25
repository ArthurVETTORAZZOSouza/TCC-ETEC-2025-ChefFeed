<?php
session_start();

// Processamento do login (exemplo básico)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Simulação de verificação de credenciais (substituir por validação real)
    if ($username === 'admin' && $password === '1234') {
        $_SESSION['user'] = $username;
        header('Location: index.php');
        exit();
    } else {
        $error = 'Usuário ou senha incorretos';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chef Feed - Login</title>
    <link rel="stylesheet" href="css/login.css">
    <link rel="shortcut icon" href="imgf/chapeu-de-chef.png">
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <style>
        /* Estilos para o toggle de senha */
        .password-group {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #6b7280;
            z-index: 2;
            transition: color 0.3s;
        }

        .toggle-password:hover {
            color: #1f2937;
        }

        .password-group .form-input {
            padding-right: 40px;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="login-card">
            <div class="feed-preview">
                <div class="feed-preview-content">
                    <div class="logo-container">
                        <div class="logo">
                            <img src="imgf/chapeu-de-chef.png" alt="" width="80px" height="80px">
                        </div>
                        <h2 class="logo-text">Chef Feed</h2>
                        <p class="logo-tagline">Descubra receitas incríveis</p>
                    </div>
                    <div class="feed-post">
                        <div class="post-header">
                            <div class="profile-pic">
                                <img id="profile-pic" src="imgf/Julia.png" alt="Profile" />
                            </div>
                            <span id="username" class="username">chef_julia08</span>
                        </div>
                        <div class="post-image">
                            <img id="post-image" src="https://images.unsplash.com/photo-1546069901-ba9599a7e63c?q=80&w=1480" alt="Delicious Food" />
                        </div>
                        <div class="post-actions">
                            <div class="action-buttons">
                                <i data-lucide="heart" class="action-icon"></i>
                                <i data-lucide="message-circle" class="action-icon"></i>
                                <div class="bookmark-container">
                                    <i data-lucide="bookmark" class="action-icon"></i>
                                </div>
                            </div>
                            <div class="likes">646 curtidas</div>
                            <div class="caption">
                                <span id="caption-username" class="username">chef_julia:</span>
                                <span class="caption-text">Salada de Legumes🥗✨</span>
                            </div>
                            <div class="comments-link">Ver todos os 87 comentários</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="login-section">
                <div class="mobile-logo">
                    <h2 class="logo-text">Chef Feed</h2>
                    <p class="logo-tagline">Descubra receitas incríveis</p>
                </div>
                <h1 class="login-title">Faça login na sua conta</h1>
                <?php if (!empty($error)): ?>
                    <p class="error-message"> <?php echo htmlspecialchars($error); ?> </p>
                <?php endif; ?>
                <form id="login-form" class="login-form" action="php/login.php" method="POST">
                    <div class="input-group">
                        <div class="input-icon">
                            <i data-lucide="user" class="input-icon-svg"></i>
                        </div>
                        <input type="text" name="uname" class="form-input" placeholder="Nome de usuário" value="<?php echo (isset($_GET['uname'])) ? $_GET['uname'] : "" ?>" required />
                    </div>
                    <div class="input-group password-group">
                        <div class="input-icon">
                            <i data-lucide="lock" class="input-icon-svg"></i>
                        </div>
                        <input type="password" name="pass" id="login-pass" class="form-input" placeholder="Senha" required />
                        <i class="fas fa-eye toggle-password" onclick="togglePassword('login-pass')"></i>
                    </div>
                    <button type="submit" class="login-button">Entrar</button>
                </form>
                <div class="divider">
                    <div class="divider-line"></div>
                    <span class="divider-text">OU</span>
                    <div class="divider-line"></div>
                </div>
                <div class="forgot-password">
                    <a href="recuperar.php" class="forgot-link">Esqueceu a Senha?</a>
                </div>
                <div class="signup-link">
                    <p class="signup-text">Não tem uma conta? <a href="cadastro.php" class="signup-anchor">Criar</a></p>
                </div>
                <div class="about-link">
                    <a href="sobre.php" class="about-anchor">
                     Sobre o Chef Feed
                    </a>
                </div>
            </div>
        </div>
    </div>
    <script src="js/login.js"></script>

    <script>
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = field.nextElementSibling;
            if (field.type === "password") {
                field.type = "text";
                icon.classList.remove("fa-eye");
                icon.classList.add("fa-eye-slash");
            } else {
                field.type = "password";
                icon.classList.remove("fa-eye-slash");
                icon.classList.add("fa-eye");
            }
        }
    </script>

</body>

</html>