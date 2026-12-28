<?php
require_once __DIR__ . '/env.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'error' => 'Method not allowed.']);
    exit;
}

$apiKey = getenv('GOOGLE_MAPS_API_KEY') ?: '';
if ($apiKey === '') {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error' => 'Missing GOOGLE_MAPS_API_KEY on server.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'error' => 'Malformed JSON body.']);
    exit;
}

$lat = $data['lat'] ?? null;
$lng = $data['lng'] ?? null;
if (!is_numeric($lat) || !is_numeric($lng)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'error' => 'Valid lat and lng are required.']);
    exit;
}

$lat = (float)$lat;
$lng = (float)$lng;
if (abs($lat) > 90 || abs($lng) > 180) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'error' => 'Coordinates out of range.']);
    exit;
}

$radius = isset($data['radiusMeters']) && is_numeric($data['radiusMeters'])
    ? (float)$data['radiusMeters']
    : 500.0;
$radius = max(100.0, min(5000.0, $radius));

$categoryMap = [
    'all' => ['cafe', 'restaurant', 'park', 'transit_station', 'library', 'museum', 'tourist_attraction'],
    'food' => ['cafe', 'restaurant', 'bakery', 'bar'],
    'parks' => ['park', 'plaza', 'garden'],
    'transit' => ['transit_station', 'bus_station', 'subway_station', 'train_station'],
];
$category = is_string($data['category'] ?? null) ? strtolower(trim($data['category'])) : 'all';
$includedTypes = $categoryMap[$category] ?? $categoryMap['all'];

$payload = json_encode([
    'includedTypes' => $includedTypes,
    'maxResultCount' => 12,
    'rankPreference' => 'DISTANCE',
    'locationRestriction' => [
        'circle' => [
            'center' => [
                'latitude' => $lat,
                'longitude' => $lng,
            ],
            'radius' => $radius,
        ],
    ],
]);

$fieldMask = 'places.id,places.displayName,places.formattedAddress,places.location,places.primaryTypeDisplayName,places.googleMapsUri';

$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => implode("\r\n", [
            'Content-Type: application/json',
            'X-Goog-Api-Key: ' . $apiKey,
            'X-Goog-FieldMask: ' . $fieldMask,
        ]) . "\r\n",
        'content' => $payload,
        'timeout' => 8,
        'ignore_errors' => true,
    ],
]);

$raw = @file_get_contents('https://places.googleapis.com/v1/places:searchNearby', false, $context);
$httpCode = 502;
if (isset($http_response_header[0]) && preg_match('/HTTP\/\S+\s+(\d{3})/', $http_response_header[0], $m)) {
    $httpCode = (int)$m[1];
}

if ($raw === false) {
    http_response_code(502);
    echo json_encode(['status' => 'error', 'error' => 'Failed to reach Google Places API.']);
    exit;
}

$decoded = json_decode($raw, true);
if ($httpCode < 200 || $httpCode >= 300) {
    $errMsg = $decoded['error']['message'] ?? "Places API error (HTTP $httpCode).";
    http_response_code($httpCode);
    echo json_encode(['status' => 'error', 'error' => $errMsg]);
    exit;
}

$pois = [];
foreach (($decoded['places'] ?? []) as $p) {
    if (!isset($p['location']['latitude'], $p['location']['longitude'])) {
        continue;
    }
    $pois[] = [
        'id' => $p['id'] ?? '',
        'name' => $p['displayName']['text'] ?? 'Unnamed Place',
        'type' => $p['primaryTypeDisplayName']['text'] ?? 'Point of Interest',
        'address' => $p['formattedAddress'] ?? '',
        'lat' => (float)$p['location']['latitude'],
        'lng' => (float)$p['location']['longitude'],
        'googleMapsUri' => $p['googleMapsUri'] ?? '',
    ];
}

echo json_encode([
    'status' => 'success',
    'category' => $category,
    'pois' => $pois,
]);
