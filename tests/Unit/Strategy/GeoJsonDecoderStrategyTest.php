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

namespace LongitudeOne\SpatialDecoder\Tests\Unit\Strategy;

use LongitudeOne\SpatialCore\Enum\CoordinateDimensionEnum;
use LongitudeOne\SpatialCore\Enum\GeometryTypeEnum;
use LongitudeOne\SpatialCore\Enum\SpatialModelEnum;
use LongitudeOne\SpatialDecoder\Decoder;
use LongitudeOne\SpatialDecoder\Exception\InvalidArgumentException;
use LongitudeOne\SpatialDecoder\Strategy\GeoJson\GeoJsonCollectionDimensionReader;
use LongitudeOne\SpatialDecoder\Strategy\GeoJson\GeoJsonGeometryDecoder;
use LongitudeOne\SpatialDecoder\Strategy\GeoJsonDecoderStrategy;
use LongitudeOne\SpatialTypes\Interfaces\CollectionInterface;
use LongitudeOne\SpatialTypes\Interfaces\MutableSpatialInterface;
use LongitudeOne\SpatialTypes\Interfaces\PolygonInterface;
use LongitudeOne\SpatialTypes\Interfaces\SpatialInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

/** RFC 7946 geometry documents decoded through the public façade. */
#[CoversClass(GeoJsonDecoderStrategy::class)]
#[CoversClass(GeoJsonGeometryDecoder::class)]
#[CoversClass(GeoJsonCollectionDimensionReader::class)]
final class GeoJsonDecoderStrategyTest extends TestCase
{
    /** @return iterable<string, array{string, GeometryTypeEnum}> */
    public static function emptyGeometries(): iterable
    {
        yield 'Point' => ['{"type":"Point","coordinates":[]}', GeometryTypeEnum::POINT];
        yield 'LineString' => ['{"type":"LineString","coordinates":[]}', GeometryTypeEnum::LINESTRING];
        yield 'Polygon' => ['{"type":"Polygon","coordinates":[]}', GeometryTypeEnum::POLYGON];
        yield 'MultiPoint' => ['{"type":"MultiPoint","coordinates":[]}', GeometryTypeEnum::MULTIPOINT];
        yield 'MultiLineString' => ['{"type":"MultiLineString","coordinates":[]}', GeometryTypeEnum::MULTILINESTRING];
        yield 'MultiPolygon' => ['{"type":"MultiPolygon","coordinates":[]}', GeometryTypeEnum::MULTIPOLYGON];
        yield 'GeometryCollection' => ['{"type":"GeometryCollection","geometries":[]}', GeometryTypeEnum::GEOMETRYCOLLECTION];
    }

