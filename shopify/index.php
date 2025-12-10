<?php
require __DIR__ . '/config/config.php';
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Logger.php';
require __DIR__ . '/src/OngageClient.php';
require __DIR__ . '/src/XverifyClient.php';
require __DIR__ . '/src/EmailProcessor.php';

$config = require __DIR__ . '/config/config.php';

// Init classes
$db        = new Database($config['db']);
$ongage    = new OngageClient($config['ongage']);
$xverify   = new XverifyClient($config['xverify']);
$logger    = new Logger(__DIR__ . '/logs');
$processor = new EmailProcessor($db, $ongage, $xverify, $config['ongage']['list_ids'], $logger);

// Read webhook
$data  = json_decode(file_get_contents('php://input'), true);
$email = $data['email'] ?? $data['email_address'] ?? '';
$source = $_GET['source'] ?? null; // <-- get source from URL

if (!$email) {
    $logger->error("Missing email in request", $data);
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing email']);
    exit;
}

// Process
$result = $processor->process($email, $source);

http_response_code(200);
echo json_encode(['status' => 'success', 'result' => $result]);

// require __DIR__ . '/config/config.php';
// require __DIR__ . '/src/Database.php';
// require __DIR__ . '/src/Logger.php';
// require __DIR__ . '/src/OngageClient.php';
// require __DIR__ . '/src/XverifyClient.php';
// require __DIR__ . '/src/EmailProcessor.php';

// $config = require __DIR__ . '/config/config.php';

// // Init classes
// $db = new Database($config['db']);
// $ongage = new OngageClient($config['ongage']);
// $xverify = new XverifyClient($config['xverify']);
// $logger = new Logger(__DIR__ . '/logs');
// $processor = new EmailProcessor($db, $ongage, $xverify, $config['ongage']['list_ids'], $logger);

// // Read webhook
// $data = json_decode(file_get_contents('php://input'), true);
// //$email = $data['email'] ?? '';
// $email = $data['email'] ?? $data['email_address'] ?? '';

// if (!$email) {
//     $logger->error("Missing email in request", $data);
//     http_response_code(400);
//     echo json_encode(['status' => 'error', 'message' => 'Missing email']);
//     exit;
// }

// // Process
// $result = $processor->process($email);

// http_response_code(200);
// echo json_encode(['status' => 'success', 'result' => $result]);
