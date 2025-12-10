<?php
date_default_timezone_set('America/New_York');

$conn = new mysqli("localhost", "polling_amac_DataSubmit", "Kttf6G&m@GWVYvsX8s19", "polling_amac_DataSubmit");
if ($conn->connect_error) {
    die("DB Error: " . $conn->connect_error);
}

$sql = "SELECT first_name, state, submitted_at 
        FROM form_submissions 
        ORDER BY submitted_at DESC 
        LIMIT 1";

$result = $conn->query($sql);

if ($row = $result->fetch_assoc()) {
    echo json_encode([
        'name' => $row['first_name'],
        'state' => $row['state'],
        'time' => time() - strtotime($row['submitted_at']) // Time difference in seconds
    ]);
} else {
    echo json_encode(null);
}
?>
