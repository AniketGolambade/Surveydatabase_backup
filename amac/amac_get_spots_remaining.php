<?php
// Database connection
$conn = new mysqli("localhost", "polling_amac_DataSubmit", "Kttf6G&m@GWVYvsX8s19", "polling_amac_DataSubmit");

if ($conn->connect_error) {
    die("DB Error: " . $conn->connect_error);
}

// Count today's submissions
$today = date('Y-m-d');
$sql = "SELECT COUNT(*) as total FROM form_submissions WHERE DATE(submitted_at) = ?";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: " . $conn->error); // 💥 This line will help you debug the SQL
}

$stmt->bind_param("s", $today);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

$submittedToday = (int)$row['total'];
$totalSpots = 1000;
$remaining = max($totalSpots - $submittedToday, 0);

echo json_encode(['remaining' => $remaining]);
?>
