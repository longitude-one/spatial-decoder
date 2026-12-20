# Agent instructions

- Keep production code in `lib/` and tests in `tests/`. Follow [CONTRIBUTING.md](CONTRIBUTING.md).
- Preserve PHP `^8.4` and Spatial Types `^1.0.1` compatibility. Use PHPUnit `^13.4.7`.
- Run `composer test` and `git diff --check` before handing off changes.
- Keep coverage and PHP quality checks on the PHP 8.4 job. Run PHP 8.6 tests without coverage.
