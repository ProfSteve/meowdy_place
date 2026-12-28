<?php
require_once __DIR__ . '/reverse_geocode.php';
header('Content-Type: application/json');

$lat = $_GET['lat'] ?? null;
$lon = $_GET['lon'] ?? null;

if (!is_numeric($lat) || !is_numeric($lon)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing or invalid lat/lon']);
    exit;
}

$result = reverse_geocode((float)$lat, (float)$lon);
if (!$result) {
    http_response_code(502);
    echo json_encode(['status' => 'error', 'message' => 'No response from Nominatim']);
    exit;
}

echo json_encode($result);
