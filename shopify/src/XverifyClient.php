<?php

class XverifyClient {
    private $config;

    public function __construct($config) {
        $this->config = $config;
    }

    // Add this getter
    public function isEnabled() {
        return !empty($this->config['enabled']);
    }

    public function verify($email) {
        if (!$this->config['enabled']) {
            return ['status' => 'skipped'];
        }

        $url = "http://www.xverify.com/services/emails/verify/?type=json&apikey={$this->config['apikey']}&domain={$this->config['domain']}&email=" . urlencode($email);
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_FOLLOWLOCATION => true,
        ]);
        $response = curl_exec($ch);
        $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'http_status' => $httpStatus,
            'response' => json_decode($response, true)
        ];
    }
}
