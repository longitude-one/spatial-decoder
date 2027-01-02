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

namespace LongitudeOne\SpatialDecoder\Tests\Functional\SqlServer;

use LongitudeOne\SpatialCore\Enum\SpatialModelEnum;
use LongitudeOne\SpatialDecoder\Decoder;
use LongitudeOne\SpatialDecoder\Exception\InvalidArgumentException;
use LongitudeOne\SpatialDecoder\Strategy\EwktDecoderStrategy;
use LongitudeOne\SpatialDecoder\Strategy\SqlServerGeographyDecoderStrategy;
use LongitudeOne\SpatialDecoder\Strategy\SqlServerGeometryDecoderStrategy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Decode frozen SQL Server Serialize() results through the public entry point. */
final class SqlServerNativeTest extends TestCase
{
    /** @return iterable<string, array{SpatialModelEnum, string, int, string}> */
    public static function fixtures(): iterable
    {
        $contents = file_get_contents(__DIR__.'/fixtures.json');
        self::assertIsString($contents);
        $corpus = json_decode($contents, true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($corpus);
        self::assertIsArray($corpus['rows']);
        foreach ($corpus['rows'] as $fixture) {
            self::assertIsArray($fixture);
            self::assertIsString($fixture['name']);
            self::assertIsString($fixture['wkt']);
            self::assertIsInt($fixture['srid']);
            self::assertIsString($fixture['hex']);
            $bytes = hex2bin($fixture['hex']);
            self::assertIsString($bytes);
            $family = match ($fixture['family']) {
                'geometry' => SpatialModelEnum::GEOMETRY,
                'geography' => SpatialModelEnum::GEOGRAPHY,
                default => self::fail('Unknown SQL Server fixture family.'),
            };

            yield $fixture['name'] => [$family, $fixture['wkt'], $fixture['srid'], $bytes];
        }
    }

    /** Verify the 56 baseline fixtures exist regardless of additional edge cases. */
    public function testBaselineCoverage(): void
    {
        $names = array_keys(iterator_to_array(self::fixtures()));
        foreach (['geometry', 'geography'] as $family) {
            foreach (['Point', 'LineString', 'Polygon', 'MultiPoint', 'MultiLineString', 'MultiPolygon', 'GeometryCollection'] as $type) {
                foreach (['XY', 'XYZ', 'XYM', 'XYZM'] as $layout) {
                    self::assertContains("{$family}-{$type}-{$layout}", $names);
                }
            }
        }
    }

    /**
     * Compare complete graphs with the SQL constructor text after applying WKT dimension markers.
     *
     * @param SpatialModelEnum $family native SQL Server family
     * @param string           $wkt    SQL Server constructor text
     * @param int              $srid   native SRID
     * @param string           $bytes  captured Serialize() result
     */
    #[DataProvider('fixtures')]
    public function testServerFixture(SpatialModelEnum $family, string $wkt, int $srid, string $bytes): void
    {
        $name = $this->dataName();
        self::assertIsString($name);
        if (\in_array($name, [
            'geometry-invalid-polygon',
            'geometry-mixed-z',
            'geometry-mixed-m',
            'geography-larger-than-hemisphere',
            'geography-fullglobe',
            'geometry-curve',
        ], true)) {
            $this->expectException(InvalidArgumentException::class);
            $this->decoder($family, false)->decode($bytes);

            return;
        }

        $wkt = $this->standardWkt($wkt, $name);
        foreach ([false, true] as $mutable) {
            $actual = $this->decoder($family, $mutable)->decode($bytes);
            $expected = new EwktDecoderStrategy(['mode' => $family, 'mutable' => $mutable])->decode("SRID={$srid};{$wkt}");
            self::assertEquals($expected, $actual);
        }
    }

    /**
     * @param SpatialModelEnum $family  native SQL Server family
     * @param bool             $mutable expected output mutability
     */
    private function decoder(SpatialModelEnum $family, bool $mutable): Decoder
    {
        return new Decoder(SpatialModelEnum::GEOGRAPHY === $family
            ? new SqlServerGeographyDecoderStrategy(['mutable' => $mutable])
            : new SqlServerGeometryDecoderStrategy(['mutable' => $mutable]));
    }

    /**
     * Convert SQL Server constructor syntax into the corresponding standard WKT form.
     *
     * @param string $wkt  SQL Server constructor text
     * @param string $name corpus name identifying the expected coordinate dimension
     */
    private function standardWkt(string $wkt, string $name): string
    {
        $layout = substr($name, (int) strrpos($name, '-') + 1);
        $modifier = match ($layout) {
            'XYZ' => 'Z',
            'XYM' => 'M',
            'XYZM' => 'ZM',
            default => '',
        };
        $wkt = str_replace(' NULL', '', $wkt);
        if ('' === $modifier) {
            return $wkt;
        }
        $normalized = preg_replace('/([A-Z]+)\(/', '$1 '.$modifier.' (', $wkt);
        self::assertIsString($normalized);

        return $normalized;
    }
}
