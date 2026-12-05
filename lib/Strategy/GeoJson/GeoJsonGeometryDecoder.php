<?php

/*
 * This file is part of the LongitudeOne Spatial project.
 *
 * Copyright (c) 2026 Alexandre Tranchant <alexandre.tranchant@gmail.com>
 *
 * See LICENSE for copyright and license information.
 *
 */

declare(strict_types=1);

namespace LongitudeOne\SpatialDecoder\Strategy\GeoJson;

use LongitudeOne\Core\Enum\CoordinateDimensionEnum;
use LongitudeOne\SpatialDecoder\Exception\InvalidArgumentException;
use LongitudeOne\SpatialTypes\Builder\SpatialBuilder;
use LongitudeOne\SpatialTypes\Interfaces\PointInterface;
use LongitudeOne\SpatialTypes\Interfaces\SpatialInterface;

/** Read the geometry objects and coordinate arrays defined by RFC 7946 section 3.1.
 * @internal
 */
final readonly class GeoJsonGeometryDecoder
{
    /** Minimum lengths at each array level before the position itself. */
    private const array COORDINATE_MINIMUM_SIZES = [
        'MultiPoint' => [1],
        'LineString' => [2],
        'MultiLineString' => [1, 2],
        'Polygon' => [1, 4],
        'MultiPolygon' => [1, 1, 4],
    ];

    /** @param SpatialBuilder $builder output family, mutability and SRID for the complete geometry */
    public function __construct(private SpatialBuilder $builder)
    {
    }

    /** @param mixed $geometry a JSON value expected to be a geometry object */
    public function decode(mixed $geometry): SpatialInterface
    {
        if (!$geometry instanceof \stdClass || !\is_string($geometry->type ?? null)) {
            throw new InvalidArgumentException('GeoJSON geometries must be objects with a string type.');
        }
        $type = $geometry->type;
        if ('Feature' === $type || 'FeatureCollection' === $type) {
            throw new InvalidArgumentException('GeoJSON Features and FeatureCollections are unsupported.');
        }
        if (array_intersect(['geometry', 'properties', 'features'], array_keys(get_object_vars($geometry)))) {
            throw new InvalidArgumentException('GeoJSON geometries cannot contain Feature or FeatureCollection members.');
        }
        if ('GeometryCollection' === $type) {
            if (property_exists($geometry, 'coordinates')) {
                throw new InvalidArgumentException('A GeoJSON GeometryCollection cannot contain a coordinates member.');
            }

            return $this->decodeCollection($geometry->geometries ?? null);
        }

        return $this->decodeCoordinates($type, $geometry->coordinates ?? null);
    }

    /** @param mixed $geometries JSON array of geometry objects */
    private function decodeCollection(mixed $geometries): SpatialInterface
    {
        if (!\is_array($geometries)) {
            throw new InvalidArgumentException('A GeoJSON GeometryCollection requires a geometries array.');
        }

        $members = [];
        $dimension = CoordinateDimensionEnum::XY;
        foreach ($geometries as $geometry) {
            $member = $this->decode($geometry);
            $members[] = $member;
            if ($member->hasZ()) {
                $dimension = CoordinateDimensionEnum::XYZ;
            }
        }

        return $this->builder->dimension($dimension)->createCollection($members);
    }

    /**
     * Validate the coordinate shape before constructing any spatial objects from it.
     *
     * @param string $type        GeoJSON geometry type
     * @param mixed  $coordinates JSON coordinates member
     */
    private function decodeCoordinates(string $type, mixed $coordinates): SpatialInterface
    {
        if (!\is_array($coordinates)) {
            throw new InvalidArgumentException('A GeoJSON geometry requires a coordinates array.');
        }
        if ('Point' === $type) {
            return $this->decodePoint($coordinates);
        }
        if (!isset(self::COORDINATE_MINIMUM_SIZES[$type])) {
            throw new InvalidArgumentException('Unsupported GeoJSON geometry type.');
        }
        $dimension = [] === $coordinates ? CoordinateDimensionEnum::XY : $this->readDimension($coordinates, self::COORDINATE_MINIMUM_SIZES[$type]);
        $builder = $this->builder->dimension($dimension);

        return match ($type) {
            'MultiPoint' => $builder->createMultiPoint($coordinates),
            'LineString' => $builder->createLineString($coordinates),
            'MultiLineString' => $builder->createMultiLineString($coordinates),
            'Polygon' => $builder->createPolygon($coordinates),
            'MultiPolygon' => $builder->createMultiPolygon($coordinates),
        };
    }

    /**
     * Construct an EMPTY XY point or preserve every ordinate of a populated point.
     *
     * @param array $coordinates JSON coordinates member
     *
     * @phpstan-param array<mixed> $coordinates
     */
    private function decodePoint(array $coordinates): PointInterface
    {
        if ([] === $coordinates) {
            return $this->builder->dimension(CoordinateDimensionEnum::XY)->point();
        }

        $ordinates = $this->readPosition($coordinates);
        $dimension = 3 === \count($ordinates) ? CoordinateDimensionEnum::XYZ : CoordinateDimensionEnum::XY;

        return $this->builder->dimension($dimension)->point(...$ordinates);
    }

    /**
     * Require consistent layouts within each coordinates tree.
     *
     * @param mixed $coordinates  JSON coordinate array at this level
     * @param array $minimumSizes minimum array sizes before the position level
     *
     * @phpstan-param list<int> $minimumSizes
     */
    private function readDimension(mixed $coordinates, array $minimumSizes): CoordinateDimensionEnum
    {
        if (!\is_array($coordinates)) {
            throw new InvalidArgumentException('GeoJSON coordinates must use the nesting required by the geometry type.');
        }
        if ([] === $minimumSizes) {
            return 3 === \count($this->readPosition($coordinates)) ? CoordinateDimensionEnum::XYZ : CoordinateDimensionEnum::XY;
        }
        $minimumSize = array_shift($minimumSizes);
        if (\count($coordinates) < $minimumSize) {
            throw new InvalidArgumentException('A GeoJSON coordinate array contains too few elements.');
        }

        $dimension = null;
        foreach ($coordinates as $part) {
            $partDimension = $this->readDimension($part, $minimumSizes);
            if (null !== $dimension && $dimension !== $partDimension) {
                throw new InvalidArgumentException('Positions in a GeoJSON coordinates array must use the same dimension.');
            }
            $dimension = $partDimension;
        }
        // Only linear rings have a minimum of four positions.
        if (4 === $minimumSize && reset($coordinates) != end($coordinates)) {
            throw new InvalidArgumentException('A GeoJSON polygon ring must be closed.');
        }

        return $dimension ?? throw new InvalidArgumentException('A nested GeoJSON coordinate array cannot be empty.');
    }

    /**
     * Validate finite numeric ordinates without coercing strings or changing the input order.
     *
     * @param array<mixed> $position JSON coordinate tuple
     *
     * @return list<int|float>
     */
    private function readPosition(array $position): array
    {
        if (!\in_array(\count($position), [2, 3], true)) {
            throw new InvalidArgumentException('GeoJSON positions must use XY or XYZ coordinates.');
        }
        $ordinates = [];
        foreach ($position as $ordinate) {
            if (!(\is_int($ordinate) || \is_float($ordinate)) || !is_finite($ordinate)) {
                throw new InvalidArgumentException('GeoJSON ordinates must be finite JSON numbers.');
            }
            $ordinates[] = $ordinate;
        }

        return $ordinates;
    }
}
