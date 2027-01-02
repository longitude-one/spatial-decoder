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

namespace LongitudeOne\SpatialDecoder\Strategy\Wkt\Factory;

use LongitudeOne\SpatialCore\Enum\CoordinateDimensionEnum;
use LongitudeOne\SpatialTypes\Interfaces\ImmutableLineStringInterface;
use LongitudeOne\SpatialTypes\Interfaces\ImmutablePolygonInterface;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\PolygonImmutable as Polygon2D;
use LongitudeOne\SpatialTypes\Types\Dimension3m\Geometry\PolygonImmutable as Polygon3DM;
use LongitudeOne\SpatialTypes\Types\Dimension3z\Geometry\PolygonImmutable as Polygon3DZ;
use LongitudeOne\SpatialTypes\Types\Dimension4zm\Geometry\PolygonImmutable as Polygon4D;

/**
 * Creates dimension-specific WKT polygons.
 *
 * @internal
 */
final class WktPolygonFactory
{
    /**
     * Construct a polygon factory.
     *
     * @param WktLineStringFactory $lineStringFactory factory used to create rings
     */
    public function __construct(private WktLineStringFactory $lineStringFactory)
    {
    }

    /**
     * Create a polygon from its dimension and ordered ring coordinates.
     *
     * @param CoordinateDimensionEnum     $dimension coordinate dimension of the polygon
     * @param list<list<list<float|int>>> $rings     ordered ring coordinates
     */
    public function createPolygon(CoordinateDimensionEnum $dimension, array $rings): ImmutablePolygonInterface
    {
        $lineStrings = \array_map(
            fn (array $coordinates): ImmutableLineStringInterface => $this->lineStringFactory->createLineString($dimension, $coordinates),
            $rings
        );

        return match ($dimension) {
            CoordinateDimensionEnum::XY => new Polygon2D($lineStrings),
            CoordinateDimensionEnum::XYZ => new Polygon3DZ($lineStrings),
            CoordinateDimensionEnum::XYM => new Polygon3DM($lineStrings),
            CoordinateDimensionEnum::XYZM => new Polygon4D($lineStrings),
        };
    }
}
