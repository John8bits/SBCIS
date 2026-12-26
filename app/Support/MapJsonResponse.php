<?php

declare(strict_types=1);

namespace App\Support;

final class MapJsonResponse
{
    public static function send(string $json, string $contentType, mixed $part): void
    {
        if ($part !== null) {
            $partSize = 18000;
            $parts = (int) ceil(strlen($json) / $partSize);
            $index = filter_var($part, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => $parts - 1]]);
            if ($index === false) {
                http_response_code(404);
                return;
            }
            $contentType = 'text/plain';
            header('X-SBCIS-JSON-Parts: ' . $parts);
            $json = base64_encode(substr($json, $index * $partSize, $partSize));
        }
        header('Content-Type: ' . $contentType . '; charset=UTF-8');
        header('Cache-Control: public, max-age=300');
        echo $json;
    }
}
