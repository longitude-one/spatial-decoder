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

use LongitudeOne\SpatialDecoder\Decoder;
use LongitudeOne\SpatialDecoder\Strategy\GeoJson\GeoJsonGeometryDecoder;
use LongitudeOne\SpatialDecoder\Strategy\GeoJsonDecoderStrategy;
use LongitudeOne\SpatialTypes\Interfaces\SpatialInterface;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\GeometryCollectionImmutable as GeometryCollection;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\LineStringImmutable as LineString;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\MultiLineStringImmutable as MultiLineString;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\MultiPointImmutable as MultiPoint;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\MultiPolygonImmutable as MultiPolygon;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\PointImmutable as Point;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\PolygonImmutable as Polygon;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** RFC 7946 Appendix A examples decoded through the public façade. */
#[CoversClass(GeoJsonDecoderStrategy::class)]
#[CoversClass(GeoJsonGeometryDecoder::class)]
final class GeoJsonRfcExamplesTest extends TestCase
{
    /**
     * RFC 7946 Appendix A.1 to A.7, with expected objects constructed independently.
     *
     * @return iterable<string, array{string, SpatialInterface}>
     */
    public static function rfcGeometryDocuments(): iterable
    {
        $exterior = [[100.0, 0.0], [101.0, 0.0], [101.0, 1.0], [100.0, 1.0], [100.0, 0.0]];
        $hole = [[100.8, 0.8], [100.8, 0.2], [100.2, 0.2], [100.2, 0.8], [100.8, 0.8]];

        yield 'A.1 Point' => ['{"type":"Point","coordinates":[100.0,0.0]}', new Point(100.0, 0.0, 4326)];
        yield 'A.2 LineString' => ['{"type":"LineString","coordinates":[[100.0,0.0],[101.0,1.0]]}', new LineString([[100.0, 0.0], [101.0, 1.0]], 4326)];
        yield 'A.3 Polygon with hole' => [
            '{"type":"Polygon","coordinates":[[[100.0,0.0],[101.0,0.0],[101.0,1.0],[100.0,1.0],[100.0,0.0]],[[100.8,0.8],[100.8,0.2],[100.2,0.2],[100.2,0.8],[100.8,0.8]]]}',
            new Polygon([$exterior, $hole], 4326),
        ];
        yield 'A.4 MultiPoint' => ['{"type":"MultiPoint","coordinates":[[100.0,0.0],[101.0,1.0]]}', new MultiPoint([[100.0, 0.0], [101.0, 1.0]], 4326)];
        yield 'A.5 MultiLineString' => [
            '{"type":"MultiLineString","coordinates":[[[100.0,0.0],[101.0,1.0]],[[102.0,2.0],[103.0,3.0]]]}',
            new MultiLineString([[[100.0, 0.0], [101.0, 1.0]], [[102.0, 2.0], [103.0, 3.0]]], 4326),
        ];
        yield 'A.6 MultiPolygon' => [
            '{"type":"MultiPolygon","coordinates":[[[[102.0,2.0],[103.0,2.0],[103.0,3.0],[102.0,3.0],[102.0,2.0]]],[[[100.0,0.0],[101.0,0.0],[101.0,1.0],[100.0,1.0],[100.0,0.0]],[[100.2,0.2],[100.2,0.8],[100.8,0.8],[100.8,0.2],[100.2,0.2]]]]}',
            new MultiPolygon([[[[102.0, 2.0], [103.0, 2.0], [103.0, 3.0], [102.0, 3.0], [102.0, 2.0]]], [$exterior, [[100.2, 0.2], [100.2, 0.8], [100.8, 0.8], [100.8, 0.2], [100.2, 0.2]]]], 4326),
        ];
        yield 'A.7 GeometryCollection' => [
            '{"type":"GeometryCollection","geometries":[{"type":"Point","coordinates":[100.0,0.0]},{"type":"LineString","coordinates":[[101.0,0.0],[102.0,1.0]]}]}',
            new GeometryCollection(4326, [new Point(100.0, 0.0, 4326), new LineString([[101.0, 0.0], [102.0, 1.0]], 4326)]),
        ];
    }

    /**
     * Match the objects from independent Appendix A coordinate and type expectations.
     *
     * @param string           $document RFC 7946 geometry
     * @param SpatialInterface $expected independently constructed object
     */
    #[DataProvider('rfcGeometryDocuments')]
    public function testRfcDocument(string $document, SpatialInterface $expected): void
    {
        self::assertEquals($expected, new Decoder(new GeoJsonDecoderStrategy())->decode($document));
    }
}
