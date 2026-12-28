<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/grid.php';
require_once __DIR__ . '/prune.php';

header('Content-Type: application/json');

prune_expired_messages($db_connection);

$lat = $_GET['latitude'] ?? null;
$lon = $_GET['longitude'] ?? null;
$channel_id = isset($_GET['channel_id']) && is_numeric($_GET['channel_id']) ? (int)$_GET['channel_id'] : null;

if (!is_numeric($lat) || !is_numeric($lon)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing or invalid coordinates']);
    exit;
}

[$grid_x, $grid_y] = gps_to_grid_cell((float)$lat, (float)$lon);

if ($channel_id !== null) {
    $query = '
        SELECT m.id, m.content, m.latitude, m.longitude, m.expires_at, COALESCE(u.display_name_public, u.username, \'anon\') AS username
        FROM geonotes.messages m
        LEFT JOIN geonotes.users u ON m.user_id = u.id
        WHERE m.channel_id = $1 AND m.expires_at > NOW()
        ORDER BY m.created_at DESC
        LIMIT 50
    ';
    $res = pg_query_params($db_connection, $query, [$channel_id]);
} else {
    $query = '
        SELECT m.id, m.content, m.latitude, m.longitude, m.expires_at, COALESCE(u.display_name_public, u.username, \'anon\') AS username
        FROM geonotes.messages m
        LEFT JOIN geonotes.users u ON m.user_id = u.id
        WHERE m.grid_x = $1 AND m.grid_y = $2 AND m.expires_at > NOW()
        ORDER BY m.created_at DESC
        LIMIT 50
    ';
    $res = pg_query_params($db_connection, $query, [$grid_x, $grid_y]);
}

if (!$res) {
    error_log('DB error: ' . pg_last_error($db_connection));
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
    exit;
}

$messages = pg_fetch_all($res) ?: [];
echo json_encode(['status' => 'success', 'messages' => $messages]);