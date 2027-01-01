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

use LongitudeOne\SpatialCore\Enum\SpatialModelEnum;
use LongitudeOne\SpatialDecoder\Decoder;
use LongitudeOne\SpatialDecoder\Exception\InvalidArgumentException;
use LongitudeOne\SpatialDecoder\Strategy\SqlServerGeographyDecoderStrategy;
use LongitudeOne\SpatialDecoder\Strategy\SqlServerGeometryDecoderStrategy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Malformed native input must fail through the decoder's argument exception. */
final class SqlServerNativeRejectionTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function malformedValues(): iterable
    {
        $point = pack('VCCee', 4326, 1, 0x0C, 2, 48);
        yield 'missing SRID and payload' => [''];
        yield 'native NULL marker' => [pack('V', 0xFFFFFFFF)];
        yield 'hex text' => [bin2hex($point)];
        yield 'version 0' => [substr_replace($point, "\x00", 4, 1)];
        yield 'unknown version' => [substr_replace($point, "\xFF", 4, 1)];
        yield 'reserved flag' => [substr_replace($point, "\x2C", 5, 1)];
        yield 'conflicting optimizations' => [substr_replace($point, "\x1C", 5, 1)];
        yield 'invalid flag' => [substr_replace($point, "\x08", 5, 1)];
        yield 'truncated optimized point' => [substr($point, 0, -1)];
        yield 'unexpected trailing byte' => [$point."\x00"];
        yield 'non-finite XY' => [pack('VCCee', 4326, 1, 0x0C, \INF, 48)];
        yield 'absurd point count' => [pack('VCCV', 4326, 1, 4, 0xFFFFFFFF)];
        yield 'absurd figure count' => [pack('VCCVV', 4326, 1, 4, 0, 0xFFFFFFFF)];
        yield 'absurd shape count' => [pack('VCCVVV', 4326, 1, 4, 0, 0, 0xFFFFFFFF)];
        yield 'missing root' => [pack('VCCVVV', 4326, 1, 4, 0, 0, 0)];

        $prefix = pack('VCCVeeV', 4326, 1, 4, 1, 2, 48, 1);
        $figure = pack('CV', 1, 0);
        $root = pack('VVC', 0xFFFFFFFF, 0, 7);
        $child = pack('VVC', 0, 0, 1);
        $shapeCount = pack('V', 2);
        yield 'invalid figure attribute' => [$prefix.pack('CV', 0xFF, 0).$shapeCount.$root.$child];
        yield 'point offset beyond array' => [$prefix.pack('CV', 1, 1).$shapeCount.$root.$child];
        yield 'figure offset beyond array' => [$prefix.$figure.$shapeCount.$root.pack('VVC', 0, 1, 1)];
        yield 'figure attribute does not describe stroke' => [$prefix.pack('CV', 2, 0).$shapeCount.$root.$child];
        yield 'root has a parent' => [$prefix.$figure.$shapeCount.pack('VVC', 1, 0, 7).$child];
        yield 'missing parent' => [$prefix.$figure.$shapeCount.$root.pack('VVC', 0xFFFFFFFF, 0, 1)];
        yield 'self-parent cycle' => [$prefix.$figure.$shapeCount.$root.pack('VVC', 1, 0, 1)];
        yield 'collection with incompatible child' => [$prefix.$figure.$shapeCount.pack('VVC', 0xFFFFFFFF, 0, 5).$child];
        yield 'collection figure disagrees with child' => [$prefix.$figure.$shapeCount.pack('VVC', 0xFFFFFFFF, 0xFFFFFFFF, 7).$child];
        yield 'overlapping shape figures' => [$prefix.$figure.pack('V', 3).$root.$child.$child];
        yield 'orphan figure' => [$prefix.$figure.pack('VVVC', 1, 0xFFFFFFFF, 0xFFFFFFFF, 1)];
        yield 'unknown shape type' => [$prefix.$figure.$shapeCount.$root.pack('VVC', 0, 0, 0xFF)];
        yield 'truncated shape' => [$prefix.$figure.$shapeCount.$root.substr($child, 0, -1)];
    }

    /** The selected strategy controls family and axis order even when IDs coincide. */
    public function testFamilyIsSelectedByStrategy(): void
    {
        $bytes = pack('VCCee', 4326, 1, 0x0C, 48, 2);
        $geometry = new Decoder(new SqlServerGeometryDecoderStrategy())->decode($bytes);
        $geography = new Decoder(new SqlServerGeographyDecoderStrategy())->decode($bytes);

        self::assertSame(SpatialModelEnum::GEOMETRY, $geometry->getFamily());
        self::assertSame([48.0, 2.0], $geometry->toArray());
        self::assertSame(SpatialModelEnum::GEOGRAPHY, $geography->getFamily());
        self::assertSame([2.0, 48.0], $geography->toArray());
    }

    /** Latitude must fit the documented range before object construction. */
    public function testRejectGeographyLatitudeOutsideRange(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Decoder(new SqlServerGeographyDecoderStrategy())->decode(pack('VCCee', 4326, 1, 0x0C, 91, 2));
    }

    /** Explicit zero is valid in Geometry. Geography requires a native geographic SRID. */
    public function testRejectGeographySridZero(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Decoder(new SqlServerGeographyDecoderStrategy())->decode(pack('VCCee', 0, 1, 0x0C, 48, 2));
    }

    /**
     * @param string $bytes malformed native spatial bytes
     */
    #[DataProvider('malformedValues')]
    public function testRejectMalformedValue(string $bytes): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Decoder(new SqlServerGeometryDecoderStrategy())->decode($bytes);
    }

    /** Preserve signed Geometry SRIDs rather than interpreting them as unsigned identifiers. */
    public function testSignedGeometrySrid(): void
    {
        $geometry = new Decoder(new SqlServerGeometryDecoderStrategy())->decode(pack('VCCee', 0xFFFFFFFE, 1, 0x0C, 2, 48));

        self::assertSame(-2, $geometry->getSrid());
    }
}
