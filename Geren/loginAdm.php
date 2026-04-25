<?php
session_name("admin_session");
session_start();


// Configurações de conexão
$host = 'localhost';
$dbname = 'cheffeed';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    error_log("Erro na conexão: " . $e->getMessage());
    die("Erro ao conectar ao banco de dados.");
}

$erro = '';
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['password'] ?? '';

    if ($username === '' || $email === '' || $senha === '') {
        $erro = "Preencha todos os campos.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM adm WHERE name = :name AND email = :email");
        $stmt->bindParam(':name', $username);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        $admin = $stmt->fetch();

        if ($admin) {
            // Permite login tanto por hash quanto por texto puro (apenas para a primeira vez)
            if (
                password_verify($senha, $admin['password']) ||
                $senha === $admin['password']
            ) {
                // Se logou usando texto puro, já atualiza para hash
                if ($senha === $admin['password']) {
                    $novoHash = password_hash($senha, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE adm SET password = ? WHERE id = ?");
                    $stmt->execute([$novoHash, $admin['id']]);
                }
                // Registra sessão com dados essenciais
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_email'] = $admin['email'];
                header("Location: painelAdm.php");
                exit;
            } else {
                $erro = "Senha incorreta.";
            }
        } else {
            $erro = "Administrador não encontrado.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Login Administrador | ChefFeed</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css/loginAdm.css">
    <link rel="shortcut icon" href="img/chapeu-de-chef.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <img src="img/chapeu-de-chef.png" alt="ChefFeed" class="logo-login">
        <h2>Login do Administrador</h2>
        <?php if (!empty($erro)): ?>
            <div class="error-message"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>
        <form method="POST" action="loginAdm.php" autocomplete="off">
            <label for="name">Nome:</label>
            <input type="text" id="name" name="name" required maxlength="255" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">

            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required maxlength="255" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">

            <label for="password">Senha:</label>
            <div class="input-group">
                <input type="password" id="password" name="password" required maxlength="255">
                <button type="button" class="toggle-password" tabindex="-1" aria-label="Mostrar/ocultar senha">
                    <i class="fas fa-eye"></i>
                </button>
            </div>

            <div class="button-group">
                <button type="submit"><i class="fas fa-sign-in-alt"></i> Entrar</button>
                <button type="button" onclick="window.location.href='cadastroAdm.php'"><i class="fas fa-user-plus"></i> Cadastrar</button>
            </div>
        </form>
    </div>
    <script>
    // Visualizar/ocultar senha
    document.querySelectorAll('.toggle-password').forEach(btn => {
        btn.addEventListener('click', function() {
            const input = document.getElementById('password');
            if (input.type === "password") {
                input.type = "text";
                this.querySelector('i').classList.remove('fa-eye');
                this.querySelector('i').classList.add('fa-eye-slash');
            } else {
                input.type = "password";
                this.querySelector('i').classList.remove('fa-eye-slash');
                this.querySelector('i').classList.add('fa-eye');
            }
        });
    });
    </script>
</body>
</html>