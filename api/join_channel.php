<?php
session_start();
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Login required.']);
    exit;
}

$json = file_get_contents('php://input');
$data = json_decode($json, true);

$channel_id = null;

if (isset($data['channel_id'])) {
    $channel_id = (int)$data['channel_id'];
} elseif (isset($data['name'])) {
    $name = trim($data['name']);
    $res = pg_query_params($db_connection, 'SELECT id FROM geonotes.channels WHERE name = $1', [$name]);
    if ($res && pg_num_rows($res) > 0) {
        $channel_id = pg_fetch_result($res, 0, 'id');
    }
}

if (!$channel_id) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Channel not found.']);
    exit;
}

// Add to membership table
$query = '
    INSERT INTO geonotes.channel_members (user_id, channel_id)
    VALUES ($1, $2)
    ON CONFLICT DO NOTHING;
';

$result = pg_query_params($db_connection, $query, [$_SESSION['user_id'], $channel_id]);

if ($result) {
    echo json_encode(['status' => 'success', 'message' => 'Joined channel.']);
} else {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Failed to join channel.']);
}
?>