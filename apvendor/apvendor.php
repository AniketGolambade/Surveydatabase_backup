<?php
require 'db.php'; // Include database connection

// Get 'vid' parameter from URL
$vid = isset($_GET['vid']) ? $_GET['vid'] : '';

if ($vid) {
    // Fetch redirect URL from database based on 'vid'
    $stmt = $conn->prepare("SELECT * FROM redirects WHERE name = ? AND status = 'active'");
    $stmt->bind_param("s", $vid);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $redirectUrl = $row['url'];
        $delayInMilliseconds = $row['time_delay'] * 1000; // Convert minutes to milliseconds
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="us-ascii">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>American Polling</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="./image/favicon-ap" rel="icon" type="image/x-icon" />
    <style type="text/css">
        html {
            scrollbar-width: none;
            scrollbar-color: transparent transparent;
        }
        html::-webkit-scrollbar {
            width: 0px;
            height: 0px;
        }
        html::-webkit-scrollbar-thumb {
            background: transparent;
            border-radius: 0px;
        }
        html::-webkit-scrollbar-track {
            background: transparent;
        }
        .navbar {
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        footer {
            box-shadow: 0 -4px 8px rgba(0, 0, 0, 0.1);
            padding: 20px 0;
        }
        .ap-logo {
            height: 750px;
            position: relative;
        }
    </style>
</head>
<body>
    <?php if ($redirectUrl): ?>
     <script>
        // Execute as soon as page loads
        window.onload = function() {
            setTimeout(function() {
                window.location.href = "<?php echo $redirectUrl; ?>";
            }, <?php echo $delayInMilliseconds; ?>);
        };
    </script>
     <?php endif; ?>
    <div class="container d-flex justify-content-center align-items-center ap-logo">
        <a class="navbar-brand" href="https://www.americanpolling.org/">
            <img alt="Logo" class="vertical-center" src="./image/logo.jpg" style="width: 380px;" />
        </a>
    </div>
    <footer class="text-center" style="padding-top: 10px;">
        <br />
        <p>Copyright American Polling - All rights reserved.
            <a class="footer-terms" href="https://americanpolling.org/website-terms-and-conditions.html">Website Terms &amp; Conditions</a>
            | <a class="footer-terms" href="https://americanpolling.org/privacy-policy.html">Privacy Policy</a>
        </p>
        <p>A division of LOP Solutions, LLC. 5036 Dr. Phillips Blvd. Suite 203 Orlando, FL. 32819.</p>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
