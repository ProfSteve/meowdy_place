<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$lat = isset($_GET['lat']) && is_numeric($_GET['lat']) ? (float)$_GET['lat'] : null;
$lon = isset($_GET['lon']) && is_numeric($_GET['lon']) ? (float)$_GET['lon'] : null;

if ($lat === null || $lon === null) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Latitude and longitude required.']);
    exit;
}

// Check cache
$result = @pg_query_params(
    $db_connection,
    'SELECT plus_code FROM geonotes.location_cache WHERE lat = $1 AND lon = $2 LIMIT 1',
    [$lat, $lon]
);

if ($result && pg_num_rows($result) > 0) {
    $code = pg_fetch_result($result, 0, 'plus_code');
    echo json_encode(['status' => 'cached', 'plus_code' => $code]);
    exit;
}

// Fetch from Plus Codes API
$api_url = sprintf('https://plus.codes/api?address=%F,%F', $lat, $lon);
$ctx = stream_context_create(['http' => ['timeout' => 5]]);
$response = @file_get_contents($api_url, false, $ctx);
$data = $response !== false ? json_decode($response, true) : null;
$plus_code = $data['plus_code']['global_code'] ?? null;

// Fallback to local OpenLocationCode encoder if external API fails
if (!$plus_code && is_readable(__DIR__ . '/OpenLocationCode.php')) {
    require_once __DIR__ . '/OpenLocationCode.php';
    if (class_exists('OpenLocationCode\OpenLocationCode')) {
        $plus_code = \OpenLocationCode\OpenLocationCode::encode($lat, $lon);
    }
}

if (!$plus_code) {
    http_response_code(502);
    echo json_encode(['status' => 'error', 'message' => 'Unable to compute Plus Code.']);
    exit;
}

// Cache it
@pg_query_params(
    $db_connection,
    'INSERT INTO geonotes.location_cache (lat, lon, plus_code) VALUES ($1, $2, $3) ON CONFLICT (lat, lon) DO NOTHING',
    [$lat, $lon, $plus_code]
);

echo json_encode([
    'status' => 'success',
    'plus_code' => $plus_code,
    'location' => $data['plus_code']['geometry']['location'] ?? null,
    'bounds' => $data['plus_code']['geometry']['bounds'] ?? null
]);
