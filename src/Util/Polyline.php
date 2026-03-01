<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Util;

use Danikp\LocationApis\DTO\LatLng;

final class Polyline
{
    /**
     * Encode an array of LatLng coordinates into a Google-format precision-5 polyline string.
     *
     * @param list<LatLng> $coords
     */
    public static function encode(array $coords): string
    {
        $output = '';
        $prevLat = 0;
        $prevLng = 0;

        foreach ($coords as $coord) {
            $lat = (int) round($coord->lat * 1e5);
            $lng = (int) round($coord->lng * 1e5);

            $output .= self::encodeSignedValue($lat - $prevLat);
            $output .= self::encodeSignedValue($lng - $prevLng);

            $prevLat = $lat;
            $prevLng = $lng;
        }

        return $output;
    }

    /**
     * Decode a Google-format precision-5 polyline string into LatLng coordinates.
     *
     * @return list<LatLng>
     */
    public static function decode(string $encoded): array
    {
        $coords = [];
        $index = 0;
        $lat = 0;
        $lng = 0;
        $length = strlen($encoded);

        while ($index < $length) {
            [$latValue, $index] = self::decodeSignedValue($encoded, $index);
            $lat += $latValue;

            [$lngValue, $index] = self::decodeSignedValue($encoded, $index);
            $lng += $lngValue;

            $coords[] = new LatLng($lat / 1e5, $lng / 1e5);
        }

        return $coords;
    }

    /**
     * Decode a HERE flex-polyline encoded string into LatLng coordinates.
     *
     * @return list<LatLng>
     */
    public static function decodeFlexPolyline(string $encoded): array
    {
        $decodingTable = [
            62, -1, -1, 52, 53, 54, 55, 56, 57, 58, 59, 60, 61, -1, -1, -1, -1, -1, -1, -1,
            0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21,
            22, 23, 24, 25, -1, -1, -1, -1, 63, -1, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35,
            36, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47, 48, 49, 50, 51,
        ];

        $decodeValue = function (int $idx) use ($encoded, $decodingTable): array {
            $result = 0;
            $shift = 0;
            do {
                $b = $decodingTable[ord($encoded[$idx]) - 45];
                $idx++;
                $result |= ($b & 0x1F) << $shift;
                $shift += 5;
            } while ($b >= 0x20);

            return [($result & 1) !== 0 ? ~($result >> 1) : ($result >> 1), $idx];
        };

        $idx = 0;

        // Header: precision
        [$precision, $idx] = $decodeValue($idx);

        // Header: third dimension
        [$thirdDimValue, $idx] = $decodeValue($idx);
        $hasThirdDim = ($thirdDimValue >> 4) & 0x07;

        $factor = 10 ** $precision;
        $coords = [];
        $lat = 0;
        $lng = 0;
        $length = strlen($encoded);

        while ($idx < $length) {
            [$latDelta, $idx] = $decodeValue($idx);
            $lat += $latDelta;

            [$lngDelta, $idx] = $decodeValue($idx);
            $lng += $lngDelta;

            if ($hasThirdDim) {
                [, $idx] = $decodeValue($idx);
            }

            $coords[] = new LatLng($lat / $factor, $lng / $factor);
        }

        return $coords;
    }

    /**
     * Convert ESRI-style paths ([[lng,lat], ...]) to a standard polyline string.
     *
     * @param list<list<list<float>>> $paths
     */
    public static function encodeEsriPaths(array $paths): string
    {
        $coords = [];
        foreach ($paths as $path) {
            foreach ($path as $point) {
                $coords[] = new LatLng($point[1], $point[0]);
            }
        }

        return self::encode($coords);
    }

    private static function encodeSignedValue(int $value): string
    {
        $v = $value < 0 ? ~($value << 1) : ($value << 1);
        $output = '';
        while ($v >= 0x20) {
            $output .= chr((0x20 | ($v & 0x1F)) + 63);
            $v >>= 5;
        }
        $output .= chr($v + 63);

        return $output;
    }

    /**
     * @return array{int, int}
     */
    private static function decodeSignedValue(string $encoded, int $index): array
    {
        $result = 0;
        $shift = 0;
        do {
            $b = ord($encoded[$index]) - 63;
            $index++;
            $result |= ($b & 0x1F) << $shift;
            $shift += 5;
        } while ($b >= 0x20);

        return [($result & 1) !== 0 ? ~($result >> 1) : ($result >> 1), $index];
    }
}
