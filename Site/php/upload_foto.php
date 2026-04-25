<?php 
if(isset($_POST['user_id']) && isset($_FILES['pp'])) {
    include __DIR__ . '../../db_conn.php';  // Volta dois diretórios (php -> Site -> Proj_TCC)
    
    $user_id = $_POST['user_id'];
    
    if (isset($_FILES['pp']['name']) && !empty($_FILES['pp']['name'])) {
        $img_name = $_FILES['pp']['name'];
        $tmp_name = $_FILES['pp']['tmp_name'];
        $error = $_FILES['pp']['error'];
        
        if($error === 0) {
            $img_ex = pathinfo($img_name, PATHINFO_EXTENSION);
            $img_ex_to_lc = strtolower($img_ex);

            $allowed_exs = array('jpg', 'jpeg', 'png');
            if(in_array($img_ex_to_lc, $allowed_exs)) {
                // Get username for the file name
                $sql = "SELECT username FROM users WHERE id=?";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
                
                $new_img_name = uniqid($user['username'], true).'.'.$img_ex_to_lc;
                $img_upload_path = '../upload/'.$new_img_name;
                move_uploaded_file($tmp_name, $img_upload_path);

                // Update user record with profile picture
                $sql = "UPDATE users SET pp=? WHERE id=?";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$new_img_name, $user_id]);

                header("Location: ../login.php?success=Foto de perfil adicionada com sucesso");
                exit;
            } else {
                header("Location: ../selecionar_foto.php?user_id=$user_id&error=Você só pode enviar arquivos do tipo jpg, jpeg ou png");
                exit;
            }
        } else {
            header("Location: ../selecionar_foto.php?user_id=$user_id&error=Ocorreu um erro ao enviar a imagem");
            exit;
        }
    } else {
        header("Location: ../selecionar_foto.php?user_id=$user_id&error=Por favor, selecione uma imagem");
        exit;
    }
} else {
    header("Location: ../cadastro.php?error=Erro");
    exit;
}