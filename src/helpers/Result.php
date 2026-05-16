<?php
// src/helpers/Result.php

class Result {
    public bool $success;
    public string $message;
    private mixed $data;

    private function __construct(bool $success, string $message, mixed $data = null) {
        $this->success = $success;
        $this->message = $message;
        $this->data = $data;
    }

    public static function ok(mixed $data = null, string $message = ''): self {
        return new self(true, $message, $data);
    }

    public static function fail(string $message): self {
        return new self(false, $message);
    }

    public function isOk(): bool {
        return $this->success;
    }

    public function getMessage(): string {
        return $this->message;
    }

    public function getData(): mixed {
        return $this->data;
    }
}
