<?php
class Database {
    private $pdo;

    public function __construct($config) {
        $dsn = "mysql:host={$config['host']};dbname={$config['name']};charset=utf8mb4";
        $this->pdo = new PDO($dsn, $config['user'], $config['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
    }

    /**
     * Insert a "pending" log to act as a lock.
     * Returns TRUE if inserted, FALSE if duplicate (already processed).
     */
    public function createPendingLog($email, $source = null) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO email_logs (email, xverify_response, ongage_request, ongage_response, source,  created_at)
                VALUES (:email, 'pending', '', '',:source, NOW())
            ");
            $stmt->execute([':email' => $email,
            ':source' => $source]);
            return true;
        } catch (PDOException $e) {
            if ($e->getCode() == "23000") {
                // Duplicate key violation
                return false;
            }
            throw $e;
        }
    }

    /**
     * Update the log with final responses
     */
    public function updateLog($email, $xverifyResponse, $ongageRequest, $ongageResponse, $source = null) {
        $stmt = $this->pdo->prepare("
            UPDATE email_logs
            SET xverify_response = :xverify_response,
                ongage_request   = :ongage_request,
                ongage_response  = :ongage_response,
            source           = :source
            WHERE email = :email
              AND xverify_response = 'pending'
        ORDER BY created_at DESC
        LIMIT 1
        ");

        $stmt->execute([
        ':xverify_response' => is_array($xverifyResponse)
            ? json_encode($xverifyResponse, JSON_PRETTY_PRINT)
            : (string) $xverifyResponse,
        ':ongage_request'   => is_array($ongageRequest)
            ? json_encode($ongageRequest, JSON_PRETTY_PRINT)
            : (string) $ongageRequest,
        ':ongage_response'  => is_array($ongageResponse)
            ? json_encode($ongageResponse, JSON_PRETTY_PRINT)
            : (string) $ongageResponse,
            ':source'           => $source,
        ':email'            => $email
    ]);
    }
}



// class Database {
//     private $pdo;

//     public function __construct($config) {
//         $dsn = "mysql:host={$config['host']};dbname={$config['name']};charset=utf8mb4";
//         $this->pdo = new PDO($dsn, $config['user'], $config['pass'], [
//             PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
//         ]);
//     }

//     // public function logEmail($email, $xverifyResponse, $ongageRequest, $ongageResponse) {
//     //     $stmt = $this->pdo->prepare("
//     //         INSERT INTO email_logs (email, xverify_response, ongage_request, ongage_response, created_at)
//     //         VALUES (:email, :xverify_response, :ongage_request, :ongage_response, NOW())
//     //     ");

//     //     $stmt->execute([
//     //         ':email' => $email,
//     //         ':xverify_response' => is_array($xverifyResponse) ? print_r($xverifyResponse, true) : (string)$xverifyResponse,
//     //         ':ongage_request'   => is_array($ongageRequest) ? print_r($ongageRequest, true) : (string)$ongageRequest,
//     //         ':ongage_response'  => is_array($ongageResponse) ? print_r($ongageResponse, true) : (string)$ongageResponse
//     //     ]);
//     // }
// public function logEmail($email, $xverifyResponse, $ongageRequest, $ongageResponse) {
//     try {
//         $stmt = $this->pdo->prepare("
//             INSERT INTO email_logs (email, xverify_response, ongage_request, ongage_response, created_at)
//             VALUES (:email, :xverify_response, :ongage_request, :ongage_response, NOW())
//         ");

//         $stmt->execute([
//             ':email' => $email,
//             ':xverify_response' => is_array($xverifyResponse) ? print_r($xverifyResponse, true) : (string)$xverifyResponse,
//             ':ongage_request'   => is_array($ongageRequest) ? print_r($ongageRequest, true) : (string)$ongageRequest,
//             ':ongage_response'  => is_array($ongageResponse) ? print_r($ongageResponse, true) : (string)$ongageResponse
//         ]);

//         return true; // inserted successfully
//     } catch (PDOException $e) {
//         if ($e->getCode() == "23000") { // duplicate key violation
//             // Duplicate → ignore safely
//             return false;
//         }
//         throw $e; // rethrow other errors
//     }
// }
    
// //     public function wasRecentlyProcessed($email, $seconds = 60) {
// //     $stmt = $this->pdo->prepare("
// //         SELECT 1 
// //         FROM email_logs 
// //         WHERE email = :email 
// //           AND created_at >= (NOW() - INTERVAL :seconds SECOND) 
// //         LIMIT 1
// //     ");
// //     $stmt->execute([
// //         ':email' => $email,
// //         ':seconds' => $seconds
// //     ]);
// //     return $stmt->fetch() !== false;
// // }

// public function wasRecentlyProcessed($email, $seconds = 60) {
//     $seconds = (int) $seconds; // safety
//     $stmt = $this->pdo->prepare("
//         SELECT 1 
//         FROM email_logs 
//         WHERE email = :email 
//           AND created_at >= (NOW() - INTERVAL $seconds SECOND) 
//         LIMIT 1
//     ");
//     $stmt->execute([':email' => $email]);
//     return $stmt->fetch() !== false;
// }


// }
