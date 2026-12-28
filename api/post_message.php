<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/grid.php';
require_once __DIR__ . '/reverse_geocode.php';
require_once __DIR__ . '/prune.php';

header('Content-Type: application/json');

prune_expired_messages($db_connection);

$data = json_decode(file_get_contents('php://input'), true);
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Malformed JSON']);
    exit;
}

$content = trim((string)($data['content'] ?? ''));
$latitude = $data['latitude'] ?? null;
$longitude = $data['longitude'] ?? null;
$requested_channel_id = isset($data['channel_id']) && is_numeric($data['channel_id']) ? (int)$data['channel_id'] : null;
$user_id = $_SESSION['user_id'] ?? null;

if ($content === '' || !is_numeric($latitude) || !is_numeric($longitude)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing or invalid fields']);
    exit;
}

$latitude = (float)$latitude;
$longitude = (float)$longitude;
[$grid_x, $grid_y] = gps_to_grid_cell($latitude, $longitude);

$channel_id = null;

// Respect explicitly selected channel if it exists
if ($requested_channel_id !== null) {
    $res = pg_query_params(
        $db_connection,
        'SELECT id, requires_auth FROM geonotes.channels WHERE id = $1',
        [$requested_channel_id]
    );
    if ($res && pg_num_rows($res) > 0) {
        $row = pg_fetch_assoc($res);
        if ($row['requires_auth'] === 't' && !$user_id) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Login required to post in this channel.']);
            exit;
        }
        $channel_id = (int)$row['id'];
    }
}

// Fall back to auto-channel named by reverse geocode or grid cell
if ($channel_id === null) {
    $geo = reverse_geocode($latitude, $longitude);
    $channel_name = null;
    if (is_array($geo)) {
        $channel_name = trim((string)($geo['full'] ?: ($geo['neighborhood'] ?: ($geo['zip'] ?? ''))));
    }
    if (!$channel_name) {
        $channel_name = "Grid-$grid_x-$grid_y";
    }

    $res = pg_query_params($db_connection, 'SELECT id FROM geonotes.channels WHERE name = $1', [$channel_name]);
    if ($res && pg_num_rows($res) > 0) {
        $channel_id = (int) pg_fetch_result($res, 0, 'id');
    } else {
        $res = pg_query_params(
            $db_connection,
            'INSERT INTO geonotes.channels (name, is_public, requires_auth) VALUES ($1, TRUE, FALSE) RETURNING id',
            [$channel_name]
        );
        if (!$res) {
            error_log('Channel creation failed: ' . pg_last_error($db_connection));
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Failed to create channel']);
            exit;
        }
        $channel_id = (int) pg_fetch_result($res, 0, 'id');
    }
}

if ($user_id) {
    pg_query_params(
        $db_connection,
        'INSERT INTO geonotes.channel_members (user_id, channel_id) VALUES ($1, $2) ON CONFLICT DO NOTHING',
        [$user_id, $channel_id]
    );
}

$query = "
    INSERT INTO geonotes.messages (user_id, content, latitude, longitude, grid_x, grid_y, channel_id, expires_at)
    VALUES ($1, $2, $3, $4, $5, $6, $7, NOW() + INTERVAL '15 minutes')
    RETURNING id
";

$result = pg_query_params($db_connection, $query, [
    $user_id,
    $content,
    $latitude,
    $longitude,
    $grid_x,
    $grid_y,
    $channel_id
]);

if (!$result) {
    error_log('Message insert failed: ' . pg_last_error($db_connection));
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
    exit;
}

$new_id = (int) pg_fetch_result($result, 0, 'id');
echo json_encode(['status' => 'success', 'message_id' => $new_id, 'channel_id' => $channel_id]);