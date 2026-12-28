<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/grid.php';
header('Content-Type: application/json; charset=utf-8');

$lat = isset($_GET['lat']) && is_numeric($_GET['lat']) ? (float)$_GET['lat'] : null;
$lon = isset($_GET['lon']) && is_numeric($_GET['lon']) ? (float)$_GET['lon'] : null;

if ($lat === null || $lon === null) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Valid lat and lon are required.']);
    exit;
}

[$cellX, $cellY] = gps_to_grid_cell($lat, $lon);

// 1. Look up existing cell
$res = pg_query_params(
    $db_connection,
    'SELECT location_data FROM geonotes.grid_cells WHERE cell_x = $1 AND cell_y = $2',
    [$cellX, $cellY]
);

$row = $res ? pg_fetch_assoc($res) : false;
if (!empty($row['location_data'])) {
    echo $row['location_data'];
    exit;
}

// 2. Fetch from Nominatim with required User-Agent
$uri = sprintf(
    'https://nominatim.openstreetmap.org/reverse?format=json&lat=%F&lon=%F&zoom=18&addressdetails=1',
    $lat,
    $lon
);
$ctx = stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => "User-Agent: MeowdyPlace/1.0\r\n",
        'timeout' => 5
    ]
]);
$raw = @file_get_contents($uri, false, $ctx);
if ($raw === false) {
    http_response_code(502);
    echo json_encode(['status' => 'error', 'message' => 'Geocoding failed']);
    exit;
}

$json = json_decode($raw, true);
$locationData = json_encode($json);

// 3. Upsert into geonotes.grid_cells
pg_query_params(
    $db_connection,
    'INSERT INTO geonotes.grid_cells (cell_x, cell_y, location_data)
     VALUES ($1, $2, $3)
     ON CONFLICT (cell_x, cell_y) DO UPDATE SET location_data = EXCLUDED.location_data',
    [$cellX, $cellY, $locationData]
);

echo $locationData;
