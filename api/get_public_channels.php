<?php
require_once '../config.php';
header('Content-Type: application/json');

$query = 'SELECT id, name, requires_auth FROM geonotes.channels WHERE is_public = TRUE ORDER BY name ASC';
$result = pg_query($db_connection, $query);

$channels = pg_fetch_all($result) ?: [];

echo json_encode(['status' => 'success', 'channels' => $channels]);
?>