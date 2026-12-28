<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Login required.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Malformed JSON.']);
    exit;
}

$name = trim((string)($data['name'] ?? ''));
if ($name === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Channel name is required.']);
    exit;
}

$is_public = isset($data['is_public']) ? (bool)$data['is_public'] : true;
$requires_auth = isset($data['requires_auth']) ? (bool)$data['requires_auth'] : false;

$existing = pg_query_params($db_connection, 'SELECT id FROM geonotes.channels WHERE name = $1', [$name]);
if ($existing && pg_num_rows($existing) > 0) {
    http_response_code(409);
    echo json_encode(['status' => 'error', 'message' => 'A channel with that name already exists.']);
    exit;
}

$query = '
    INSERT INTO geonotes.channels (name, is_public, requires_auth, created_by)
    VALUES ($1, $2, $3, $4)
    RETURNING id
';

$result = pg_query_params($db_connection, $query, [
    $name,
    $is_public ? 't' : 'f',
    $requires_auth ? 't' : 'f',
    $_SESSION['user_id']
]);

if ($result && pg_num_rows($result) > 0) {
    $channel_id = (int) pg_fetch_result($result, 0, 'id');
    pg_query_params(
        $db_connection,
        'INSERT INTO geonotes.channel_members (user_id, channel_id) VALUES ($1, $2) ON CONFLICT DO NOTHING',
        [$_SESSION['user_id'], $channel_id]
    );
    echo json_encode(['status' => 'success', 'channel_id' => $channel_id]);
} else {
    error_log('Channel creation failed: ' . pg_last_error($db_connection));
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Failed to create channel.']);
}