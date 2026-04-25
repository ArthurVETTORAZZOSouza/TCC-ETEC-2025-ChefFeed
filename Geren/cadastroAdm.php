<?php
session_start();

// Conexão com o banco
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
    die("Erro ao conectar: " . $e->getMessage());
}

$erro = "";
$mensagem = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nome = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['password'] ?? '');
    $nasc = $_POST['nasc'] ?? '';

    if (!$nome || !$email || !$senha || !$nasc) {
        $erro = "Preencha todos os campos.";
    } else {
        // Verifica se já existe o e-mail
        $stmt = $pdo->prepare("SELECT id FROM adm WHERE email = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $erro = "E-mail já cadastrado.";
        } else {
            // Sempre use hash de senha para segurança
            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

            $insert = $pdo->prepare("INSERT INTO adm (name, password, nasc, email) VALUES (:name, :password, :nasc, :email)");
            $insert->bindParam(':name', $nome);
            $insert->bindParam(':password', $senhaHash);
            $insert->bindParam(':nasc', $nasc);
            $insert->bindParam(':email', $email);

            if ($insert->execute()) {
                echo "<script>alert('Cadastro realizado com sucesso!'); window.location.href = 'loginAdm.php';</script>";
                exit;
            } else {
                $erro = "Erro ao cadastrar. Tente novamente.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Cadastro de Administrador | ChefFeed</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css/cadastroAdm.css">
    <link rel="shortcut icon" href="img/chapeu-de-chef.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <a href="loginAdm.php" class="back-link"><i class="fas fa-arrow-left"></i> Voltar</a>
        <img src="img/chapeu-de-chef.png" alt="ChefFeed" class="logo-cadastro">
        <h2>Cadastro de Administrador</h2>

        <?php if ($erro): ?>
            <div class="message error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($erro); ?></div>
        <?php elseif ($mensagem): ?>
            <div class="message success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($mensagem); ?></div>
        <?php endif; ?>

        <form method="POST" action="" autocomplete="off">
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

            <label for="nasc">Data de Nascimento:</label>
            <input type="date" id="nasc" name="nasc" required value="<?php echo isset($_POST['nasc']) ? htmlspecialchars($_POST['nasc']) : ''; ?>">

            <button type="submit"><i class="fas fa-user-plus"></i> Cadastrar</button>
            <a href="loginAdm.php" class="btn"><i class="fas fa-sign-in-alt"></i> Login</a>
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