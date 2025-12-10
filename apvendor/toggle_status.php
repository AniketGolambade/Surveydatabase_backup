<?php
require 'db.php';
$id = $_GET['id'];
$conn->query("UPDATE redirects SET status = IF(status='active', 'inactive', 'active') WHERE id=$id");
header("Location: index.php");
?>