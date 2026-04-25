<?php
session_start();
session_unset();
unset($_SESSION['id']); // para usuários
header("Location: login.php");
exit();
?>