    /** @return iterable<string, array{string}> */
    public static function invalidDocuments(): iterable
    {
        yield 'empty document' => [''];
        yield 'invalid JSON' => ['{"type":"Point",'];
        yield 'trailing document' => ['{"type":"Point","coordinates":[0,1]}{}'];
        yield 'root array' => ['[{"type":"Point","coordinates":[0,1]}]'];
        yield 'root null' => ['null'];
        yield 'missing type' => ['{"coordinates":[0,1]}'];
        yield 'wrong type casing' => ['{"type":"point","coordinates":[0,1]}'];
        yield 'non geometry type' => ['{"type":"CircularString","coordinates":[]}'];
        yield 'missing coordinates' => ['{"type":"Point"}'];
        yield 'null coordinates' => ['{"type":"Point","coordinates":null}'];
        yield 'object coordinates' => ['{"type":"Point","coordinates":{"0":0,"1":1}}'];
        yield 'empty object is not EMPTY' => ['{"type":"Point","coordinates":{}}'];
        yield 'too few ordinates' => ['{"type":"Point","coordinates":[1]}'];
        yield 'too many ordinates' => ['{"type":"Point","coordinates":[1,2,3,4]}'];
        yield 'numeric string' => ['{"type":"Point","coordinates":["1",2]}'];
        yield 'boolean ordinate' => ['{"type":"Point","coordinates":[true,2]}'];
        yield 'null ordinate' => ['{"type":"Point","coordinates":[1,null]}'];
        yield 'numeric overflow' => ['{"type":"Point","coordinates":[1e400,2]}'];
        yield 'invalid position nesting' => ['{"type":"LineString","coordinates":[1,2]}'];
        yield 'one-position line' => ['{"type":"LineString","coordinates":[[1,2]]}'];
        yield 'mixed coordinate layout' => ['{"type":"MultiPoint","coordinates":[[1,2],[3,4,5]]}'];
        yield 'short ring' => ['{"type":"Polygon","coordinates":[[[0,0],[1,1],[0,0]]]}'];
        yield 'open ring' => ['{"type":"Polygon","coordinates":[[[0,0],[1,1],[0,2],[0,3]]]}'];
        yield 'empty ring' => ['{"type":"Polygon","coordinates":[[]]}'];
        yield 'empty inline point' => ['{"type":"MultiPoint","coordinates":[[]]}'];
        yield 'missing geometries' => ['{"type":"GeometryCollection"}'];
        yield 'coordinates on empty GeometryCollection' => ['{"type":"GeometryCollection","geometries":[],"coordinates":[10,20]}'];
        yield 'null coordinates on nested GeometryCollection' => [
            '{"type":"GeometryCollection","geometries":[{"type":"GeometryCollection","geometries":[],"coordinates":null}]}',
        ];
        yield 'object geometries' => ['{"type":"GeometryCollection","geometries":{}}'];
        yield 'invalid geometry member' => ['{"type":"GeometryCollection","geometries":[null]}'];
        yield 'nested Feature' => ['{"type":"GeometryCollection","geometries":[{"type":"Feature","geometry":null,"properties":null}]}'];
        yield 'Feature' => ['{"type":"Feature","geometry":{"type":"Point","coordinates":[1,2]},"properties":{}}'];
        yield 'FeatureCollection' => ['{"type":"FeatureCollection","features":[]}'];
        yield 'Feature member on geometry' => ['{"type":"Point","coordinates":[1,2],"properties":null}'];
    }

    /** @return iterable<string, array{string, bool}> */
    public static function mixedCollectionDimensions(): iterable
    {
        $flat = '{"type":"GeometryCollection","geometries":[{"type":"Point","coordinates":[10,20]},{"type":"Point","coordinates":[30,40,50]}]}';
        $nested = <<<'JSON'
            {"type":"GeometryCollection","geometries":[
                {"type":"Point","coordinates":[100,1,2]},
                {"type":"GeometryCollection","geometries":[{"type":"Point","coordinates":[101,2]}]}
            ]}
            JSON;

        yield 'flat immutable' => [$flat, false];
        yield 'flat mutable' => [$flat, true];
        yield 'nested immutable' => [$nested, false];
        yield 'nested mutable' => [$nested, true];
    }

    /** @return iterable<string, array{array<string, mixed>, int, SpatialModelEnum, bool}> */
    public static function outputOptions(): iterable
    {
        yield 'defaults' => [[], 4326, SpatialModelEnum::GEOMETRY, false];
        yield 'explicit SRID' => [['assign_srid' => true], 4326, SpatialModelEnum::GEOMETRY, false];
        yield 'disabled SRID' => [['assign_srid' => false], 0, SpatialModelEnum::GEOMETRY, false];
        yield 'mutable Geography without SRID' => [
            ['assign_srid' => false, 'mode' => SpatialModelEnum::GEOGRAPHY, 'mutable' => true],
            0,
            SpatialModelEnum::GEOGRAPHY,
            true,
        ];
        yield 'immutable Geography with SRID' => [['mode' => SpatialModelEnum::GEOGRAPHY], 4326, SpatialModelEnum::GEOGRAPHY, false];
        yield 'mutable Geometry with SRID' => [['mutable' => true], 4326, SpatialModelEnum::GEOMETRY, true];
    }

