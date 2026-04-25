<?php
session_start();

// Configuração do banco de dados
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'cheffeed';

// Conexão com MySQLi
$mysqli = new mysqli($host, $user, $password, $database);

if ($mysqli->connect_error) {
    die("Erro de conexão: " . $mysqli->connect_error);
}

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email']) && !isset($_POST['codigo'])) {
    $email = $mysqli->real_escape_string($_POST['email']);
    $sql = "SELECT id FROM users WHERE email = '$email'";
    $result = $mysqli->query($sql);

    if ($result->num_rows === 0) {
        $erro = "Email não cadastrado no sistema";
    } else {
        $user_id = $result->fetch_assoc()['id'];
        $codigo = rand(100000, 999999);
        $expira = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        $mysqli->query("INSERT INTO password_resets (user_id, token, expires_at) VALUES ($user_id, '$codigo', '$expira')");

        // Envie o código por e-mail
        if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
            $sucesso = "CÓDIGO DE VERIFICAÇÃO (apenas para testes): $codigo";
        } else {
            mail($email, "Código de verificação Chef Feed", "Seu código de verificação é: $codigo");
            $sucesso = "Um código foi enviado para seu e-mail.";
        }
        $_SESSION['reset_user_id'] = $user_id;
        $_SESSION['reset_email'] = $email;
        $_SESSION['aguardando_codigo'] = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['codigo'])) {
    $codigo = $mysqli->real_escape_string($_POST['codigo']);
    $user_id = $_SESSION['reset_user_id'] ?? 0;

    $sql = "SELECT * FROM password_resets WHERE user_id = $user_id AND token = '$codigo' AND expires_at > NOW() AND used = 0 ORDER BY id DESC LIMIT 1";
    $res = $mysqli->query($sql);

    if ($res && $res->num_rows > 0) {
        // Permite redefinir a senha
        $nova_senha = substr(md5(uniqid(rand(), true)), 0, 8);
        $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
        $update_sql = "UPDATE users SET password = '$senha_hash' WHERE id = $user_id";
        $mysqli->query($update_sql);
        $mysqli->query("UPDATE password_resets SET used = 1 WHERE user_id = $user_id AND token = '$codigo'");

        unset($_SESSION['reset_user_id'], $_SESSION['reset_email'], $_SESSION['aguardando_codigo']);

        if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
            $sucesso = "SENHA TEMPORÁRIA: $nova_senha";
        } else {
            mail($_SESSION['reset_email'], "Nova senha Chef Feed", "Sua nova senha temporária é: $nova_senha");
            $sucesso = "Nova senha enviada para seu e-mail.";
        }
    } else {
        $erro = "Código inválido ou expirado.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Senha - Chef Feed</title>
    <link rel="stylesheet" href="css/recuperar.css">
    <link rel="shortcut icon" href="imgf/chapeu-de-chef.png">
</head>

<body>
    <div class="container">
        <div class="card">

            <div class="icon-container">
                <svg aria-label="Problemas para entrar?" class="x1lliihq x1n2onr6 x5n08af" fill="currentColor"
                    height="96" role="img" viewBox="0 0 96 96" width="96">
                    <title>Problemas para entrar?</title>
                    <circle cx="48" cy="48" fill="none" r="47" stroke="currentColor" stroke-linecap="round"
                        stroke-linejoin="round" stroke-width="2"></circle>
                    <path
                        d="M60.931 70.001H35.065a5.036 5.036 0 0 1-5.068-5.004V46.005A5.036 5.036 0 0 1 35.065 41H60.93a5.035 5.035 0 0 1 5.066 5.004v18.992A5.035 5.035 0 0 1 60.93 70ZM37.999 39.996v-6.998a10 10 0 0 1 20 0v6.998"
                        fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="2"></path>
                </svg>
            </div>    
                <h2>Recuperar Senha</h2>

                <p>Digite seu E-mail para receber a senha temporaria</p>
                <p>você poderá alterar sua senha mais tarde</p>

                <?php if (!empty($erro)): ?>
                    <div class="error"><?php echo htmlspecialchars($erro); ?></div>
                <?php endif; ?>

                <?php if (!empty($sucesso)): ?>
                    <div class="success"><?php echo htmlspecialchars($sucesso); ?></div>
                <?php endif; ?>

                <?php if (empty($_SESSION['aguardando_codigo'])): ?>
                    <!-- Formulário para informar o e-mail -->
                    <form method="POST">
                        <div class="form-group">
                            <input type="email" name="email" placeholder="Digite seu E-mail cadastrado" required>
                        </div>
                        <button type="submit">Enviar Código</button>
                    </form>
                <?php else: ?>
                    <!-- Formulário para digitar o código recebido -->
                    <form method="POST">
                        <div class="form-group">
                            <input type="text" name="codigo" placeholder="Digite o código recebido" required maxlength="6">
                        </div>
                        <button type="submit">Verificar Código</button>
                    </form>
                <?php endif; ?>

                <div class="login-link">
                    <a href="login.php">Voltar para o Login</a>
                </div>
            </div>
        </div>
</body>

</html>