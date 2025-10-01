<?php
// Admin authentication is handled by the main client/login.php script 
// which checks the 'role' session variable.
header("Location: ../client/login.php"); 
exit();
?>