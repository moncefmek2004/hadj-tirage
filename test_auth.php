<?php
$mdp  = 'Admin@123';
$hash = password_hash($mdp, PASSWORD_BCRYPT, ['cost' => 12]);
echo $hash;
?>