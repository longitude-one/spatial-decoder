# Tests

The test suite uses PHPUnit `^13.4.7`. CI runs it on PHP 8.4, 8.5, and 8.6.
PHP 8.6 is tested with Symfony `^8.0` without coverage.
Run all commands from the repository root.

## Setup

```bash
composer install
```

## Run tests

Run the complete suite without coverage:

```bash
composer test
```

Run a specific test class or method, replacing `ExampleTest` with its name:

```bash
composer test -- --filter ExampleTest
```

## PostGIS interoperability

The [EWKB corpus](Functional/Postgis/Ewkb/README.md) records exact PostGIS bytes,
generation SQL, version metadata and complete expected graphs. Its tests run
offline; optional regeneration against PostGIS is documented separately.

## Coverage

With PCOV installed, generate coverage reports and check the configured threshold:

```bash
composer coverage
composer coverage-check
```

Reports are available in `build/coverage/`, including HTML in
`build/coverage/html/index.html`.

## Contributing

Cover behavior changes and add a regression test for each bug fix.
Run the complete suite before each commit.

See [Quality tools](../quality/README.md) for checks required before submitting
a merge request.
