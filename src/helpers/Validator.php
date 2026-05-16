<?php
// src/helpers/Validator.php

class Validator {
    public static function isValidEmail(string $v): bool {
        return (bool) filter_var($v, FILTER_VALIDATE_EMAIL);
    }

    public static function isValidPassword(string $v): bool {
        if (strlen($v) < 8) return false;
        if (!preg_match('/[A-Z]/', $v)) return false;
        if (!preg_match('/[a-z]/', $v)) return false;
        if (!preg_match('/[0-9]/', $v)) return false;
        return true;
    }

    public static function maxLength(string $v, int $max): bool {
        return strlen($v) <= $max;
    }

    public static function isNonEmpty(string $v): bool {
        return trim($v) !== '';
    }
}
