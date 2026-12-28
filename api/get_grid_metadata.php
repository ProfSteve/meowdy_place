<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/grid.php';
header('Content-Type: application/json');

$adventure_json_path = __DIR__ . '/adventure_characters.json';
$adventure_data = is_readable($adventure_json_path)
    ? json_decode(file_get_contents($adventure_json_path), true)
    : null;

if ($adventure_data === null) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Failed to load adventure data.']);
    exit;
}

$lat = isset($_GET['latitude']) && is_numeric($_GET['latitude']) ? (float)$_GET['latitude'] : null;
$lon = isset($_GET['longitude']) && is_numeric($_GET['longitude']) ? (float)$_GET['longitude'] : null;

if ($lat === null || $lon === null) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Latitude and longitude are required.']);
    exit;
}

[$grid_x, $grid_y] = gps_to_grid_cell($lat, $lon);
$channel_name = "Grid-$grid_x-$grid_y";

// Fetch Channel ID
$res = pg_query_params($db_connection, 'SELECT id FROM geonotes.channels WHERE name = $1', [$channel_name]);
$channel_id = ($res && pg_num_rows($res) > 0) ? (int)pg_fetch_result($res, 0, 'id') : null;

// Fetch Scooters (optional table)
$scooters = [];
$scooter_res = @pg_query_params(
    $db_connection,
    'SELECT id, lat, lon, battery_level FROM geonotes.scooters WHERE grid_x = $1 AND grid_y = $2',
    [$grid_x, $grid_y]
);
if ($scooter_res) {
    $scooters = pg_fetch_all($scooter_res) ?: [];
}

// Fetch Bus Stops (optional table)
$stops = [];
$stop_res = @pg_query_params(
    $db_connection,
    'SELECT id, name, lat, lon FROM geonotes.bus_stops WHERE grid_x = $1 AND grid_y = $2',
    [$grid_x, $grid_y]
);
if ($stop_res) {
    $stops = pg_fetch_all($stop_res) ?: [];
}

// Baltimore metro bounding box check
$is_baltimore = ($lat >= 39.19 && $lat <= 39.38 && $lon >= -76.72 && $lon <= -76.52);

$general_chars = $adventure_data['adventure_characters']['general'] ?? [];
$baltimore_chars = $adventure_data['adventure_characters']['baltimore'] ?? [];
$active_characters = $is_baltimore ? array_merge($general_chars, $baltimore_chars) : $general_chars;

$adventure = [
    'npc' => null,
    'item' => null,
    'event' => null,
    'characters_available' => count($active_characters),
];

echo json_encode([
    'status' => 'success',
    'grid' => [
        'grid_x' => $grid_x,
        'grid_y' => $grid_y,
        'channel_name' => $channel_name,
        'channel_id' => $channel_id
    ],
    'scooters' => $scooters,
    'bus_stops' => $stops,
    'adventure' => $adventure
]);