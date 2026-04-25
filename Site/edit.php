<?php
include "../db_conn.php"; // Certifique-se de que aqui $conn é uma instância de PDO
include 'php/User.php';
session_start();

// Verifica se o usuário está logado
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_SESSION['id'];
    $bio = trim($_POST['bio'] ?? '');
    $fname = trim($_POST['fname'] ?? '');
    $uname = trim($_POST['uname'] ?? '');

    // Validação: nenhum campo pode estar vazio
    if ($fname === '' || $uname === '') {
        $error = "Nenhum campo pode ficar vazio.";
    } else {
        // Verifica se o nome de usuário já existe para outro usuário
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE username = :uname AND id != :id");
        $checkStmt->bindParam(':uname', $uname);
        $checkStmt->bindParam(':id', $userId, PDO::PARAM_INT);
        $checkStmt->execute();
        if ($checkStmt->fetch(PDO::FETCH_ASSOC)) {
            $error = "Nome de usuário já está em uso por outro usuário.";
        } else {
            // --- NOVO: Processar upload da foto de perfil ---
            $pp = $_POST['old_pp'] ?? $user['pp'];
            if (isset($_FILES['pp']) && $_FILES['pp']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['pp']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                if (in_array($ext, $allowed)) {
                    $newName = uniqid('pp_', true) . '.' . $ext;
                    $dest = "../upload/" . $newName;
                    if (move_uploaded_file($_FILES['pp']['tmp_name'], $dest)) {
                        $pp = $newName;
                        // Opcional: excluir a foto antiga se não for a padrão
                        if (!empty($_POST['old_pp']) && $_POST['old_pp'] !== 'default-pp.png' && file_exists("../upload/" . $_POST['old_pp'])) {
                            unlink("../upload/" . $_POST['old_pp']);
                        }
                    }
                }
            }

            try {
                $stmt = $conn->prepare("UPDATE users SET fname = :fname, username = :uname, bio = :bio, pp = :pp WHERE id = :id");
                $stmt->bindParam(':fname', $fname);
                $stmt->bindParam(':uname', $uname);
                $stmt->bindParam(':bio', $bio);
                $stmt->bindParam(':pp', $pp);
                $stmt->bindParam(':id', $userId, PDO::PARAM_INT);

                if ($stmt->execute()) {
                    header("Location: perfil.php?success=Perfil atualizado com sucesso!");
                    exit;
                } else {
                    $error = "Erro ao atualizar perfil.";
                }
            } catch (PDOException $e) {
                $error = "Erro no banco de dados: " . $e->getMessage();
            }
        }
    }
}

