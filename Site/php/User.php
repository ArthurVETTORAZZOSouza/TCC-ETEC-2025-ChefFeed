<?php 



function getUserById($id, $conn) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function deleteUserById($id, $conn, $pp_path = null) {
    // Remove a foto de perfil se existir
    if ($pp_path && file_exists($pp_path)) {
        unlink($pp_path);
    }
    
    // Prepara e executa a query de exclusão
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    return $stmt->execute([$id]);
}

?>