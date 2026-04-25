<?php
session_start();
unset($_SESSION['admin_id']); // para admin
header("Location: loginAdm.php");
exit;
