<?php
class EmailProcessor {
    private $db;
    private $ongage;
    private $xverify;
    private $listIds;
    private $logger;

    public function __construct($db, $ongage, $xverify, $listIds, $logger) {
        $this->db = $db;
        $this->ongage = $ongage;
        $this->xverify = $xverify;
        $this->listIds = $listIds;
        $this->logger = $logger;
    }

    public function process($email, $source = null) {
        $this->logger->info("Processing email", ['email' => $email, 'source' => $source]);

        // Step 1: Insert pending log first (acts as lock)
        $inserted = $this->db->createPendingLog($email, $source);
        if (!$inserted) {
            $this->logger->warning("Duplicate email request skipped", ['email' => $email]);
            http_response_code(200);
            return [
                'email'  => $email,
                'status' => 'skipped_duplicate'
            ];
        }

        // Step 2: Verify email (optional)
        $xverifyResponse = ['status' => 'skipped'];
        $xverifyStatus   = 'NotEnabled';

        if ($this->xverify->isEnabled()) {
            $xverifyResponse = $this->xverify->verify($email);
            $this->logger->info("Xverify response", $xverifyResponse);
            $xverifyStatus = $xverifyResponse['response']['email']['status'] ?? 'unknown';
        } else {
            $this->logger->info("Xverify check skipped (disabled in config)");
        }

        // Step 3: Ongage call if valid OR xverify disabled
        $ongageResults = [];
        $isValid = isset($xverifyResponse['response']['email']['status']) &&
                   strtolower($xverifyResponse['response']['email']['status']) === 'valid';

        if ($isValid || !$this->xverify->isEnabled()) {
            foreach ($this->listIds as $listId) {
                list($request, $response) = $this->ongage->upsertContact($listId, $email);
                $ongageResults[] = ['request' => $request, 'response' => $response];
                $this->logger->info("Ongage upsert result", [
                    'listId'   => $listId,
                    'response' => $response
                ]);
            }
        } else {
            $this->logger->warning("Skipping Ongage call because email is invalid", [
                'email'          => $email,
                'xverify_status' => $xverifyStatus
            ]);
        }

$ongageRequestss  = [];
$ongageResponsess = [];

foreach ($ongageResults as $res) {
    $ongageRequestss[]  = $res['request'];
    $ongageResponsess[] = $res['response'];
}


        // Step 4: Update log with final data
        $this->db->updateLog($email, $xverifyStatus, $ongageRequestss, $ongageResponsess, $source);
        $this->logger->info("Email logged to DB", ['email' => $email, 'source' => $source]);


        return [
            'email'   => $email,
            'xverify' => $xverifyResponse,
            'ongage'  => $ongageResults,
            'status'  => $isValid ? 'processed' : 'skipped_invalid',
            'source'  => $source
        ];
    }
}

// class EmailProcessor {
//     private $db;
//     private $ongage;
//     private $xverify;
//     private $listIds;
//     private $logger;

//     public function __construct($db, $ongage, $xverify, $listIds, $logger) {
//         $this->db = $db;
//         $this->ongage = $ongage;
//         $this->xverify = $xverify;
//         $this->listIds = $listIds;
//         $this->logger = $logger;
//     }

//     public function process($email) {
//         $this->logger->info("Processing email", ['email' => $email]);

// if ($this->db->wasRecentlyProcessed($email, 60)) { // 60 sec window
//     $this->logger->warning("Duplicate email request skipped", ['email' => $email]);

//     // ✅ Always return 200 OK for duplicates
//     http_response_code(200);
//     return [
//         'email' => $email,
//         'status' => 'skipped_duplicate'
//     ];
// }


//         // Step 1: Verify email (optional)
//         $xverifyResponse = ['status' => 'skipped'];
//         // if ($this->xverify->config['enabled']) {
//         //     $xverifyResponse = $this->xverify->verify($email);
//         //     $this->logger->info("Xverify response", $xverifyResponse);
//         // } else {
//         //     $this->logger->info("Xverify check skipped (disabled in config)");
//         // }
// if ($this->xverify->isEnabled()) {
//     $xverifyResponse = $this->xverify->verify($email);
//     $this->logger->info("Xverify response", $xverifyResponse);
//         $xverifyStatus = $xverifyResponse['response']['email']['status'] ?? 'unknown';

// } else {
//     $this->logger->info("Xverify check skipped (disabled in config)");
//     $xverifyStatus = 'NotEnabled';
// }

//         $ongageResults = [];
    
//         // Step 2: Only call Ongage if Xverify says valid
//         $isValid = isset($xverifyResponse['response']['email']['status']) && strtolower($xverifyResponse['response']['email']['status']) === 'valid';
//         // if ($isValid || !$this->xverify->config['enabled']) {
//         if ($isValid || !$this->xverify->isEnabled()) {
//             foreach ($this->listIds as $listId) {
//                 list($request, $response) = $this->ongage->upsertContact($listId, $email);
//                 $ongageResults[] = ['request' => $request, 'response' => $response];
//                 $this->logger->info("Ongage upsert result", ['listId' => $listId, 'response' => $response]);
//             }
//         } else {
//             $this->logger->warning("Skipping Ongage call because email is invalid", [
//                 'email' => $email,
//                 'xverify_status' => $xverifyResponse['response']['email']['status'] ?? 'unknown'
//             ]);
//         }

//         // Step 3: Always log in DB (even if email invalid)
//       $logged = $this->db->logEmail(
//             $email,
//         //    $xverifyResponse,
//         $xverifyStatus,
//             $ongageResults,  // request
//             $ongageResults   // response
//         );
        
//         if (!$logged) {
//     $this->logger->warning("Duplicate email log skipped", ['email' => $email]);
//     return [
//         'email' => $email,
//         'status' => 'skipped_duplicate'
//     ];
// }
        
//         $this->logger->info("Email logged to DB", ['email' => $email]);

//         return [
//             'email' => $email,
//             'xverify' => $xverifyResponse,
//             'ongage' => $ongageResults,
//             'status' => $isValid ? 'processed' : 'skipped_invalid'
//         ];
//     }
// }