    /**
     * Preserve each declared type, metadata and the default layout for EMPTY input.
     *
     * @param string           $document empty GeoJSON geometry
     * @param GeometryTypeEnum $type     expected geometry type
     */
    #[DataProvider('emptyGeometries')]
    public function testEmptyGeometries(string $document, GeometryTypeEnum $type): void
    {
        $spatial = new Decoder(new GeoJsonDecoderStrategy())->decode($document);

        self::assertSame($type, $spatial->getType());
        self::assertSame([], $spatial->toArray());
        self::assertSame(CoordinateDimensionEnum::XY, $spatial->getDimension());
        self::assertSame(4326, $spatial->getSrid());
    }

    /**
     * A populated nested member supplies the layout for EMPTY siblings before and after it.
     *
     * @param array            $options strategy configuration
     * @param int              $srid    expected SRID
     * @param SpatialModelEnum $family  expected spatial family
     * @param bool             $mutable expected mutability
     *
     * @phpstan-param array<string, mixed> $options
     */
    #[DataProvider('outputOptions')]
    public function testEmptyMembersInheritXyzLayout(array $options, int $srid, SpatialModelEnum $family, bool $mutable): void
    {
        $document = <<<'JSON'
            {"type":"GeometryCollection","geometries":[
                {"type":"Point","coordinates":[]},
                {"type":"GeometryCollection","geometries":[
                    {"type":"LineString","coordinates":[]},
                    {"type":"Point","coordinates":[100,1,2]}
                ]},
                {"type":"LineString","coordinates":[[101,2,3],[102,3,4]]},
                {"type":"GeometryCollection","geometries":[]}
            ]}
            JSON;
        $collection = new Decoder(new GeoJsonDecoderStrategy($options))->decode($document);

        self::assertInstanceOf(CollectionInterface::class, $collection);
        self::assertCount(4, $collection->getElements());
        [$emptyPoint, $nested, $line, $emptyCollection] = array_values($collection->getElements());
        self::assertInstanceOf(CollectionInterface::class, $nested);
        self::assertCount(2, $nested->getElements());
        [$emptyLine, $point] = array_values($nested->getElements());
        self::assertSame(GeometryTypeEnum::POINT, $emptyPoint->getType());
        self::assertSame(GeometryTypeEnum::LINESTRING, $emptyLine->getType());
        self::assertSame([], $emptyCollection->toArray());
        self::assertSame([[], [[], [100, 1, 2]], [[101, 2, 3], [102, 3, 4]], []], $collection->toArray());
        foreach ([$collection, $emptyPoint, $nested, $line, $emptyCollection, $emptyLine, $point] as $spatial) {
            self::assertSame(CoordinateDimensionEnum::XYZ, $spatial->getDimension());
            $this->assertOutput($spatial, $srid, $family, $mutable);
        }
    }

    /** Use XY for a collection tree with no positions from which to infer a layout. */
    public function testEntirelyEmptyCollectionDefaultsToXy(): void
    {
        $document = <<<'JSON'
            {"type":"GeometryCollection","geometries":[
                {"type":"Point","coordinates":[]},
                {"type":"GeometryCollection","geometries":[{"type":"LineString","coordinates":[]}]}
            ]}
            JSON;

        $collection = new Decoder(new GeoJsonDecoderStrategy(['mutable' => true]))->decode($document);

        self::assertInstanceOf(CollectionInterface::class, $collection);
        self::assertSame(CoordinateDimensionEnum::XY, $collection->getDimension());
        self::assertCount(2, $collection->getElements());
        [$emptyPoint, $nested] = array_values($collection->getElements());
        self::assertSame(CoordinateDimensionEnum::XY, $emptyPoint->getDimension());
        self::assertInstanceOf(CollectionInterface::class, $nested);
        self::assertSame(CoordinateDimensionEnum::XY, $nested->getDimension());
        self::assertSame([[], [[]]], $collection->toArray());
    }

