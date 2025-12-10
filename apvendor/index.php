<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: https://americanpolling.org/apvendor/login.php");
    exit();
}
require 'db.php';
$result = $conn->query("SELECT * FROM redirects");
?>
<!DOCTYPE html>
<html>

<head>
    <title>Redirect Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>

<body>
    <div class="container mt-4">
        <!-- Navigation bar with logout button -->
        <nav class="navbar navbar-light bg-light mb-4" style="border-radius: 8px;">
            <span class="navbar-brand ml-2 mb-0 h1" style="margin-left: 4px;">Redirect Management</span>
            <a href="logout.php" class="btn btn-danger" style="margin-right: 4px;">Logout</a>
        </nav>

        <a href="add_edit.php" class="btn btn-primary mb-3">Add Redirect</a>

        <div class="table-responsive">
            <table class="table table-striped table-hover table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Url Endpoint</th>
                        <th>Time Delay</th>
                        <th>URL</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result && $result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= $row['id'] ?></td>
                                <td><?= htmlspecialchars($row['name']) ?></td>
                                <td><?= $row['time_delay'] ?> sec</td>
                                <td>
                                    <a href="https://americanpolling.org/apvendor/apvendor.php?vid=<?= htmlspecialchars($row['name']) ?>" target="_blank">
                                        https://americanpolling.org/apvendor/apvendor.php?vid=<?= htmlspecialchars($row['name']) ?>
                                    </a>
                                </td>
                                <td><?= ucfirst(htmlspecialchars($row['status'])) ?></td>
                                <td>
                                    <a href="add_edit.php?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <a href="delete.php?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete <?= htmlspecialchars($row['name']) ?>?')">Delete</a>
                                    <a href="toggle_status.php?id=<?= $row['id'] ?>" class="btn btn-secondary btn-sm">Active/Inactive</a>
                                </td>
                            </tr>
                        <?php endwhile;
                    } else { ?>
                        <tr>
                            <td colspan="6" class="text-center">No records found</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</body>

</html>
