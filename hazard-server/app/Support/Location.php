<?php

namespace App\Support;

final class Location
{
    public const OUTSIDE_SERVICE_AREA = 'The hazard pin is outside the 13 barangays served by Basista Municipal Hall. Move the pin to the actual incident location within Basista to submit.';

    public static function inServiceArea(float $latitude, float $longitude): bool
    {
        $contents = file_get_contents(resource_path('data/basista-barangays.geojson'));
        if ($contents === false) {
            throw new \RuntimeException('The Basista service boundary could not be read.');
        }
        $boundary = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        foreach ($boundary['features'] as $feature) {
            $geometry = $feature['geometry'];
            $polygons = $geometry['type'] === 'Polygon' ? [$geometry['coordinates']] : $geometry['coordinates'];
            foreach ($polygons as $rings) {
                if (self::insideRing($latitude, $longitude, $rings[0])
                    && ! array_filter(array_slice($rings, 1), fn ($hole) => self::insideRing($latitude, $longitude, $hole))) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function insideRing(float $latitude, float $longitude, array $ring): bool
    {
        $inside = false;
        for ($index = 1, $count = count($ring); $index < $count; $index++) {
            [$west, $south] = $ring[$index - 1];
            [$east, $north] = $ring[$index];
            // Accept a point on an edge, including its endpoints.
            $cross = ($longitude - $west) * ($north - $south) - ($latitude - $south) * ($east - $west);
            if (abs($cross) < 1e-12
                && $longitude >= min($west, $east) && $longitude <= max($west, $east)
                && $latitude >= min($south, $north) && $latitude <= max($south, $north)) {
                return true;
            }
            if (($south > $latitude) !== ($north > $latitude)
                && $longitude < $west + ($east - $west) * ($latitude - $south) / ($north - $south)) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;

        return round(6371000 * 2 * atan2(sqrt($a), sqrt(max(0, 1 - $a))), 1);
    }
}