    /**
     * Reject documents outside the geometry profile through the public façade.
     *
     * @param string $document malformed or unsupported GeoJSON
     */
    #[DataProvider('invalidDocuments')]
    public function testInvalidDocument(string $document): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Decoder(new GeoJsonDecoderStrategy())->decode($document);
    }

    /** OptionsResolver accepts only a boolean value for assign_srid. */
    public function testInvalidSridOption(): void
    {
        $this->expectException(InvalidOptionsException::class);
        new GeoJsonDecoderStrategy(['assign_srid' => 0]);
    }

    /**
     * Output metadata applies to the complete XYZ graph while preserving all ordinates and polygon ring order.
     *
     * @param array            $options strategy configuration
     * @param int              $srid    expected SRID
     * @param SpatialModelEnum $family  expected spatial family
     * @param bool             $mutable expected mutability
     *
     * @phpstan-param array<string, mixed> $options
     */
    #[DataProvider('outputOptions')]
    public function testOutputOptions(array $options, int $srid, SpatialModelEnum $family, bool $mutable): void
    {
        $document = <<<'JSON'
            {"type":"GeometryCollection","geometries":[{"type":"Polygon","coordinates":[
                [[100,0,10],[101,0,11],[101,1,12],[100,1,13],[100,0,10]],
                [[100.2,0.2,9],[100.8,0.2,8],[100.8,0.8,7],[100.2,0.8,6],[100.2,0.2,9]]
            ]}]}
            JSON;
        $collection = new Decoder(new GeoJsonDecoderStrategy($options))->decode($document);

        self::assertInstanceOf(CollectionInterface::class, $collection);
        self::assertCount(1, $collection->getElements());
        [$polygon] = array_values($collection->getElements());
        self::assertInstanceOf(PolygonInterface::class, $polygon);
        self::assertEquals([
            [[100, 0, 10], [101, 0, 11], [101, 1, 12], [100, 1, 13], [100, 0, 10]],
            [[100.2, 0.2, 9], [100.8, 0.2, 8], [100.8, 0.8, 7], [100.2, 0.8, 6], [100.2, 0.2, 9]],
        ], $polygon->toArray());

        self::assertSame(CoordinateDimensionEnum::XYZ, $collection->getDimension());
        $this->assertOutput($collection, $srid, $family, $mutable);
        $this->assertOutput($polygon, $srid, $family, $mutable);
        foreach ($polygon->getRings() as $ring) {
            $this->assertOutput($ring, $srid, $family, $mutable);
            foreach ($ring->getPoints() as $point) {
                $this->assertOutput($point, $srid, $family, $mutable);
            }
        }
    }

    /**
     * Reject explicit XY and XYZ members consistently, even across collection levels.
     *
     * @param string $document GeoJSON collection with mixed dimensions
     * @param bool   $mutable  requested mutability
     */
    #[DataProvider('mixedCollectionDimensions')]
    public function testRejectMixedCollectionDimensions(string $document, bool $mutable): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('GeoJSON GeometryCollection members must use the same coordinate dimension.'));
        new Decoder(new GeoJsonDecoderStrategy(['mutable' => $mutable]))->decode($document);
    }

    /**
     * Assert options on one object in a decoded graph.
     *
     * @param SpatialInterface $spatial decoded object
     * @param int              $srid    expected SRID
     * @param SpatialModelEnum $family  expected spatial family
     * @param bool             $mutable expected mutability
     */
    private function assertOutput(SpatialInterface $spatial, int $srid, SpatialModelEnum $family, bool $mutable): void
    {
        self::assertSame($srid, $spatial->getSrid());
        self::assertSame($family, $spatial->getFamily());
        self::assertSame($mutable, $spatial instanceof MutableSpatialInterface);
    }
}
