<?php
require 'db.php';
$id = $_GET['id'] ?? 0;
$res = $conn->query("SELECT * FROM redirects WHERE id=$id AND status='active'");
if ($row = $res->fetch_assoc()) {
    header("Refresh: {$row['time_delay']}; URL={$row['url']}");
    exit;
} else {
    echo "Invalid or inactive redirect.";
}
?>