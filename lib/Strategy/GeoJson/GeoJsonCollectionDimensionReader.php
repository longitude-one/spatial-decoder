<?php

/*
 * This file is part of the LongitudeOne Spatial project.
 *
 * Copyright (c) 2026-2027 Alexandre Tranchant <alexandre.tranchant@gmail.com>
 *
 * See LICENSE for copyright and license information.
 *
 */

declare(strict_types=1);

namespace LongitudeOne\SpatialDecoder\Strategy\GeoJson;

use LongitudeOne\SpatialCore\Enum\CoordinateDimensionEnum;

/**
 * Infer the layout used for EMPTY geometries in a GeoJSON collection.
 *
 * @internal
 */
final class GeoJsonCollectionDimensionReader
{
    /**
     * Find a layout hint anywhere in a collection. Actual decoding still validates every member.
     *
     * @param array $geometries JSON array of geometry objects
     *
     * @phpstan-param array<mixed> $geometries
     */
    public static function infer(array $geometries): ?CoordinateDimensionEnum
    {
        foreach ($geometries as $geometry) {
            if (!$geometry instanceof \stdClass) {
                continue;
            }

            $dimension = self::inferGeometryDimension($geometry);
            if (null !== $dimension) {
                return $dimension;
            }
        }

        return null;
    }

    /**
     * Follow nested collections or the first coordinate branch to infer a layout.
     *
     * @param \stdClass $geometry JSON geometry object
     */
    private static function inferGeometryDimension(\stdClass $geometry): ?CoordinateDimensionEnum
    {
        if ('GeometryCollection' === ($geometry->type ?? null)) {
            $members = $geometry->geometries ?? null;

            return \is_array($members) ? self::infer($members) : null;
        }

        $coordinates = $geometry->coordinates ?? null;
        while (\is_array($coordinates) && [] !== $coordinates) {
            $first = $coordinates[array_key_first($coordinates)];
            if (!\is_array($first)) {
                return 3 === \count($coordinates) ? CoordinateDimensionEnum::XYZ : CoordinateDimensionEnum::XY;
            }
            $coordinates = $first;
        }

        return null;
    }
}
