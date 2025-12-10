<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Use whichever ID keys you expect
    $fields = ['firstName', 'lastName', 'email', 'phone', 'address', 'city', 'state', 'zip',
               'firstName2', 'lastName2', 'email2', 'phone2', 'address2', 'city2', 'state2', 'zip2'];

    // Extract the first found form (either hero-form or bottom-form)
    $data = [];
    foreach ($fields as $field) {
        if (isset($_POST[$field])) {
            $data[$field] = htmlspecialchars(trim($_POST[$field]));
        }
    }

    // Map values based on whichever set is filled
    $firstName = $data['firstName'] ?? $data['firstName2'] ?? '';
    $lastName  = $data['lastName'] ?? $data['lastName2'] ?? '';
    $email     = $data['email'] ?? $data['email2'] ?? '';
    $phone     = $data['phone'] ?? $data['phone2'] ?? '';
    $address   = $data['address'] ?? $data['address2'] ?? '';
    $city      = $data['city'] ?? $data['city2'] ?? '';
    $state     = $data['state'] ?? $data['state2'] ?? '';
    $zip       = $data['zip'] ?? $data['zip2'] ?? '';

    if (!$firstName || !$lastName || !$email || !$phone) {
        echo "Missing required fields.";
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "Invalid email.";
        exit;
    }

//     // 🔹 XVerify Email Validation
//     $apikey = "1016031-647E5499"; // replace with your real key
//     $sUrl = "http://www.xverify.com/services/emails/verify/?type=json&apikey={$apikey}&domain=xverify.com&email=" . urlencode($email);

//     $ch = curl_init();
//     curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
//     curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
//     curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
//     curl_setopt($ch, CURLOPT_URL, $sUrl);

//     $sResponseShareData = curl_exec($ch);
//     curl_close($ch);

//     if ($sResponseShareData === false) {
//         echo "Email validation service unavailable. Please try again.";
//         exit;
//     }

//     $oResponseShareData = json_decode($sResponseShareData, true);
    
    

//     if (
//     empty($oResponseShareData['email']) ||
//     strtolower($oResponseShareData['email']['status']) !== 'valid'
// ) {
//     echo "Invalid or disposable email. Please use a different email.";
//     exit;
// }

    // Connect and insert
    $conn = new mysqli('localhost', 'polling_amac_DataSubmit', 'Kttf6G&m@GWVYvsX8s19', 'polling_amac_DataSubmit');
    if ($conn->connect_error) {
        echo "DB Error: " . $conn->connect_error;
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO form_submissions (first_name, last_name, email, phone, address, city, state, zip) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssss", $firstName, $lastName, $email, $phone, $address, $city, $state, $zip);

    if ($stmt->execute()) {
        echo "Inserted";
    } else {
        echo "Insert failed: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}
