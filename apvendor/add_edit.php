<?php
require 'db.php';
$id = $_GET['id'] ?? '';
$name = $url = $time_delay = '';
if ($id) {
    $res = $conn->query("SELECT * FROM redirects WHERE id=$id");
    $row = $res->fetch_assoc();
    $name = $row['name'];
    $url = $row['url'];
    $time_delay = $row['time_delay'];
}
if ($_POST) {
    $name = $_POST['name'];
    $url = $_POST['url'];
    $time_delay = $_POST['time_delay'];
    if ($id) {
        $conn->query("UPDATE redirects SET name='$name', url='$url', time_delay='$time_delay' WHERE id=$id");
    } else {
        $conn->query("INSERT INTO redirects (name, url, time_delay, status) VALUES ('$name', '$url', '$time_delay', 'active')");
    }
    header("Location: index.php");
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate rediect url</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <div class="container mt-5">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">Generate rediect url</h4>
            </div>
            <div class="card-body">
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">Url Endpoint:</label>
                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($name) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Redirect to url:</label>
                        <input type="url" name="url" class="form-control" value="<?= htmlspecialchars($url) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Rediect after sec (0 - 9 sec):</label>
                        <input type="number" name="time_delay" class="form-control" value="<?= htmlspecialchars($time_delay) ?>" required min="0" max="9" pattern="[0-9]" maxlength="1" required>
                    </div>
                    <button type="submit" class="btn btn-success">Save</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
