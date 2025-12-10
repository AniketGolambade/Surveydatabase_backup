<?php
$conn = new mysqli("localhost", "polling_apvendor", "polling_apvendor#", "polling_apvendor");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>