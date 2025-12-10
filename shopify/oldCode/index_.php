<?php

// CONFIG: Ongage credentials
define('ONGAGE_API_URL', 'https://api.ongage.net'); // Replace with your actual Ongage API URL
define('ONGAGE_USERNAME', 'siadmin');
define('ONGAGE_PASSWORD', 'Ve*bZj5Hj93N4hW=');
define('ONGAGE_ACCOUNT', 'lop_solutions');

header('Content-Type: application/json');

// Read raw POST body as JSON (Shopify webhook)
$data = file_get_contents('php://input');
$json = json_decode($data, true);

// Get customer email from Shopify webhook payload
$email = $json['email'] ?? '';

// You must decide how to assign og_list_ids; for demonstration, use a default
$og_list_ids = ['1310353']; // <-- replace with actual list ID(s)

if (empty($email) || empty($og_list_ids)) {
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>'Missing email or list IDs']);
    exit;
}

// Prepare contact data
$aContact = [
    'email' => $email
];

// Loop through each Ongage list
foreach ($og_list_ids as $sListId) {
    // Check if contact exists
    $jsGetResponse = run('GET', ONGAGE_API_URL . "/$sListId/api/contacts/by_email/$email");
    $aGetData = json_decode($jsGetResponse, true);
    $sGetPayload = $aGetData['payload']['ocx_status'] ?? '';

    if ($sGetPayload === "Unsubscribed") {
        $aChangeStatus = [
            "change_to" => "resubscribe",
            "emails" => [
                ["email" => $email]
            ]
        ];
        run('POST', ONGAGE_API_URL . "/$sListId/api/contacts/change_status", json_encode($aChangeStatus));
    }

    // Prepare payload for contact update
    $aPostData = [
        'overwrite' => true,
        'email' => $email,
        'fields' => $aContact
    ];
    run('POST', ONGAGE_API_URL . "/$sListId/api/contacts", json_encode($aPostData));
}

// Respond quickly with 200 OK to Shopify
http_response_code(200);
echo json_encode(['status'=>'success', 'message'=>'Contact sent to Ongage']);

// -----------------------
// CURL helper function
function run($sMethod, $sUrl, $aPostData = false) {
    $ch = curl_init();
    switch($sMethod) {
        case 'POST':
            curl_setopt($ch, CURLOPT_POST, 1);
            if($aPostData) curl_setopt($ch, CURLOPT_POSTFIELDS, $aPostData);
            break;
        case 'GET':
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
            break;
    }
    $headers = [
        'X_USERNAME: ' . ONGAGE_USERNAME,
        'X_PASSWORD: ' . ONGAGE_PASSWORD,
        'X_ACCOUNT_CODE: ' . ONGAGE_ACCOUNT,
        'Content-Type: application/json'
    ];
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_URL, $sUrl);
    $response = curl_exec($ch);
    curl_close($ch);
    return $response;
}
?>

