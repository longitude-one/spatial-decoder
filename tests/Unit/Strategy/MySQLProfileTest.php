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
use LongitudeOne\SpatialDecoder\Strategy\MariaDbDecoderStrategy;
use LongitudeOne\SpatialDecoder\Strategy\MySQLDecoderStrategy;
use LongitudeOne\SpatialTypes\Interfaces\CollectionInterface;
use LongitudeOne\SpatialTypes\Interfaces\MutableSpatialInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Verify the shared representation boundary of raw MySQL and MariaDB column values. */
final class MySQLProfileTest extends TestCase
{
    private const string PARIS_POINT = '0101000000cdcccccccccc0240ae47e17a146e4840';

    /** @return iterable<string, array{string}> invalid column values */
    public static function invalidInputs(): iterable
    {
        $prefix = pack('V', 4326);
        $collection = pack('CVV', 1, 7, 1);
        $point = pack('CVee', 1, 1, 2.35, 48.86);
        yield 'short prefix' => ["\0\0\0"];
        yield 'trailing bytes' => [$prefix.$point."\0"];
        $invalid = [
            'big endian' => pack('CN', 0, 1).pack('EE', 2.35, 48.86),
            'unknown order' => pack('CV', 2, 1),
            'curve' => pack('CV', 1, 8),
            'dimension' => pack('CV', 1, 1001),
            'EWKB flag' => pack('CV', 1, 0x20000001),
            'empty point' => pack('CVee', 1, 1, \NAN, \NAN),
            'empty line vertex' => pack('CVVeeee', 1, 2, 2, \NAN, \NAN, 1, 2),
            'empty ring vertex' => pack('CVVVeeeeeeee', 1, 3, 1, 4, 0, 0, \NAN, \NAN, 2, 1, 0, 0),
            'truncated point' => substr($point, 0, -1),
            'impossible count' => pack('CVV', 1, 2, 0xFFFFFFFF),
            'wrong member' => pack('CVV', 1, 5, 1).$point,
        ];
        foreach (range(2, 6) as $type) {
            $invalid['empty type '.$type] = pack('CVV', 1, $type, 0);
        }
        foreach ($invalid as $name => $body) {
            yield $name => [$prefix.$body];
            yield 'nested '.$name => [$prefix.$collection.$body];
        }
    }

    /** @return iterable<string, array{SpatialModelEnum, bool}> output configurations */
    public static function outputOptions(): iterable
    {
        yield 'immutable Geometry' => [SpatialModelEnum::GEOMETRY, false];
        yield 'mutable Geometry' => [SpatialModelEnum::GEOMETRY, true];
        yield 'immutable Geography' => [SpatialModelEnum::GEOGRAPHY, false];
        yield 'mutable Geography' => [SpatialModelEnum::GEOGRAPHY, true];
    }

    /**
     * Check the representation and options throughout a nested collection.
     *
     * @param SpatialModelEnum $mode    expected spatial family
     * @param bool             $mutable expected mutability
     */
    #[DataProvider('outputOptions')]
    public function testNestedCollection(SpatialModelEnum $mode, bool $mutable): void
    {
        // GEOMETRYCOLLECTION (GEOMETRYCOLLECTION (POINT (2.35 48.86)))
        $data = pack('H*', 'e6100000010700000001000000010700000001000000'.self::PARIS_POINT);
        $options = ['mode' => $mode, 'mutable' => $mutable];
        $mysql = new Decoder(new MySQLDecoderStrategy($options));
        $collection = new Decoder(new MariaDbDecoderStrategy($options))->decode($data);
        self::assertEquals($mysql->decode($data), $collection);
        self::assertInstanceOf(CollectionInterface::class, $collection);
        self::assertCount(1, $collection->getElements());
        [$nested] = array_values($collection->getElements());
        self::assertInstanceOf(CollectionInterface::class, $nested);
        self::assertCount(1, $nested->getElements());
        [$point] = array_values($nested->getElements());
        self::assertSame(GeometryTypeEnum::POINT, $point->getType());
        self::assertSame([[[2.35, 48.86]]], $collection->toArray());
        foreach ([$collection, $nested, $point] as $spatial) {
            self::assertSame(CoordinateDimensionEnum::XY, $spatial->getDimension());
            self::assertSame(4326, $spatial->getSrid());
            self::assertSame($mode, $spatial->getFamily());
            self::assertSame($mutable, $spatial instanceof MutableSpatialInterface);
        }
    }

    /**
     * Verify configured output using the fixed Paris point from the Encoder corpus.
     *
     * @param SpatialModelEnum $mode    expected spatial family
     * @param bool             $mutable expected mutability
     */
    #[DataProvider('outputOptions')]
    public function testOutputConfiguration(SpatialModelEnum $mode, bool $mutable): void
    {
        $options = ['mode' => $mode, 'mutable' => $mutable];
        $mysql = new Decoder(new MySQLDecoderStrategy($options));
        $mariaDb = new Decoder(new MariaDbDecoderStrategy($options));
        foreach ([0, 4326] as $srid) {
            $data = pack('V', $srid).pack('H*', self::PARIS_POINT);
            $result = $mariaDb->decode($data);
            self::assertEquals($mysql->decode($data), $result);
            self::assertSame(GeometryTypeEnum::POINT, $result->getType());
            self::assertSame(CoordinateDimensionEnum::XY, $result->getDimension());
            self::assertSame($srid, $result->getSrid());
            self::assertSame($mode, $result->getFamily());
            self::assertSame($mutable, $result instanceof MutableSpatialInterface);
            self::assertSame([2.35, 48.86], $result->toArray());
        }
    }

    /** @param string $data rejected binary value */
    #[DataProvider('invalidInputs')]
    public function testRejectionAndReuse(string $data): void
    {
        foreach ([new MySQLDecoderStrategy(), new MariaDbDecoderStrategy()] as $strategy) {
            $decoder = new Decoder($strategy);
            try {
                $decoder->decode($data);
                self::fail('Expected invalid column data to be rejected.');
            } catch (InvalidArgumentException) {
                self::assertSame(0, $decoder->decode(pack('H*', '00000000010700000000000000'))->getSrid());
            }
        }
    }
}
