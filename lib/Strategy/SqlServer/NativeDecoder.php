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

namespace LongitudeOne\SpatialDecoder\Strategy\SqlServer;

use LongitudeOne\SpatialCore\Enum\CoordinateDimensionEnum;
use LongitudeOne\SpatialCore\Enum\GeometryTypeEnum;
use LongitudeOne\SpatialCore\Enum\SpatialModelEnum;
use LongitudeOne\SpatialDecoder\Exception\InvalidArgumentException;
use LongitudeOne\SpatialTypes\Builder\SpatialBuilder;
use LongitudeOne\SpatialTypes\Interfaces\PointInterface;
use LongitudeOne\SpatialTypes\Interfaces\SpatialInterface;

/**
 * Read the SQL Server native V1 wire layout (MS-SSCLRT sections 2.1.1 and 2.1.3–2.1.6).
 *
 * @internal
 *
 * @phpstan-import-type Figure from NativeShapeTree
 * @phpstan-import-type Shape from NativeShapeTree
 */
final readonly class NativeDecoder
{
    private const int HAS_M = 0x02;
    private const int HAS_Z = 0x01;
    private const int IS_VALID = 0x04;
    private const int OPTIMIZED = self::SINGLE_POINT | self::SINGLE_LINE;
    private const int SINGLE_LINE = 0x10;
    private const int SINGLE_POINT = 0x08;

    /**
     * @param SpatialModelEnum $family  the externally selected native SQL Server type
     * @param bool             $mutable whether to build a mutable graph
     */
    public function __construct(private SpatialModelEnum $family, private bool $mutable)
    {
    }

    /** @param string $data one complete raw native spatial value */
    public function decode(string $data): SpatialInterface
    {
        $reader = new NativeReader($data);
        $srid = $this->readSrid($reader);
        $flags = $this->readFlags($reader);
        $dimension = $this->dimension($flags);
        $builder = SpatialBuilder::create()->family($this->family)->srid($srid)->dimension($dimension);
        $builder = $this->mutable ? $builder->mutable() : $builder->immutable();
        $recordSize = 8 * $dimension->coordinateDimension();
        $pointCount = match ($flags & self::OPTIMIZED) {
            self::SINGLE_POINT => 1,
            self::SINGLE_LINE => 2,
            default => $reader->count($recordSize),
        };
        $points = $this->readPoints($reader, $builder, $dimension, $pointCount);

        if (0 !== ($flags & self::OPTIMIZED)) {
            $reader->finish();

            return self::SINGLE_POINT === ($flags & self::OPTIMIZED) ? $points[0] : $builder->createLineString($points);
        }

        $figures = $this->readFigures($reader, $pointCount);
        $shapes = $this->readShapes($reader, \count($figures));
        $reader->finish();

        return new NativeShapeTree($builder, $points, $figures)->build($shapes);
    }

    /** @param int $flags validated native serialization properties */
    private function dimension(int $flags): CoordinateDimensionEnum
    {
        return match ($flags & (self::HAS_Z | self::HAS_M)) {
            0 => CoordinateDimensionEnum::XY,
            self::HAS_Z => CoordinateDimensionEnum::XYZ,
            self::HAS_M => CoordinateDimensionEnum::XYM,
            default => CoordinateDimensionEnum::XYZM,
        };
    }

    /**
     * Read the figure table and require it to partition the entire point array.
     *
     * @param NativeReader $reader     binary cursor
     * @param int          $pointCount size of the point array
     *
     * @return list<Figure>
     */
    private function readFigures(NativeReader $reader, int $pointCount): array
    {
        $figureCount = $reader->count(5);
        $figures = [];
        $previous = -1;
        for ($index = 0; $index < $figureCount; ++$index) {
            $attribute = $reader->byte();
            $point = $reader->int32();
            if ($attribute > 2 || $point <= $previous || $point >= $pointCount || (0 === $index && 0 !== $point)) {
                throw new InvalidArgumentException('Invalid SQL Server native figure attribute or point offset.');
            }
            $figures[] = ['attribute' => $attribute, 'point' => $point];
            $previous = $point;
        }
        if ((0 === $pointCount) !== (0 === $figureCount)) {
            throw new InvalidArgumentException('The SQL Server native point and figure arrays disagree.');
        }

        return $figures;
    }

    /** @param NativeReader $reader binary cursor */
    private function readFlags(NativeReader $reader): int
    {
        if (1 !== $reader->byte()) {
            throw new InvalidArgumentException('Only version 1 of the SQL Server native spatial format is supported.');
        }
        $flags = $reader->byte();
        if (0 !== ($flags & 0xE0) || self::OPTIMIZED === ($flags & self::OPTIMIZED)) {
            throw new InvalidArgumentException('Invalid SQL Server native serialization flags.');
        }
        if (0 === ($flags & self::IS_VALID)) {
            throw new InvalidArgumentException('SQL Server marked the native spatial value as invalid.');
        }

        return $flags;
    }

    /**
     * @param NativeReader $reader binary cursor
     * @param int          $count  number of ordinates
     *
     * @return list<float>
     */
    private function readOrdinatePlane(NativeReader $reader, int $count): array
    {
        $values = [];
        for ($index = 0; $index < $count; ++$index) {
            $values[] = $reader->double();
        }

        return $values;
    }

    /**
     * Convert the native Geography pair from latitude/longitude to public X/Y.
     *
     * @param NativeReader $reader binary cursor
     *
     * @return array{float, float}
     */
    private function readPair(NativeReader $reader): array
    {
        $first = $reader->double();
        $second = $reader->double();
        if (SpatialModelEnum::GEOMETRY === $this->family) {
            return [$first, $second];
        }
        if (90 >= abs($first) && 15069 >= abs($second)) {
            return [$second, $first];
        }

        throw new InvalidArgumentException('SQL Server Geography ordinates exceed the native latitude or longitude range.');
    }

    /**
     * Read XY pairs, then the independent Z and M planes.
     *
     * @param NativeReader            $reader    binary cursor
     * @param SpatialBuilder          $builder   common construction context
     * @param CoordinateDimensionEnum $dimension layout declared for the entire value
     * @param int                     $count     number of rows in each ordinate plane
     *
     * @return list<PointInterface>
     */
    private function readPoints(NativeReader $reader, SpatialBuilder $builder, CoordinateDimensionEnum $dimension, int $count): array
    {
        $reader->requireRecords($count, 8 * $dimension->coordinateDimension());
        $pairs = [];
        for ($index = 0; $index < $count; ++$index) {
            $pairs[] = $this->readPair($reader);
        }
        $zValues = $dimension->hasZ() ? $this->readOrdinatePlane($reader, $count) : [];
        $mValues = $dimension->hasM() ? $this->readOrdinatePlane($reader, $count) : [];
        $points = [];
        foreach ($pairs as $index => [$longitudeOrX, $latitudeOrY]) {
            $points[] = $builder->point($longitudeOrX, $latitudeOrY, $zValues[$index] ?? null, $mValues[$index] ?? null);
        }

        return $points;
    }

    /**
     * @param NativeReader $reader      binary cursor
     * @param int          $figureCount size of the figure table
     *
     * @return non-empty-list<Shape>
     */
    private function readShapes(NativeReader $reader, int $figureCount): array
    {
        $shapeCount = $reader->count(9);
        $shapes = [];
        for ($index = 0; $index < $shapeCount; ++$index) {
            $parent = $reader->int32();
            $figure = $reader->int32();
            $type = $this->readShapeType($reader);
            if ($figure < -1 || $figure >= $figureCount) {
                throw new InvalidArgumentException('Invalid SQL Server native shape figure offset.');
            }
            if (0 === $index ? -1 !== $parent : ($parent < 0 || $parent >= $index)) {
                throw new InvalidArgumentException('Invalid or cyclic SQL Server native shape parent offset.');
            }
            $shapes[] = ['parent' => $parent, 'figure' => $figure, 'type' => $type];
        }

        if ([] === $shapes) {
            throw new InvalidArgumentException('The SQL Server native value is missing its root shape.');
        }

        return $shapes;
    }

    /** @param NativeReader $reader binary cursor */
    private function readShapeType(NativeReader $reader): GeometryTypeEnum
    {
        return match ($reader->byte()) {
            1 => GeometryTypeEnum::POINT,
            2 => GeometryTypeEnum::LINESTRING,
            3 => GeometryTypeEnum::POLYGON,
            4 => GeometryTypeEnum::MULTIPOINT,
            5 => GeometryTypeEnum::MULTILINESTRING,
            6 => GeometryTypeEnum::MULTIPOLYGON,
            7 => GeometryTypeEnum::GEOMETRYCOLLECTION,
            default => throw new InvalidArgumentException('Unsupported SQL Server native shape type.'),
        };
    }

    /** @param NativeReader $reader binary cursor */
    private function readSrid(NativeReader $reader): int
    {
        $srid = $reader->int32();
        if (SpatialModelEnum::GEOGRAPHY === $this->family && ($srid < 4120 || $srid > 4999)) {
            throw new InvalidArgumentException('Unsupported SQL Server Geography SRID or SQL NULL marker.');
        }

        return $srid;
    }
}
