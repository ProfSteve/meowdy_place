<?php
require_once __DIR__ . '/env.php';
header('Content-Type: application/json; charset=utf-8');

echo json_encode([
    'apiKey' => getenv('GOOGLE_MAPS_CLIENT_KEY') ?: '',
    'mapId' => getenv('GOOGLE_MAPS_MAP_ID') ?: 'DEMO_MAP_ID',
]);
