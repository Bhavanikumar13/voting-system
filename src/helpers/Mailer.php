<?php
// src/helpers/Mailer.php

class Mailer {
    public static function send(string $to, string $subject, string $body): bool {
        // In a real application, we would use PHPMailer here.
        // For demonstration, we use the built-in mail() function and return false on failure.
        $headers = "From: no-reply@voting-system.local\r\n";
        $headers .= "Reply-To: no-reply@voting-system.local\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

        // Suppress warnings using @ in case mail server is not configured
        $result = @mail($to, $subject, $body, $headers);
        return $result;
    }
}
