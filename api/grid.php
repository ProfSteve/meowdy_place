<?php
// api/grid.php
// Shared coordinate-to-grid-cell helper

if (!function_exists('gps_to_grid_cell')) {
    function gps_to_grid_cell(float $lat, float $lon, float $center_lat = 39.29): array {
        $METERS_PER_DEGREE_LAT = 111320.0;
        $GRID_SIZE_METERS = 300.0;
        $meters_per_degree_lon = $METERS_PER_DEGREE_LAT * cos(deg2rad($center_lat));
        $y_meters = $lat * $METERS_PER_DEGREE_LAT;
        $x_meters = $lon * $meters_per_degree_lon;
        return [
            (int) floor($x_meters / $GRID_SIZE_METERS),
            (int) floor($y_meters / $GRID_SIZE_METERS)
        ];
    }
}
