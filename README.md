# Spatial Decoder

[![Release](https://img.shields.io/github/v/release/longitude-one/spatial-decoder?include_prereleases&sort=semver&label=release)](https://github.com/longitude-one/spatial-decoder/releases)
[![PHP](https://img.shields.io/packagist/php-v/longitude-one/spatial-decoder?label=php)](https://packagist.org/packages/longitude-one/spatial-decoder)
[![License](https://img.shields.io/packagist/l/longitude-one/spatial-decoder)](https://github.com/longitude-one/spatial-decoder/blob/main/LICENSE)
[![CI](https://github.com/longitude-one/spatial-decoder/actions/workflows/ci.yml/badge.svg)](https://github.com/longitude-one/spatial-decoder/actions/workflows/ci.yml)
[![Coverage](https://codecov.io/gh/longitude-one/spatial-decoder/branch/main/graph/badge.svg)](https://codecov.io/gh/longitude-one/spatial-decoder/tree/main)
[![Monthly downloads](https://img.shields.io/packagist/dm/longitude-one/spatial-decoder)](https://packagist.org/packages/longitude-one/spatial-decoder)
[![Documentation](https://img.shields.io/badge/docs-v1-blue)](https://www.longitude-one.fr/spatial-decoder/v1/index.html)

Decode serialized spatial data into LongitudeOne spatial objects.
Choose a strategy for the input format, then validate the resulting geometry explicitly
when your application requires geometric validity.

## Version support

Use the stable 1.x series for new applications. It receives active support through 31 December 2027
and security fixes through 31 December 2028.
The next major, 2.x, is forecast for 2028.

## Installation

```bash
composer require longitude-one/spatial-decoder:^1.0.0
```

Requires PHP 8.4 or later. Composer installs the compatible dependencies automatically.

The development branch requires Spatial Core `^2.0.0` and Spatial Types `^1.0.1`.
When upgrading from RC.2 to this branch, change imports of
Core enums, including `SpatialModelEnum` for the `mode` option, from
`LongitudeOne\Core\Enum` to `LongitudeOne\SpatialCore\Enum`.
Use the new namespace for enum types in your own signatures and comparisons
with values returned by decoded objects.

## Usage

```php
use LongitudeOne\SpatialDecoder\Decoder;
use LongitudeOne\SpatialDecoder\Strategy\WktDecoderStrategy;

$decoder = new Decoder(new WktDecoderStrategy());
$point = $decoder->decode('POINT (1 2)');

// $point->toArray() === [1, 2]
```

## Documentation

Read the [official documentation](https://www.longitude-one.fr/spatial-decoder/v1/index.html).

See the [decoding guide](docs/decoding.md) for EWKT, EWKB, WKB geometries, curves, dimensions and unsupported types.

- [Decode WKB in PHP](https://github.com/longitude-one/spatial-docs/blob/main/docs/spatial-decoder/v1/wkb-decoding.md)
- [Migrate from wkb-parser](https://github.com/longitude-one/wkb-parser/blob/main/MIGRATION.md)

## Input formats

Built-in strategies decode WKT and EWKT, plus XY, XYZ, XYM and XYZM Points, LineStrings
and Polygons, MultiPoint, MultiLineString, MultiPolygon, CircularString, CompoundCurve, Triangle and nested GeometryCollection
in raw WKB (both byte orders), including EMPTY geometries. PolyhedralSurface supports XYZ and XYZM only.
Other WKB geometry types are not yet supported. EWKB supports the same types and dimensions, with optional SRIDs at every geometry header.
See [EWKB decoding](docs/decoding.md#ewkb-decoding) for its limits.
Use `GeoJsonDecoderStrategy` for JSON strings containing the seven RFC 7946 geometry types in XY or XYZ. See [GeoJSON decoding](docs/decoding.md#geojson-decoding).
Use `MySQLDecoderStrategy` for supported MySQL internal binary values. See [MySQL spatial columns](docs/decoding.md#mysql-spatial-columns).

Use `SqlServerGeometryDecoderStrategy` or `SqlServerGeographyDecoderStrategy` for raw SQL Server native spatial values.
See [SQL Server native spatial columns](docs/decoding.md#sql-server-native-spatial-columns).

### MariaDB spatial columns

Select the raw column with `SELECT location FROM places WHERE id = 1` and
pass the returned binary string to `MariaDbDecoderStrategy`.

```php
use LongitudeOne\SpatialDecoder\Decoder;
use LongitudeOne\SpatialDecoder\Strategy\MariaDbDecoderStrategy;

$geometry = (new Decoder(new MariaDbDecoderStrategy()))->decode($row['location']);
$srid = $geometry->getSrid();
```

Use `WkbDecoderStrategy` if the query selects `ST_AsWKB(location)` or
`ST_AsBinary(location)`. See [MariaDB spatial columns](docs/decoding.md#mariadb-spatial-columns).

## Decoding and geometric validation

By default, built-in strategies produce immutable objects, including collection members,
independently of the shared factory's mutable/immutable mode.
See [Strategy configuration](docs/strategy-configuration.md) to select Geography or mutable output.

The decoder checks syntax, numeric ordinates, dimensions and supported types.
Each format has its own structural requirements. Use geometric validation when
your application needs to verify the decoded geometry. See the [validation boundary](docs/decoding.md#decoding-and-geometric-validation).

## Contributing

See [Contributing](CONTRIBUTING.md) for development setup, checks and contribution guidelines.