// Carrega os dados do usuário
$stmt = $conn->prepare("SELECT * FROM users WHERE id = :id");
$stmt->bindParam(':id', $_SESSION['id'], PDO::PARAM_INT);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header("Location: home.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editar Perfil</title>
    <link rel="stylesheet" href="css/editar-perfil.css">
    <link rel="shortcut icon" href="imgf/chapeu-de-chef.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>Editar Perfil</h1>
        </div>

        <div class="content-wrapper">
            <!-- Menu Lateral -->
            <div class="sidebar">
                <ul class="nav-menu">
                    <li><a href="#info" class="active">Informações Básicas</a></li>
                    <li><a href="#change-password">Alterar Senha</a></li>
                </ul>
            </div>

            <!-- Conteúdo Principal -->
            <div class="main-content">
                <!-- Aba Informações Básicas -->
                <div id="info" class="tab-content active">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-warning" role="alert">
                            <?= $error ?>
                        </div>
                    <?php endif; ?>

                    <form action="" method="post" enctype="multipart/form-data">
                        <div class="profile-section" style="display: flex; align-items: center; margin-bottom: 30px;">
                            <img src="../upload/<?= htmlspecialchars($user['pp']) ?>" alt="Foto do perfil"
                                style="width: 80px; height: 80px; border-radius: 50%; margin-right: 20px;">
                            <div>
                                <input type="file" class="form-control" name="pp" style="display: none;" id="profile-pic">
                                <button type="button" class="btn btn-default" style="margin-right: 10px;" onclick="document.getElementById('profile-pic').click()">Alterar Foto</button>
                                <p style="color: #777; font-size: 14px; margin-top: 5px;">Formatos permitidos: JPG, GIF ou PNG. Tamanho máximo: 800KB</p>
                                <input type="text" hidden="hidden" name="old_pp" value="<?= htmlspecialchars($user['pp']) ?>" id="old-pp">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="fname">Nome Completo</label>
                            <input type="text" id="fname" class="form-control" name="fname" value="<?= htmlspecialchars($user['fname']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="uname">Nome de Usuário</label>
                            <input type="text" id="uname" class="form-control" name="uname" value="<?= htmlspecialchars($user['username']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="bio">Biografia</label>
                            <textarea id="bio" name="bio" class="form-control" rows="3"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                        </div>

                        <div style="text-align: right; margin-top: 30px;">
                            <a href="perfil.php" class="btn btn-default" style="margin-right: 10px;">Voltar</a>
                            <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                            <button type="button" name="delete_profile" class="btn btn-danger" style="margin-left: 10px;" onclick="confirmDelete()">Excluir Conta</button>
                        </div>
                    </form>
                </div>

                <!-- Aba Alterar Senha -->
                <div id="change-password" class="tab-content">
                    <form action="php/change-password.php" method="post">
                        <?php
                        // Mostrar erros/sucesso específicos para a aba de senha
                        if (isset($_GET['tab']) && $_GET['tab'] == 'change-password') {
                            if (isset($_GET['error'])) { ?>
                                <div class="alert alert-warning" role="alert">
                                    <?php echo $_GET['error']; ?>
                                </div>
                            <?php }
                            if (isset($_GET['success'])) { ?>
                                <div class="alert alert-success" role="alert">
                                    <?php echo $_GET['success']; ?>
                                </div>
                        <?php }
                        } ?>

                        <div class="form-group">
                            <label for="current-password">Senha Atual</label>
                            <div class="password-input-container">
                                <input type="password" id="current-password" name="current_password" class="form-control" required>
                                <i class="toggle-password bi bi-eye-slash" data-target="current-password"></i>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="new-password">Nova Senha</label>
                            <div class="password-input-container">
                                <input type="password" id="new-password" name="new_password" class="form-control" required>
                                <i class="toggle-password bi bi-eye-slash" data-target="new-password"></i>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="repeat-password">Repetir Nova Senha</label>
                            <div class="password-input-container">
                                <input type="password" id="repeat-password" name="confirm_password" class="form-control" required>
                                <i class="toggle-password bi bi-eye-slash" data-target="repeat-password"></i>
                            </div>
                        </div>
                        <div style="text-align: right; margin-top: 30px;">
                            <button type="button" class="btn btn-default" style="margin-right: 10px;" onclick="switchTab('info')">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Alterar Senha</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function confirmDelete() {
            if (confirm('Tem certeza que deseja excluir sua conta? Esta ação não pode ser desfeita.')) {
                // Cria um formulário temporário para enviar a requisição de exclusão
                const form = document.createElement('form');
                form.method = 'post';
                form.action = 'php/editar.php';

                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'delete_profile';
                input.value = '1';

                form.appendChild(input);
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Função para alternar entre abas
        function switchTab(tabId) {
            // Oculta todas as abas
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });

            // Mostra a aba selecionada
            document.getElementById(tabId).classList.add('active');

            // Atualiza o menu ativo
            document.querySelectorAll('.nav-menu a').forEach(link => {
                link.classList.remove('active');
                if (link.getAttribute('href') === '#' + tabId) {
                    link.classList.add('active');
                }
            });
        }

        // Configura os eventos de clique nos links do menu
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.nav-menu a').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const tabId = this.getAttribute('href').substring(1);
                    switchTab(tabId);
                });
            });
        });

        // Mostrar/Ocultar senha
        document.querySelectorAll('.toggle-password').forEach(icon => {
            icon.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                const passwordInput = document.getElementById(targetId);
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);

                // Alterna o ícone
                this.classList.toggle('bi-eye-slash');
                this.classList.toggle('bi-eye');
            });
        });


        // Salva a aba atual no localStorage antes de recarregar
        window.addEventListener('beforeunload', () => {
            const activeTab = document.querySelector('.tab-content.active').id;
            localStorage.setItem('activeTab', activeTab);
        });

        // Restaura a aba salva ao carregar a página
        document.addEventListener('DOMContentLoaded', () => {
            const savedTab = localStorage.getItem('activeTab');
            if (savedTab) {
                switchTab(savedTab);
            }
        });

        function switchTab(tabId) {
            // Oculta todas as abas
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });

            // Mostra a aba selecionada
            document.getElementById(tabId).classList.add('active');

            // Atualiza o menu ativo
            document.querySelectorAll('.nav-menu a').forEach(link => {
                link.classList.remove('active');
                if (link.getAttribute('href') === '#' + tabId) {
                    link.classList.add('active');
                }
            });

            // Atualiza a URL sem recarregar a página (opcional)
            history.pushState(null, null, `?tab=${tabId}`);
        }

        // Verifica a URL ao carregar a página
        document.addEventListener('DOMContentLoaded', () => {
            const urlParams = new URLSearchParams(window.location.search);
            const urlTab = urlParams.get('tab');
            const savedTab = localStorage.getItem('activeTab');

            // Prioriza a aba da URL, se existir
            if (urlTab && ['info', 'change-password'].includes(urlTab)) {
                switchTab(urlTab);
            } else if (savedTab) {
                switchTab(savedTab);
            }
        });
    </script>
</body>

</html>