<?php
class OngageClient {
    private $config;

    public function __construct($config) {
        $this->config = $config;
    }

    private function request($method, $url, $payload = null) {
        $ch = curl_init();
        $headers = [
            'X_USERNAME: ' . $this->config['username'],
            'X_PASSWORD: ' . $this->config['password'],
            'X_ACCOUNT_CODE: ' . $this->config['account'],
            'Content-Type: application/json'
        ];
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        }
        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true);
    }

    public function upsertContact($listId, $email) {
        // Check contact status
        $check = $this->request('GET', "{$this->config['url']}/$listId/api/contacts/by_email/$email");
        $status = $check['payload']['ocx_status'] ?? '';

        if ($status === "Unsubscribed") {
            $this->request('POST', "{$this->config['url']}/$listId/api/contacts/change_status",
                json_encode([
                    "change_to" => "resubscribe",
                    "emails" => [["email" => $email,
                "sunset_policy_date" => date("m/d/Y H:i:s")]]
                ])
            );
        }

        // Upsert contact
        $request = [
            'overwrite' => true,
            'email' => $email,
            'fields' => ['email' => $email,
                "sunset_policy_date" => date("m/d/Y H:i:s")]
        ];
        $response = $this->request('POST', "{$this->config['url']}/$listId/api/contacts", json_encode($request));

        return [$request, $response];
    }
}
