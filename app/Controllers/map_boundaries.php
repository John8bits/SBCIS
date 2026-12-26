<?php

declare(strict_types=1);

use App\Services\BoundaryData;
use App\Support\MapJsonResponse;

require_once __DIR__ . '/../../config/bootstrap.php';

$name = $_GET['name'] ?? null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}
if (!in_array($name, BoundaryData::NAMES, true)) {
    http_response_code(404);
    exit;
}

try {
    MapJsonResponse::send(BoundaryData::read($name), 'application/geo+json', $_GET['part'] ?? null);
} catch (Throwable $error) {
    error_log('Map boundaries: ' . $error->getMessage());
    http_response_code(503);
    header('Content-Type: application/json; charset=UTF-8');
    echo '{"error":"Map boundaries are temporarily unavailable."}';
}
