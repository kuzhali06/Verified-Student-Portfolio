<?php
session_start();
session_destroy();
header("Location: tea_login.html");
exit();
?>
