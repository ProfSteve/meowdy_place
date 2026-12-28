<?php

function reverse_geocode(float $lat, float $lon): ?array {
    $query = http_build_query([
        'format' => 'json',
        'lat' => $lat,
        'lon' => $lon,
        'zoom' => 18,
        'addressdetails' => 1,
        'accept-language' => 'en',
    ]);
    $url = "https://nominatim.openstreetmap.org/reverse?$query";

    $opts = [
        'http' => [
            'method' => 'GET',
            'header' => "User-Agent: MeowdyPlace/1.0\r\n",
            'timeout' => 5,
        ]
    ];
    $context = stream_context_create($opts);
    $response = @file_get_contents($url, false, $context);

    if ($response === false) {
        error_log("Reverse geocode failed for $lat, $lon");
        return null;
    }

    $data = json_decode($response, true);
    if (!isset($data['address']) || !is_array($data['address'])) {
        return null;
    }

    $addr = $data['address'];
    $fullParts = array_values(array_filter([
        $addr['road'] ?? null,
        $addr['neighbourhood'] ?? null,
        $addr['suburb'] ?? null,
        $addr['city'] ?? ($addr['town'] ?? ($addr['village'] ?? null)),
    ]));

    return [
        'status' => 'success',
        'full' => implode(', ', $fullParts),
        'neighborhood' => $addr['neighbourhood'] ?? ($addr['suburb'] ?? null),
        'zip' => $addr['postcode'] ?? null,
        'display_name' => $data['display_name'] ?? null,
    ];
}
