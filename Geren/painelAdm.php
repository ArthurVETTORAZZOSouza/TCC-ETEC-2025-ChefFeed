<?php
session_name("admin_session");
session_start();


// Verifica se o admin está logado
if (!isset($_SESSION['admin_id'])) {
    header("Location: loginAdm.php");
    exit;
}

// Recupera dados da sessão do admin
$adminId = $_SESSION['admin_id'];
$adminName = $_SESSION['admin_name'] ?? 'Administrador';
$adminEmail = $_SESSION['admin_email'] ?? '';

try {
    // Conexão com o banco de dados
    $pdo = new PDO("mysql:host=localhost;dbname=cheffeed;charset=utf8mb4", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Busca informações do admin logado
    $stmt = $pdo->prepare("SELECT * FROM adm WHERE id = ?");
    $stmt->execute([$adminId]);
    $adminData = $stmt->fetch(PDO::FETCH_ASSOC);

    // Busca todos os usuários para as abas e dashboard
    $stmt = $pdo->query("SELECT * FROM users ORDER BY id DESC");
    $ultimosUsuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Busca todas as denúncias com nome do usuário (se existir)
    $stmt = $pdo->query("
        SELECT reports.*, users.username 
        FROM reports 
        LEFT JOIN users ON reports.user_id = users.id 
        ORDER BY reports.id DESC
    ");
    $denunciasRecentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Busca todos os posts com nome do autor
    $stmt = $pdo->query("
        SELECT posts.*, users.username 
        FROM posts 
        LEFT JOIN users ON posts.user_id = users.id 
        ORDER BY posts.id DESC
    ");
    $ultimosPosts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Contadores para o dashboard
    $totalUsuarios = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $totalDenuncias = $pdo->query("SELECT COUNT(*) FROM reports")->fetchColumn();
    $totalPosts = $pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
} catch (PDOException $e) {
    die("Erro na conexão: " . $e->getMessage());
}

// Atualização de dados do admin (nome, email, senha)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_admin'])) {
    $novoNome = isset($_POST['name']) ? trim($_POST['name']) : $adminData['name'];
    $novoEmail = isset($_POST['email']) ? trim($_POST['email']) : $adminData['email'];
    $senhaAtual = $_POST['current_password'] ?? '';
    $novaSenha = $_POST['new_password'] ?? '';
    $confirmaSenha = $_POST['confirm_password'] ?? '';

    try {
        // Atualiza nome/email se mudou
        if ($novoNome !== $adminData['name'] || $novoEmail !== $adminData['email']) {
            $stmt = $pdo->prepare("UPDATE adm SET name = ?, email = ? WHERE id = ?");
            $stmt->execute([$novoNome, $novoEmail, $adminId]);
            $msg = "Perfil atualizado com sucesso!";
            $adminData['name'] = $novoNome;
            $adminData['email'] = $novoEmail;
        }

        // Atualiza senha se solicitado
        if (!empty($novaSenha)) {
            if ($novaSenha !== $confirmaSenha) {
                $msg = "As senhas não coincidem!";
            } else {
                // Busca a senha atual do banco
                $stmt = $pdo->prepare("SELECT password FROM adm WHERE id = ?");
                $stmt->execute([$adminId]);
                $hash = $stmt->fetchColumn();

                // Permite login tanto por hash quanto por texto puro (apenas para a primeira troca)
                $senhaCorreta = false;
                if ($hash) {
                    if (password_verify($senhaAtual, $hash)) {
                        $senhaCorreta = true;
                    } elseif ($senhaAtual === $hash) {
                        // Atualiza para hash na primeira troca
                        $senhaCorreta = true;
                    }
                }

                if (!$senhaCorreta) {
                    $msg = "Senha atual incorreta!";
                } else {
                    $novoHash = password_hash($novaSenha, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE adm SET password = ? WHERE id = ?");
                    $stmt->execute([$novoHash, $adminId]);
                    $msg = "Senha atualizada com sucesso!";
                }
            }
        }
    } catch (PDOException $e) {
        $msg = "Erro ao atualizar perfil: " . $e->getMessage();
    }
}

// Exclusão da conta do admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_admin'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM adm WHERE id = ?");
        $stmt->execute([$adminId]);
        session_destroy();
        header("Location: loginAdm.php");
        exit;
    } catch (PDOException $e) {
        $msg = "Erro ao excluir conta: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Painel Admin</title>
    <!-- Font Awesome para ícones -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- CSS do painel -->
    <link rel="stylesheet" href="css/painelAdm.css">
    <link rel="shortcut icon" href="img/chapeu-de-chef.png">
</head>
<body>
    <!-- Cabeçalho do painel -->
    <header class="admin-header">
        <div class="logo-container">
            <img src="img/chapeu-de-chef.png" alt="Cheffeed" class="logo-icon">
            <span class="logo">Chef Feed admin</span>
        </div>
        <nav class="admin-nav">
            <a href="#" class="nav-link active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <button class="theme-toggle" id="theme-toggle"><i class="fas fa-moon"></i></button>
            <a href="logoutAdm.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </nav>
    </header>

    <div class="admin-container">
        <!-- Menu lateral -->
        <aside class="admin-sidebar">
            <h3 class="sidebar-title"><i class="fas fa-utensils"></i> Menu Admin</h3>
            <ul class="sidebar-menu">
                <li class="menu-item"><a href="#" class="menu-link active" data-target="dashboard-section"><i class="fas fa-tachometer-alt menu-icon"></i> Dashboard</a></li>
                <li class="menu-item"><a href="#" class="menu-link" data-target="usuarios-section"><i class="fas fa-users menu-icon"></i> Usuários</a></li>
                <li class="menu-item"><a href="#" class="menu-link" data-target="denuncias-section"><i class="fas fa-flag menu-icon"></i> Denúncias</a></li>
                <li class="menu-item"><a href="#" class="menu-link" data-target="posts-section"><i class="fas fa-utensils menu-icon"></i> Posts</a></li>
                <li class="menu-item"><a href="#" class="menu-link" data-target="admin-profile-section"><i class="fas fa-user-shield menu-icon"></i> Meu Perfil</a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <!-- Saudação -->
            <h2 class="panel-title"><i class="fas fa-tachometer-alt"></i> Bem-vindo, <?= htmlspecialchars($adminName) ?>!</h2>

            <!-- Estatísticas do Dashboard -->
            <div class="stats-container" id="dashboard-stats">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-title">Total de Usuários</div>
                    <div class="stat-value" id="total-usuarios"><?= $totalUsuarios ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-flag"></i></div>
                    <div class="stat-title">Denúncias</div>
                    <div class="stat-value" id="total-denuncias"><?= $totalDenuncias ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-utensils"></i></div>
                    <div class="stat-title">Posts</div>
                    <div class="stat-value" id="total-posts"><?= $totalPosts ?></div>
                </div>
            </div>

            <!-- Aba de edição/exclusão do admin -->
            <div class="section" id="admin-profile-section" style="display:none;">
                <div class="section-header">
                    <h3 class="section-title"><i class="fas fa-user-cog"></i> Meu Perfil</h3>
                </div>
                <div class="section-content">
                    <?php if (!empty($msg)): ?>
                        <div class="message"><?= htmlspecialchars($msg) ?></div>
                    <?php endif; ?>
                    <form id="admin-profile-form" method="post">
                        <input type="hidden" name="id" value="<?= $adminId ?>">
                        <div class="form-group">
                            <label for="name">Nome:</label>
                            <input type="text" id="name" name="name" value="<?= htmlspecialchars($adminData['name'] ?? $adminName) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">E-mail:</label>
                            <input type="email" id="email" name="email" value="<?= htmlspecialchars($adminData['email'] ?? $adminEmail) ?>" required>
                        </div>
                        <!-- Campos de senha com botão de visualização -->
                        <div class="form-group">
                            <label for="current_password">Senha Atual (para alterar senha):</label>
                            <div style="display:flex;align-items:center;">
                                <input type="password" id="current_password" name="current_password" style="flex:1;">
                                <button type="button" class="toggle-password" data-target="current_password" tabindex="-1" style="margin-left:8px;">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="new_password">Nova Senha:</label>
                            <div style="display:flex;align-items:center;">
                                <input type="password" id="new_password" name="new_password" style="flex:1;">
                                <button type="button" class="toggle-password" data-target="new_password" tabindex="-1" style="margin-left:8px;">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirmar Nova Senha:</label>
                            <div style="display:flex;align-items:center;">
                                <input type="password" id="confirm_password" name="confirm_password" style="flex:1;">
                                <button type="button" class="toggle-password" data-target="confirm_password" tabindex="-1" style="margin-left:8px;">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="form-actions" style="margin-top:16px;">
                            <button type="submit" name="update_admin" class="btn btn-primary"><i class="fas fa-save"></i> Salvar Alterações</button>
                        </div>
                    </form>
                    <!-- Zona de perigo para exclusão da conta -->
                    <div class="danger-zone" style="margin-top:32px;">
                        <h4><i class="fas fa-exclamation-triangle"></i> Zona de Perigo</h4>
                        <p>Esta ação é irreversível. Ao excluir sua conta, todos os seus dados serão permanentemente removidos.</p>
                        <form id="delete-account-form" method="post" onsubmit="return confirm('Tem certeza que deseja excluir sua conta? Esta ação não pode ser desfeita!');">
                            <input type="hidden" name="delete_admin" value="1">
                            <button type="submit" class="btn btn-danger"><i class="fas fa-trash"></i> Excluir Minha Conta</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Dashboard: mostra apenas os 3 últimos de cada -->
            <div class="section" id="dashboard-section">
                <div class="section-header">
                    <h3 class="section-title"><i class="fas fa-tachometer-alt"></i> Dashboard</h3>
                </div>
                <div class="section-content">
                    <!-- Resumo de Usuários -->
                    <h4>Últimos Usuários</h4>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Usuário</th>
                                <th>Email</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach (array_slice($ultimosUsuarios, 0, 3) as $u): ?>
                            <tr>
                                <td><?= $u['id'] ?></td>
                                <td><?= htmlspecialchars($u['username']) ?></td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td class="acoes">
                                    <a href="editarUsuario.php?id=<?= $u['id'] ?>" class="btn btn-primary btn-sm"><i class="fas fa-edit"></i> Editar</a>
                                    <form method="post" action="removerUsuario.php" style="display:inline;" onsubmit="return confirm('Deseja excluir este usuário?');">
                                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                        <button class="btn btn-secondary btn-sm"><i class="fas fa-trash"></i> Excluir</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- Resumo de Denúncias -->
                    <h4 style="margin-top:24px;">Denúncias Recentes</h4>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Post ID</th>
                                <th>Motivo</th>
                                <th>Denunciante</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach (array_slice($denunciasRecentes, 0, 3) as $d): ?>
                            <tr>
                                <td>#<?= $d['id'] ?></td>
                                <td><?= $d['post_id'] ?></td>
                                <td><?= htmlspecialchars($d['reason']) ?></td>
                                <td><?= htmlspecialchars($d['username'] ?? 'Usuário removido') ?></td>
                                <td class="acoes">
                                    <a href="editarDenuncia.php?id=<?= $d['id'] ?>" class="btn btn-primary btn-sm"><i class="fas fa-edit"></i> Editar</a>
                                    <form method="post" action="removerDenuncia.php" style="display:inline;" onsubmit="return confirm('Deseja remover esta denúncia?');">
                                        <input type="hidden" name="id" value="<?= $d['id'] ?>">
                                        <button class="btn btn-secondary btn-sm"><i class="fas fa-trash"></i> Excluir</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- Resumo de Posts -->
                    <h4 style="margin-top:24px;">Últimos Posts</h4>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Título</th>
                                <th>Autor</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach (array_slice($ultimosPosts, 0, 3) as $p): ?>
                            <tr>
                                <td><?= $p['id'] ?></td>
                                <td><?= htmlspecialchars($p['title']) ?></td>
                                <td><?= htmlspecialchars($p['username']) ?></td>
                                <td class="acoes">
                                    <a href="editarPost.php?id=<?= $p['id'] ?>" class="btn btn-primary btn-sm"><i class="fas fa-edit"></i> Editar</a>
                                    <form method="post" action="removerPost.php" style="display:inline;" onsubmit="return confirm('Deseja excluir este post?');">
                                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                        <button class="btn btn-secondary btn-sm"><i class="fas fa-trash"></i> Excluir</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Aba completa de Usuários -->
            <div class="section" id="usuarios-section" style="display:none;">
                <div class="section-header">
                    <h3 class="section-title"><i class="fas fa-users"></i> Últimos Usuários</h3>
                    <div class="section-actions">
                        <input type="text" placeholder="Filtrar" onkeyup="filterTable(this, 'usuarios-table')">
                    </div>
                </div>
                <div class="data-table-container">
                    <table class="data-table" id="usuarios-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Usuário</th>
                                <th>Email</th>
                                <th>Nascimento</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($ultimosUsuarios as $u): ?>
                            <tr>
                                <td><?= $u['id'] ?></td>
                                <td><?= htmlspecialchars($u['username']) ?></td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td><?= date('d/m/Y', strtotime($u['nasc'])) ?></td>
                                <td>
                                    <a href="editarUsuario.php?id=<?= $u['id'] ?>" class="btn btn-primary btn-sm"><i class="fas fa-edit"></i> Editar</a>
                                    <form method="post" action="removerUsuario.php" style="display:inline;" onsubmit="return confirm('Deseja excluir este usuário?');">
                                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                        <button class="btn btn-secondary btn-sm"><i class="fas fa-trash"></i> Excluir</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Aba completa de Denúncias -->
            <div class="section" id="denuncias-section" style="display:none;">
                <div class="section-header">
                    <h3 class="section-title"><i class="fas fa-flag"></i> Denúncias Recentes</h3>
                    <div class="section-actions">
                        <input type="text" placeholder="Filtrar" onkeyup="filterTable(this, 'denuncias-table')">
                    </div>
                </div>
                <div class="data-table-container">
                    <table class="data-table" id="denuncias-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Post ID</th>
                                <th>Motivo</th>
                                <th>Denunciante</th>
                                <th>Data</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($denunciasRecentes as $d): ?>
                            <tr>
                                <td>#<?= $d['id'] ?></td>
                                <td><?= $d['post_id'] ?></td>
                                <td><?= htmlspecialchars($d['reason']) ?></td>
                                <td><?= htmlspecialchars($d['username'] ?? 'Usuário removido') ?></td>
                                <td><?= date('d/m/Y', strtotime($d['created_at'])) ?></td>
                                <td>
                                    <a href="editarDenuncia.php?id=<?= $d['id'] ?>" class="btn btn-primary btn-sm"><i class="fas fa-edit"></i> Editar</a>
                                    <form method="post" action="removerDenuncia.php" style="display:inline;" onsubmit="return confirm('Deseja remover esta denúncia?');">
                                        <input type="hidden" name="id" value="<?= $d['id'] ?>">
                                        <button class="btn btn-secondary btn-sm"><i class="fas fa-trash"></i> Excluir</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Aba completa de Posts -->
            <div class="section" id="posts-section" style="display:none;">
                <div class="section-header">
                    <h3 class="section-title"><i class="fas fa-utensils"></i> Últimos Posts</h3>
                    <div class="section-actions">
                        <input type="text" placeholder="Filtrar" onkeyup="filterTable(this, 'posts-table')">
                    </div>
                </div>
                <div class="data-table-container">
                    <table class="data-table" id="posts-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Título</th>
                                <th>Autor</th>
                                <th>Data</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($ultimosPosts as $p): ?>
                            <tr>
                                <td><?= $p['id'] ?></td>
                                <td><?= htmlspecialchars($p['title']) ?></td>
                                <td><?= htmlspecialchars($p['username']) ?></td>
                                <td><?= date('d/m/Y', strtotime($p['created_at'])) ?></td>
                                <td>
                                    <a href="editarPost.php?id=<?= $p['id'] ?>" class="btn btn-primary btn-sm"><i class="fas fa-edit"></i> Editar</a>
                                    <form method="post" action="removerPost.php" style="display:inline;" onsubmit="return confirm('Deseja excluir este post?');">
                                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                        <button class="btn btn-secondary btn-sm"><i class="fas fa-trash"></i> Excluir</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Scripts do painel -->
    <script src="js/painelAdm.js"></script>
    <script>
document.addEventListener('DOMContentLoaded', function() {
    // Validação do formulário de perfil
    const profileForm = document.getElementById('admin-profile-form');
    if (profileForm) {
        profileForm.addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('As senhas não coincidem!');
                return false;
            }
            if (newPassword && !document.getElementById('current_password').value) {
                e.preventDefault();
                alert('Por favor, informe sua senha atual para alterar a senha.');
                return false;
            }
        });
    }

    // Visualizar/ocultar senha
    document.querySelectorAll('.toggle-password').forEach(btn => {
        btn.addEventListener('click', function() {
            const target = document.getElementById(this.dataset.target);
            if (target.type === "password") {
                target.type = "text";
                this.querySelector('i').classList.remove('fa-eye');
                this.querySelector('i').classList.add('fa-eye-slash');
            } else {
                target.type = "password";
                this.querySelector('i').classList.remove('fa-eye-slash');
                this.querySelector('i').classList.add('fa-eye');
            }
        });
    });

    // Atualização automática dos contadores do dashboard
   // Atualiza a cada 1 segundos
});
fetch('dashboardStats.php', {
    method: 'GET',
    credentials: 'include' // Importante para manter a sessão
})

</script>
</body>
</html>
