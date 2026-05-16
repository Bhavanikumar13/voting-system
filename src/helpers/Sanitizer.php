<?php
// src/helpers/Sanitizer.php

class Sanitizer {
    /**
     * HTML entity encodes a string to prevent XSS.
     *
     * @param string $value
     * @return string
     */
    public static function e(string $value): string {
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}

// Global helper function for ease of use in templates
if (!function_exists('e')) {
    function e(string $value): string {
        return Sanitizer::e($value);
    }
}
