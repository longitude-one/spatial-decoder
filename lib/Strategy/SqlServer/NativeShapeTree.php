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

use LongitudeOne\SpatialCore\Enum\GeometryTypeEnum;
use LongitudeOne\SpatialDecoder\Exception\InvalidArgumentException;
use LongitudeOne\SpatialTypes\Builder\SpatialBuilder;
use LongitudeOne\SpatialTypes\Interfaces\PointInterface;
use LongitudeOne\SpatialTypes\Interfaces\SpatialInterface;

/**
 * Turn the native V1 shape and figure tables into public spatial objects.
 *
 * @internal
 *
 * @phpstan-type Figure array{attribute: int, point: int}
 * @phpstan-type Shape array{parent: int, figure: int, type: GeometryTypeEnum}
 */
final readonly class NativeShapeTree
{
    private const int EXTERIOR_RING = 2;
    private const int INTERIOR_RING = 0;
    private const int STROKE = 1;

    /**
     * @param SpatialBuilder $builder construction context shared by the graph
     * @param array          $points  points in wire order
     * @param array          $figures figures in wire order
     *
     * @phpstan-param list<PointInterface> $points
     * @phpstan-param list<Figure> $figures
     */
    public function __construct(private SpatialBuilder $builder, private array $points, private array $figures)
    {
    }

    /**
     * Walk backwards so every child is built before its parent, without recursion on the input depth.
     *
     * @param array $shapes ordered shapes with validated parent and figure offsets
     *
     * @phpstan-param non-empty-list<Shape> $shapes
     */
    public function build(array $shapes): SpatialInterface
    {
        $children = [];
        $firstChildFigure = [];
        $nextFigure = \count($this->figures);
        for ($index = \count($shapes) - 1; $index > 0; --$index) {
            $shape = $shapes[$index];
            $parent = $shape['parent'];
            $this->checkParent($shapes[$parent]['type'], $shape['type']);
            $children[$parent][] = $this->buildNode($shape, $nextFigure, $children[$index] ?? [], $firstChildFigure[$index] ?? -1);
            unset($children[$index], $firstChildFigure[$index]);
            if (-1 !== $shape['figure']) {
                $firstChildFigure[$parent] = $shape['figure'];
            }
        }
        $result = $this->buildNode($shapes[0], $nextFigure, $children[0] ?? [], $firstChildFigure[0] ?? -1);
        if (0 !== $nextFigure) {
            throw new InvalidArgumentException('SQL Server native figures are not referenced by any shape.');
        }

        return $result;
    }

    /**
     * @param GeometryTypeEnum $type     declared collection type
     * @param array            $children members in wire order
     *
     * @phpstan-param list<SpatialInterface> $children
     */
    private function buildCollection(GeometryTypeEnum $type, array $children): SpatialInterface
    {
        return match ($type) {
            GeometryTypeEnum::MULTIPOINT => $this->builder->createMultiPoint($children),
            GeometryTypeEnum::MULTILINESTRING => $this->builder->createMultiLineString($children),
            GeometryTypeEnum::MULTIPOLYGON => $this->builder->createMultiPolygon($children),
            default => $this->builder->createCollection($children),
        };
    }

    /** @param GeometryTypeEnum $type declared primitive shape type */
    private function buildEmpty(GeometryTypeEnum $type): SpatialInterface
    {
        return match ($type) {
            GeometryTypeEnum::POINT => $this->builder->point(),
            GeometryTypeEnum::LINESTRING => $this->builder->createLineString([]),
            default => $this->builder->createPolygon([]),
        };
    }

    /**
     * Primitive shapes own figure ranges. Collections reference the first figure of their descendants.
     *
     * @param array $shape            current native shape
     * @param int   $nextFigure       end of the remaining primitive figure range
     * @param array $children         members in reverse wire order
     * @param int   $firstChildFigure first figure belonging to any child, or -1
     *
     * @phpstan-param Shape $shape
     * @phpstan-param list<SpatialInterface> $children
     */
    private function buildNode(array $shape, int &$nextFigure, array $children, int $firstChildFigure): SpatialInterface
    {
        $type = $shape['type'];
        $figure = $shape['figure'];
        if ($type->isMulti() || $type->isCollection()) {
            if ($figure !== $firstChildFigure) {
                throw new InvalidArgumentException('SQL Server native collection figure offset disagrees with its members.');
            }

            return $this->buildCollection($type, array_reverse($children));
        }
        if (-1 === $figure) {
            return $this->buildEmpty($type);
        }
        if ($figure >= $nextFigure) {
            throw new InvalidArgumentException('Overlapping or unordered SQL Server native shape figure offsets.');
        }
        $end = $nextFigure;
        $nextFigure = $figure;

        return GeometryTypeEnum::POLYGON === $type
            ? $this->buildPolygon($figure, $end)
            : $this->buildStroke($type, $figure, $end);
    }

    /**
     * Build the shell and holes in wire order, with exactly one exterior ring.
     *
     * @param int $firstFigure index of the shell
     * @param int $end         one past the last polygon figure
     */
    private function buildPolygon(int $firstFigure, int $end): SpatialInterface
    {
        $rings = [];
        for ($index = $firstFigure; $index < $end; ++$index) {
            $attribute = $index === $firstFigure ? self::EXTERIOR_RING : self::INTERIOR_RING;
            $points = $this->figurePoints($index, $attribute);
            $last = $points[\count($points) - 1];
            if (\count($points) < 4 || $points[0]->getX() !== $last->getX() || $points[0]->getY() !== $last->getY()) {
                throw new InvalidArgumentException('SQL Server native polygon rings must be closed and have at least four points.');
            }
            $rings[] = $this->builder->createLineString($points);
        }

        return $this->builder->createPolygon($rings);
    }

    /**
     * @param GeometryTypeEnum $type   declared Point or LineString type
     * @param int              $figure index of the stroke
     * @param int              $end    one past the expected stroke
     */
    private function buildStroke(GeometryTypeEnum $type, int $figure, int $end): SpatialInterface
    {
        if ($end !== $figure + 1) {
            throw new InvalidArgumentException('A SQL Server native Point or LineString must have one stroke figure.');
        }
        $points = $this->figurePoints($figure, self::STROKE);
        if (GeometryTypeEnum::POINT === $type && 1 === \count($points)) {
            return $points[0];
        }
        if (GeometryTypeEnum::LINESTRING === $type && 2 <= \count($points)) {
            return $this->builder->createLineString($points);
        }

        throw new InvalidArgumentException('Unexpected number of points in SQL Server native stroke.');
    }

    /**
     * @param GeometryTypeEnum $parent containing shape type
     * @param GeometryTypeEnum $child  member shape type
     */
    private function checkParent(GeometryTypeEnum $parent, GeometryTypeEnum $child): void
    {
        if (!$parent->isCollection() && (!$parent->isMulti() || $parent->componentType() !== $child)) {
            throw new InvalidArgumentException('Invalid member type for SQL Server native parent shape.');
        }
    }

    /**
     * @param int $index             index in the figure array
     * @param int $expectedAttribute role of the figure in its owning shape
     *
     * @return non-empty-list<PointInterface>
     */
    private function figurePoints(int $index, int $expectedAttribute): array
    {
        $figure = $this->figures[$index];
        if ($figure['attribute'] !== $expectedAttribute) {
            throw new InvalidArgumentException('SQL Server native figure attribute disagrees with its shape.');
        }
        $end = $this->figures[$index + 1]['point'] ?? \count($this->points);
        $points = \array_slice($this->points, $figure['point'], $end - $figure['point']);
        if ([] === $points) {
            throw new InvalidArgumentException('SQL Server native figure has no points.');
        }

        return $points;
    }
}
