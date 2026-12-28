<?php
require_once 'open-location-code/src/OpenLocationCode.php';

use OpenLocationCode\OpenLocationCode;

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$response = [];

if ($action === 'encode') {
    $lat = floatval($_GET['lat'] ?? 0);
    $lon = floatval($_GET['lon'] ?? 0);
    $code = OpenLocationCode::encode($lat, $lon);
    $response = [
        'plus_code' => $code,
        'lat' => $lat,
        'lon' => $lon
    ];
} elseif ($action === 'decode') {
    $code = $_GET['code'] ?? '';
    if (OpenLocationCode::isValid($code)) {
        $decoded = OpenLocationCode::decode($code);
        $response = [
            'code' => $code,
            'latitudeCenter' => $decoded->getLatitudeCenter(),
            'longitudeCenter' => $decoded->getLongitudeCenter(),
            'latitudeLo' => $decoded->getLatitudeLo(),
            'latitudeHi' => $decoded->getLatitudeHi(),
            'longitudeLo' => $decoded->getLongitudeLo(),
            'longitudeHi' => $decoded->getLongitudeHi()
        ];
    } else {
        $response = ['error' => 'Invalid Plus Code'];
    }
} else {
    $response = ['error' => 'Specify action=encode or action=decode'];
}

echo json_encode($response);
