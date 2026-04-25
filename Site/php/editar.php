<?php  
session_start();

if (isset($_SESSION['id']) && isset($_SESSION['fname'])) {
    include "../../db_conn.php";

    $id = $_SESSION['id'];

    // Função de deletar usuário
    if (isset($_POST['delete_profile'])) {
        $old_pp = $_POST['old_pp'];
        
        // Deletar a foto de perfil se não for a padrão
        if (!empty($old_pp)) {
            $pp_path = "../upload/$old_pp";
            if (file_exists($pp_path)) {
                unlink($pp_path);
            }
        }
        
        // Deletar o usuário do banco de dados
        $sql = "DELETE FROM users WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$id]);
        
        // Destruir a sessão e redirecionar
        session_unset();
        session_destroy();
        header("Location: ../login.php?success=Seu perfil foi excluído com sucesso");
        exit;
    }

    // Remoção de foto de perfil
    if (isset($_POST['remove_pp'])) {
        // Atualizar o campo `pp` no banco de dados para NULL
        $sql = "UPDATE users SET pp = NULL WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$id]);

        // Deletar a foto antiga, se existir
        if (isset($_POST['old_pp']) && !empty($_POST['old_pp'])) {
            $old_pp_path = "../upload/" . $_POST['old_pp'];
            if (file_exists($old_pp_path)) {
                unlink($old_pp_path);
            }
        }

        // Redirecionar com mensagem de sucesso
        header("Location: ../edit.php?success=Foto de perfil removida com sucesso");
        exit;
    }

    // Atualização de dados do usuário
    if (isset($_POST['fname']) && isset($_POST['uname'])) {
        $fname = trim($_POST['fname']);
        $uname = trim($_POST['uname']);
        $old_pp = isset($_POST['old_pp']) ? $_POST['old_pp'] : '';

        if (empty($fname)) {
            $em = "Nome é necessário";
            header("Location: ../edit.php?error=$em");
            exit;
        } elseif (empty($uname)) {
            $em = "Nome de usuário é necessário";
            header("Location: ../edit.php?error=$em");
            exit;
        } else {
            if (isset($_FILES['pp']['name']) && !empty($_FILES['pp']['name'])) {
                $img_name = $_FILES['pp']['name'];
                $tmp_name = $_FILES['pp']['tmp_name'];
                $error = $_FILES['pp']['error'];

                if ($error === 0) {
                    $img_ex = pathinfo($img_name, PATHINFO_EXTENSION);
                    $img_ex_to_lc = strtolower($img_ex);

                    $allowed_exs = array('jpg', 'jpeg', 'png');
                    if (in_array($img_ex_to_lc, $allowed_exs)) {
                        $new_img_name = uniqid($uname, true) . '.' . $img_ex_to_lc;
                        $img_upload_path = "../../upload/" . $new_img_name;

                        if (!is_dir("../../upload/")) {
                            mkdir("../../upload/", 0755, true);
                        }

                        if (move_uploaded_file($tmp_name, $img_upload_path)) {
                            if (!empty($old_pp)) {
                                $old_pp_path = "../upload/$old_pp";
                                if (file_exists($old_pp_path)) {
                                    unlink($old_pp_path);
                                }
                            }

                            $sql = "UPDATE users 
                                    SET fname=?, username=?, pp=?
                                    WHERE id=?";
                            $stmt = $conn->prepare($sql);
                            $stmt->execute([$fname, $uname, $new_img_name, $id]);

                            header("Location: ../edit.php?success=Sua conta foi atualizada com sucesso");
                            exit;
                        } else {
                            $em = "Erro ao mover o arquivo de upload.";
                            header("Location: ../edit.php?error=$em");
                            exit;
                        }
                    } else {
                        $em = "Você não pode enviar arquivos deste tipo";
                        header("Location: ../edit.php?error=$em");
                        exit;
                    }
                } else {
                    $em = "Ocorreu um erro desconhecido!";
                    header("Location: ../edit.php?error=$em");
                    exit;
                }
            } else {
                $sql = "UPDATE users 
                        SET fname=?, username=?
                        WHERE id=?";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$fname, $uname, $id]);

                header("Location: ../edit.php?success=Sua conta foi atualizada com sucesso");
                exit;
            }
        }
    }

    // Atualização da bio do usuário
    if (isset($_POST['bio'])) {
        $bio = trim($_POST['bio'] ?? '');

        $sql = "UPDATE users SET fname=?, username=?, bio=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $_POST['fname'],
            $_POST['uname'],
            $bio,
            $_SESSION['id']
        ]);

        header("Location: ../edit.php?success=Sua bio foi atualizada com sucesso");
        exit;
    }

    // Caso nenhuma ação seja realizada
    header("Location: ../edit.php?error=Nenhuma ação foi realizada");
    exit;
} else {
    header("Location: ../login.php");
    exit;
}