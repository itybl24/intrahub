<?php
require_once 'includes/auth.php';

$auth = new Auth();
$auth->logout();

header('Location: /intrahub/index.php');
exit();
?>