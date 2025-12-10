<?php
session_start();
session_destroy();
header("Location: https://americanpolling.org/apvendor/login.php");
exit();
?>
