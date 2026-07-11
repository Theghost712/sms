<?php

declare(strict_types=1);

namespace App\Utils;

class ResponseHelper
{
    public static function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function redirect(string $url): void
    {
        header("Location: {$url}");
        exit;
    }

    public static function notFound(string $message = 'Not Found'): void
    {
        http_response_code(404);
        echo $message;
        exit;
    }

    public static function forbidden(string $message = 'Forbidden'): void
    {
        http_response_code(403);
        echo $message;
        exit;
    }

    public static function error(string $message, int $status = 500): void
    {
        http_response_code($status);
        echo $message;
        exit;
    }
}
