<?php
session_start();
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Login required.']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $query = '
        SELECT
            c.id,
            c.name,
            c.is_public,
            c.requires_auth,
            c.created_at
        FROM
            geonotes.channel_members cm
        JOIN
            geonotes.channels c ON cm.channel_id = c.id
        WHERE
            cm.user_id = $1
        ORDER BY
            c.name ASC;
    ';

    $result = pg_query_params($db_connection, $query, [$user_id]);
    $channels = pg_fetch_all($result) ?: [];

    echo json_encode(['status' => 'success', 'channels' => $channels]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Exception: ' . $e->getMessage()]);
}
?>