<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/grid.php';
require_once __DIR__ . '/prune.php';
header('Content-Type: application/json; charset=utf-8');

prune_expired_messages($db_connection);

try {
    $latRaw = $_GET['lat'] ?? $_GET['latitude'] ?? null;
    $lonRaw = $_GET['long'] ?? $_GET['lon'] ?? $_GET['longitude'] ?? null;

    if (!is_numeric($latRaw) || !is_numeric($lonRaw)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Valid lat and lon are required.']);
        exit;
    }

    $lat = (float)$latRaw;
    $lon = (float)$lonRaw;
    [$grid_x, $grid_y] = gps_to_grid_cell($lat, $lon);

    // Look up existing cell JSONB
    $res = pg_query_params(
        $db_connection,
        'SELECT location_data FROM geonotes.grid_cells WHERE cell_x = $1 AND cell_y = $2',
        [$grid_x, $grid_y]
    );
    if ($res === false) {
        throw new Exception(pg_last_error($db_connection));
    }

    $row = pg_fetch_assoc($res);
    $locationJson = $row['location_data'] ?? '';

    if (empty($locationJson)) {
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
        if ($raw !== false) {
            $locationJson = $raw;
            pg_query_params(
                $db_connection,
                'INSERT INTO geonotes.grid_cells (cell_x, cell_y, location_data)
                 VALUES ($1, $2, $3)
                 ON CONFLICT (cell_x, cell_y) DO UPDATE SET location_data = EXCLUDED.location_data',
                [$grid_x, $grid_y, $locationJson]
            );
        }
    }

    $loc = $locationJson ? json_decode($locationJson, true) : null;
    $display = $loc['display_name'] ?? implode(', ', array_filter([
        $loc['address']['road'] ?? null,
        $loc['address']['suburb'] ?? null,
        $loc['address']['city'] ?? null,
        $loc['address']['postcode'] ?? null
    ]));
    $zoneName = $display ?: sprintf('Grid-%0.3f-%0.3f', $lat, $lon);

    $r2 = pg_query_params(
        $db_connection,
        'SELECT m.content, m.expires_at, COALESCE(u.display_name_public, u.username, \'anon\') AS username
         FROM geonotes.messages m
         LEFT JOIN geonotes.users u ON m.user_id = u.id
         WHERE m.grid_x = $1 AND m.grid_y = $2 AND m.expires_at > NOW()
         ORDER BY m.created_at DESC
         LIMIT 50',
        [$grid_x, $grid_y]
    );
    if ($r2 === false) {
        throw new Exception(pg_last_error($db_connection));
    }

    $messages = pg_fetch_all($r2) ?: [];

    echo json_encode([
        'status' => 'success',
        'zone_name' => $zoneName,
        'messages' => $messages
    ]);
} catch (Exception $e) {
    error_log('get_zone_and_messages error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Internal server error.']);
}
