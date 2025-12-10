<?php
require 'db.php';
$id = $_GET['id'];
$conn->query("DELETE FROM redirects WHERE id=$id");
header("Location: index.php");
?>