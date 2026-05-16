<?php
// src/middleware/CaptchaMiddleware.php

require_once __DIR__ . '/../config/captcha.php';

class CaptchaMiddleware {
    public static function verify(string $responseToken): bool {
        if (empty($responseToken)) {
            return false;
        }

        $secret = RECAPTCHA_SECRET_KEY;
        $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query(['secret' => $secret, 'response' => $responseToken]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
        ]);
        $result = curl_exec($ch);
        
        if ($result === false) {
            // Network error — treat as failure (Req 12.3)
            return false;
        }
        
        $data = json_decode($result, true);
        return $data['success'] ?? false;
    }
}
