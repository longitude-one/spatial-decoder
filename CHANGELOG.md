# Changelog

All notable changes to this project will be documented in this file. See [commit-and-tag-version](https://github.com/absolute-version/commit-and-tag-version) for commit guidelines.

## 1.0.0-RC.3 (2026-12-20)

### Breaking changes

* Adopt Spatial Core 2. Core enums used by Decoder now live under `LongitudeOne\SpatialCore\Enum` ([#117](https://github.com/longitude-one/spatial-decoder/pull/117)).

### Build and release tooling

* Require Spatial Types 1.0.1 or later and test PHP 8.6 ([#118](https://github.com/longitude-one/spatial-decoder/pull/118)).
* Verify coordinated release candidates before tagging ([#119](https://github.com/longitude-one/spatial-decoder/pull/119)).

## 1.0.0-RC.2 (2026-12-12)

### ✨ New Features — 1.0.0-RC.2

* Add DecoderExceptionInterface and InvalidArgumentException classes ([168fe0f](https://github.com/longitude-one/spatial-decoder/commit/168fe0f8f264b3e339f52f5ec79f19eb6a3859ce))
* Add NotYetImplementedException for unimplemented spatial types ([f8ace03](https://github.com/longitude-one/spatial-decoder/commit/f8ace03ceb2048d1cde5f4425db1405915160661))
* add strategy configuration via Symfony OptionsResolver ([83a8570](https://github.com/longitude-one/spatial-decoder/commit/83a85701e32c928521225143f3e233af8fa1780a))
* Add support for EWKT triangle and polyhedral surface parsing with tests ([2647de2](https://github.com/longitude-one/spatial-decoder/commit/2647de2ead32d23e3a30ff9494653904c979a828))
* Add WKT decoding support ([fefa4dd](https://github.com/longitude-one/spatial-decoder/commit/fefa4dda3c193cc065b85c5abc2aaf57d9ad8e45))
* decode CircularString in WKT and EWKT ([ee4f1ee](https://github.com/longitude-one/spatial-decoder/commit/ee4f1ee52af7fda0037b374a9e8e6b2bbe21a0cf))
* decode CompoundCurve in WKT and EWKT ([60cf1b9](https://github.com/longitude-one/spatial-decoder/commit/60cf1b938cd35ed2465daa4bcce32771391c791f))
* Decode EWKT with root spatial references ([ecabf94](https://github.com/longitude-one/spatial-decoder/commit/ecabf94684da2d93acaf37d599532b7b8b90d850))
* **dependencies:** upgrade to Spatial types release candidate ([ef9d8f8](https://github.com/longitude-one/spatial-decoder/commit/ef9d8f87bba0b3addabd1dabff2f3585a479bf17))
* Enhance lexer to report unimplemented spatial types and update dependencies ([d1e8cda](https://github.com/longitude-one/spatial-decoder/commit/d1e8cdaeefc3633231aa9dc23f5390009899961b))
* Enhance WktParser to create detailed InvalidArgumentExceptions with sanitized input ([2316b67](https://github.com/longitude-one/spatial-decoder/commit/2316b672eb5b69ba683208b6ade62eb1eb883d24))
* **geojson:** decode geometry objects ([bfc0a8f](https://github.com/longitude-one/spatial-decoder/commit/bfc0a8f776216b1823fb245aa5ed4cf94b0fecac))
* Implement Decoder and DecoderInterface with strategy pattern ([53a9e47](https://github.com/longitude-one/spatial-decoder/commit/53a9e477dd624b4270294c79eb7d3a01ab68356d))
* Implement EWKT dimensional representation support and add tests ([7938a52](https://github.com/longitude-one/spatial-decoder/commit/7938a52915eab4b5c22875b111c497e94b107326))
* Implement WKT decoding strategy with Lexer and WktParser, and add tests for decoding functionality ([0662825](https://github.com/longitude-one/spatial-decoder/commit/0662825c29c0f8b74d9ec48a3a98ba6c49df073e))
* Introduce typed strategy contracts for decoding and enhance decode method to support multiple input types ([0ad5e65](https://github.com/longitude-one/spatial-decoder/commit/0ad5e6534206f6f6396853fdb97ffb4c10d8e838))
* **mariadb:** decode raw spatial columns ([f12d007](https://github.com/longitude-one/spatial-decoder/commit/f12d007763b9eb3e0d9f22e275511e5485b7e7cd))
* preserve WKB Point dimensions and EMPTY values ([2a541e9](https://github.com/longitude-one/spatial-decoder/commit/2a541e9cf1fd0bc4fc4effbe4986cf7d3cc4f000))
* reject non-instantiable geometry types with a dedicated exception ([9dc1bd7](https://github.com/longitude-one/spatial-decoder/commit/9dc1bd7d1cb154928f85050656a94380a9e05334))
* **sql-server:** decode native geometry and geography ([b201174](https://github.com/longitude-one/spatial-decoder/commit/b201174cec7768c5dcd54675f3b4d175befa46d2))
* **wkb:** decode circular strings and compound curves ([5b9187c](https://github.com/longitude-one/spatial-decoder/commit/5b9187cf1f4d3f20d8f1b7a50834fb9185a78a43))
* **wkb:** decode LineString and Polygon geometries ([d3ec052](https://github.com/longitude-one/spatial-decoder/commit/d3ec0529448f0a78cb3b3cf6f9ceaed805f8c6e0))
* **wkb:** decode multi-geometries and nested collections ([6140fed](https://github.com/longitude-one/spatial-decoder/commit/6140fedcc31ed9753a2da1d820ee8fe40b328c16))
* **wkb:** decode non-empty XY Points through Decoder ([7f9bbc3](https://github.com/longitude-one/spatial-decoder/commit/7f9bbc3df399444c81b6838bc75c74987987b8a3))
* **wkb:** decode Triangle and PolyhedralSurface geometries ([eb4f303](https://github.com/longitude-one/spatial-decoder/commit/eb4f303f042f7747d9829e8271473ec252990e54))
* WKT for multi-polygons and polygons ([8438802](https://github.com/longitude-one/spatial-decoder/commit/8438802d087aa307a5221a6c2784f11bb5578f29))
* WKT for MULTIPOINT and GEOMETRYCOLLECTION ([63b077e](https://github.com/longitude-one/spatial-decoder/commit/63b077e88bb6fa632194dce0003abb77a461d21a))

### 🐛 Bug Fixes — 1.0.0-RC.2

* **geojson:** reject coordinates on geometry collections ([8822777](https://github.com/longitude-one/spatial-decoder/commit/88227779afc2bf56329b927cc8e1656fe6b0c831))
* **geojson:** require one dimension per geometry collection ([9a94830](https://github.com/longitude-one/spatial-decoder/commit/9a94830153800abdf0abcca932e1f8cdc406c165))
* restrict WKT collection dimension inheritance to ancestors ([dbacf00](https://github.com/longitude-one/spatial-decoder/commit/dbacf00526c4abb25a34b8986c9b5b06c7003135))

### ♻️ Refactoring — 1.0.0-RC.2

* instantiation for improved readability ([141745e](https://github.com/longitude-one/spatial-decoder/commit/141745e4e13073565d183779434f33eed4a8f7ed))
* Move Lexer to Common namespace and update references in WKT parsers ([5445d26](https://github.com/longitude-one/spatial-decoder/commit/5445d26b949992fbf5a29e66125eef28fb65a73c))
* reorganize quality tools and update configuration files ([277d5d5](https://github.com/longitude-one/spatial-decoder/commit/277d5d59fec3b172786692eebfe9feee894d8b81))
* update CI configuration, improve coverage reporting, and enhance quality tool commands ([cd79b5f](https://github.com/longitude-one/spatial-decoder/commit/cd79b5f2f1d5e43d07ce510ed76386856f778410))
* Update decode method parameter type to allow string, array, or object ([543b18a](https://github.com/longitude-one/spatial-decoder/commit/543b18af441e4f82aadd7aa9382e933f71f412ce))
* **wkb:** adopt shared core enum correspondences ([0049450](https://github.com/longitude-one/spatial-decoder/commit/0049450061839539e6c1d3dcc4bba4731e6740d5))
* **wkb:** use ByteOrderEnum for WKB byte-order detection ([741759a](https://github.com/longitude-one/spatial-decoder/commit/741759abc066293ddc8af728e2ca4cb25f982f65))

### 📚 Documentation — 1.0.0-RC.2

* **EWKB:** expand EWKB decoding section with format comparison and failure guide ([cdf3df0](https://github.com/longitude-one/spatial-decoder/commit/cdf3df057d5f92953a0da0c32ffe8e522bb0edce))
* improve README formatting and restructure exception classes table ([5f3a4ad](https://github.com/longitude-one/spatial-decoder/commit/5f3a4ad4eb5a9df46c7f03dae7de6bdde90cbd53))
* link WKB decoding and migration guides ([781e444](https://github.com/longitude-one/spatial-decoder/commit/781e444a018c16aa94f6e9c0a493b818add99811))
* propose versioned EWKB compatibility contract ([910fd17](https://github.com/longitude-one/spatial-decoder/commit/910fd176dbffdeff6469fc913a6a4a0a3dc9447a))
* Readme file completed ([6bbac89](https://github.com/longitude-one/spatial-decoder/commit/6bbac891c79ef966f3cc8ef7cec7310cd913f164))
* record approved EWKB compatibility decisions ([c482eda](https://github.com/longitude-one/spatial-decoder/commit/c482eda1fa5ee439420e67e4f1b1cf54e60ca40c))
* update CONTRIBUTING.md and add README files for quality tools and tests ([a1c581c](https://github.com/longitude-one/spatial-decoder/commit/a1c581cc45a92312ae22f2d7a5636ea34640ad4b))

### 👷 CI/CD — 1.0.0-RC.2

* add dom extension to CI environment and composer dev dependencies ([77423b6](https://github.com/longitude-one/spatial-decoder/commit/77423b6b64cc3c6b3a47d0154645adc342b0cdbb))
* require integration validation before release tagging ([696ef0c](https://github.com/longitude-one/spatial-decoder/commit/696ef0c5178ebaa864c97db73c921518db751fcf))
* update CI configuration, add phpunit.ci.xml for coverage, and enhance documentation ([f9f243c](https://github.com/longitude-one/spatial-decoder/commit/f9f243c71a1cefa080b873c1ba26a2e3bf41aff0))
* Workflow CI added ([2e8a795](https://github.com/longitude-one/spatial-decoder/commit/2e8a795dc4c0675b4fb763debfa11e7fd2307160))

### 🔧 Maintenance — 1.0.0-RC.2

* Add pull request template for consistent contributions ([0a4036f](https://github.com/longitude-one/spatial-decoder/commit/0a4036f676f6f6cd9a0dbaf075a9472f8172274b))
* allow version range for longitude-one/spatial-types dependency ([0ab4418](https://github.com/longitude-one/spatial-decoder/commit/0ab4418aa18de860511077cbff965cb6384791e3))
* Composer file added ([73f9a09](https://github.com/longitude-one/spatial-decoder/commit/73f9a09bc5eda5c0347769ff38bceec1b4ae8979))
* Git files added ([992f75a](https://github.com/longitude-one/spatial-decoder/commit/992f75a9b124287661beec1f44e72e1a13005f21))
* refactor readme-version-updater to improve version extraction and update logic ([51a5bd3](https://github.com/longitude-one/spatial-decoder/commit/51a5bd3b288fa9ccaefee6e1230543c5e251b798))
* Reject SRIDs in the WKT Strategy ([30618e0](https://github.com/longitude-one/spatial-decoder/commit/30618e0fd6f5f24341970c9f86bc2c674814d6ab))
* **release:** v1.0.0-RC.1 🎉 ([470e5a8](https://github.com/longitude-one/spatial-decoder/commit/470e5a8e671715d35674feabf159751c11d2c96d))
* update .gitattributes to improve export-ignore rules and maintain consistency ([25e4be8](https://github.com/longitude-one/spatial-decoder/commit/25e4be8c00eab3e8a9d696862081f6314c2672e8))
* update .markdownlint.json to include line length configuration ([58510e8](https://github.com/longitude-one/spatial-decoder/commit/58510e8553d5cd7a44cde5f1292335e9477e89c1))
* update file headers to reflect project name and copyright information ([6e4b8b9](https://github.com/longitude-one/spatial-decoder/commit/6e4b8b9b9bca8ae1f3e8738ad38455211f0f11d4))
* update README and documentation for installation and decoding examples ([2f73fae](https://github.com/longitude-one/spatial-decoder/commit/2f73faecca169c815b93751c8d9d3b6619cedd76))
* update README installation command to allow version range and add versioning context to configuration ([b094f67](https://github.com/longitude-one/spatial-decoder/commit/b094f671d84076aac5caadc8aa118a19202522be))

### 📊​ Quality tools — 1.0.0-RC.2

* add blank line after opening PHP tag in coverage-check.php ([54c7aa9](https://github.com/longitude-one/spatial-decoder/commit/54c7aa95d524a8fc79a17bce5aded75f30da2e61))
* **PHP-cs-fixer:** enable PHPUnit 11.x migration rules in PHP-CS-Fixer ([225df38](https://github.com/longitude-one/spatial-decoder/commit/225df3886e4d2e01b5b23f1891a655709eba35e8))
* **PHP-CS-FIXER:** update PHP-CS-Fixer configuration ([92479b7](https://github.com/longitude-one/spatial-decoder/commit/92479b7940b09f5983681162a494b31abe40dc27))
* **PHP-Stan:** Update phpstan dependencies and clean up configuration files ([4a593f1](https://github.com/longitude-one/spatial-decoder/commit/4a593f1622cf7f9260ecdb8d88d28b0cdf32b48c))
* **PHPMD:** add naming ruleset to main and test configurations ([dc7bb2f](https://github.com/longitude-one/spatial-decoder/commit/dc7bb2fd76f985d2520b925dcc21120db9938dbd))
* **PHPMD:** migrate rulesets from XML to YAML format ([d9cd13c](https://github.com/longitude-one/spatial-decoder/commit/d9cd13c09f24ab3b62b6cff2ad45366d3a6fc816))
* **PHPMD:** update PHP and PHPUnit migration rules to use auto configuration ([a9aa798](https://github.com/longitude-one/spatial-decoder/commit/a9aa7987571995ad19b08366666c67d2e0bf4f3e))
* **PHPMD:** upgrade PHPMD to 3.0.0 ([8bdd6c3](https://github.com/longitude-one/spatial-decoder/commit/8bdd6c373cd30183ef6b9795ac1d17cb81876b49))
* Quality tools added ([c323bad](https://github.com/longitude-one/spatial-decoder/commit/c323bad61fa6b54668ac52e1d819f8272e338a82))

### 📗​ PHPUnit tests — 1.0.0-RC.2

* Add PHPUnit configuration and initial tests for Decoder class ([f180cda](https://github.com/longitude-one/spatial-decoder/commit/f180cda3a24546c869a347da2ebc2233f60ee64a))
* Add unit test for normalization of floating-point and textual token values in Lexer ([ca42e87](https://github.com/longitude-one/spatial-decoder/commit/ca42e87bcdead824905c23896997615630e457fd))
* cover compound curve dispatcher validation guards ([b962db6](https://github.com/longitude-one/spatial-decoder/commit/b962db689cc02e134cbe9a61b467882d51d1c0ae))
* Enhance test cases for WKT representations ([db5ad0e](https://github.com/longitude-one/spatial-decoder/commit/db5ad0e87876c6b7e343386f81f2e2c60f2113bd))
* **EWKB:** add offline PostGIS EWKB interoperability corpus ([6ed0f80](https://github.com/longitude-one/spatial-decoder/commit/6ed0f80ccfed41a5c61ec1b7bbb44a0d545929bb))
* Update coordinate dimension test cases with edge values for precision ([89685ba](https://github.com/longitude-one/spatial-decoder/commit/89685ba56084aaed12b5b0446c5b459acae75e53))
* **WKB:** add functional PostGIS integration test ([c87fec3](https://github.com/longitude-one/spatial-decoder/commit/c87fec3bc2509f29ba0242b2467ae525385ed753))
* **wkb:** migrate legacy parser compatibility scenarios ([77c73f2](https://github.com/longitude-one/spatial-decoder/commit/77c73f238e9c4c0a25a32fafd190de1f315f5bf6))
* **wkb:** verify consistent malformed input rejection ([c523f17](https://github.com/longitude-one/spatial-decoder/commit/c523f1727a101b38feae14f22f5f493e748bb675))

## 1.0.0-RC.1 (2026-12-09)

### ✨ New Features — 1.0.0-RC.1

* Add DecoderExceptionInterface and InvalidArgumentException classes ([168fe0f](https://github.com/longitude-one/spatial-decoder/commit/168fe0f8f264b3e339f52f5ec79f19eb6a3859ce))
* Add NotYetImplementedException for unimplemented spatial types ([f8ace03](https://github.com/longitude-one/spatial-decoder/commit/f8ace03ceb2048d1cde5f4425db1405915160661))
* add strategy configuration via Symfony OptionsResolver ([83a8570](https://github.com/longitude-one/spatial-decoder/commit/83a85701e32c928521225143f3e233af8fa1780a))
* Add support for EWKT triangle and polyhedral surface parsing with tests ([2647de2](https://github.com/longitude-one/spatial-decoder/commit/2647de2ead32d23e3a30ff9494653904c979a828))
* Add WKT decoding support ([fefa4dd](https://github.com/longitude-one/spatial-decoder/commit/fefa4dda3c193cc065b85c5abc2aaf57d9ad8e45))
* decode CircularString in WKT and EWKT ([ee4f1ee](https://github.com/longitude-one/spatial-decoder/commit/ee4f1ee52af7fda0037b374a9e8e6b2bbe21a0cf))
* decode CompoundCurve in WKT and EWKT ([60cf1b9](https://github.com/longitude-one/spatial-decoder/commit/60cf1b938cd35ed2465daa4bcce32771391c791f))
* Decode EWKT with root spatial references ([ecabf94](https://github.com/longitude-one/spatial-decoder/commit/ecabf94684da2d93acaf37d599532b7b8b90d850))
* **dependencies:** upgrade to Spatial types release candidate ([ef9d8f8](https://github.com/longitude-one/spatial-decoder/commit/ef9d8f87bba0b3addabd1dabff2f3585a479bf17))
* Enhance lexer to report unimplemented spatial types and update dependencies ([d1e8cda](https://github.com/longitude-one/spatial-decoder/commit/d1e8cdaeefc3633231aa9dc23f5390009899961b))
* Enhance WktParser to create detailed InvalidArgumentExceptions with sanitized input ([2316b67](https://github.com/longitude-one/spatial-decoder/commit/2316b672eb5b69ba683208b6ade62eb1eb883d24))
* **geojson:** decode geometry objects ([bfc0a8f](https://github.com/longitude-one/spatial-decoder/commit/bfc0a8f776216b1823fb245aa5ed4cf94b0fecac))
* Implement Decoder and DecoderInterface with strategy pattern ([53a9e47](https://github.com/longitude-one/spatial-decoder/commit/53a9e477dd624b4270294c79eb7d3a01ab68356d))
* Implement EWKT dimensional representation support and add tests ([7938a52](https://github.com/longitude-one/spatial-decoder/commit/7938a52915eab4b5c22875b111c497e94b107326))
* Implement WKT decoding strategy with Lexer and WktParser, and add tests for decoding functionality ([0662825](https://github.com/longitude-one/spatial-decoder/commit/0662825c29c0f8b74d9ec48a3a98ba6c49df073e))
* Introduce typed strategy contracts for decoding and enhance decode method to support multiple input types ([0ad5e65](https://github.com/longitude-one/spatial-decoder/commit/0ad5e6534206f6f6396853fdb97ffb4c10d8e838))
* **mariadb:** decode raw spatial columns ([f12d007](https://github.com/longitude-one/spatial-decoder/commit/f12d007763b9eb3e0d9f22e275511e5485b7e7cd))
* preserve WKB Point dimensions and EMPTY values ([2a541e9](https://github.com/longitude-one/spatial-decoder/commit/2a541e9cf1fd0bc4fc4effbe4986cf7d3cc4f000))
* reject non-instantiable geometry types with a dedicated exception ([9dc1bd7](https://github.com/longitude-one/spatial-decoder/commit/9dc1bd7d1cb154928f85050656a94380a9e05334))
* **wkb:** decode circular strings and compound curves ([5b9187c](https://github.com/longitude-one/spatial-decoder/commit/5b9187cf1f4d3f20d8f1b7a50834fb9185a78a43))
* **wkb:** decode LineString and Polygon geometries ([d3ec052](https://github.com/longitude-one/spatial-decoder/commit/d3ec0529448f0a78cb3b3cf6f9ceaed805f8c6e0))
* **wkb:** decode multi-geometries and nested collections ([6140fed](https://github.com/longitude-one/spatial-decoder/commit/6140fedcc31ed9753a2da1d820ee8fe40b328c16))
* **wkb:** decode non-empty XY Points through Decoder ([7f9bbc3](https://github.com/longitude-one/spatial-decoder/commit/7f9bbc3df399444c81b6838bc75c74987987b8a3))
* **wkb:** decode Triangle and PolyhedralSurface geometries ([eb4f303](https://github.com/longitude-one/spatial-decoder/commit/eb4f303f042f7747d9829e8271473ec252990e54))
* WKT for multi-polygons and polygons ([8438802](https://github.com/longitude-one/spatial-decoder/commit/8438802d087aa307a5221a6c2784f11bb5578f29))
* WKT for MULTIPOINT and GEOMETRYCOLLECTION ([63b077e](https://github.com/longitude-one/spatial-decoder/commit/63b077e88bb6fa632194dce0003abb77a461d21a))

### 🐛 Bug Fixes — 1.0.0-RC.1

* **geojson:** reject coordinates on geometry collections ([8822777](https://github.com/longitude-one/spatial-decoder/commit/88227779afc2bf56329b927cc8e1656fe6b0c831))
* **geojson:** require one dimension per geometry collection ([9a94830](https://github.com/longitude-one/spatial-decoder/commit/9a94830153800abdf0abcca932e1f8cdc406c165))
* restrict WKT collection dimension inheritance to ancestors ([dbacf00](https://github.com/longitude-one/spatial-decoder/commit/dbacf00526c4abb25a34b8986c9b5b06c7003135))

### ♻️ Refactoring — 1.0.0-RC.1

* instantiation for improved readability ([141745e](https://github.com/longitude-one/spatial-decoder/commit/141745e4e13073565d183779434f33eed4a8f7ed))
* Move Lexer to Common namespace and update references in WKT parsers ([5445d26](https://github.com/longitude-one/spatial-decoder/commit/5445d26b949992fbf5a29e66125eef28fb65a73c))
* reorganize quality tools and update configuration files ([277d5d5](https://github.com/longitude-one/spatial-decoder/commit/277d5d59fec3b172786692eebfe9feee894d8b81))
* update CI configuration, improve coverage reporting, and enhance quality tool commands ([cd79b5f](https://github.com/longitude-one/spatial-decoder/commit/cd79b5f2f1d5e43d07ce510ed76386856f778410))
* Update decode method parameter type to allow string, array, or object ([543b18a](https://github.com/longitude-one/spatial-decoder/commit/543b18af441e4f82aadd7aa9382e933f71f412ce))
* **wkb:** adopt shared core enum correspondences ([0049450](https://github.com/longitude-one/spatial-decoder/commit/0049450061839539e6c1d3dcc4bba4731e6740d5))
* **wkb:** use ByteOrderEnum for WKB byte-order detection ([741759a](https://github.com/longitude-one/spatial-decoder/commit/741759abc066293ddc8af728e2ca4cb25f982f65))

### 📚 Documentation — 1.0.0-RC.1

* **EWKB:** expand EWKB decoding section with format comparison and failure guide ([cdf3df0](https://github.com/longitude-one/spatial-decoder/commit/cdf3df057d5f92953a0da0c32ffe8e522bb0edce))
* improve README formatting and restructure exception classes table ([5f3a4ad](https://github.com/longitude-one/spatial-decoder/commit/5f3a4ad4eb5a9df46c7f03dae7de6bdde90cbd53))
* link WKB decoding and migration guides ([781e444](https://github.com/longitude-one/spatial-decoder/commit/781e444a018c16aa94f6e9c0a493b818add99811))
* propose versioned EWKB compatibility contract ([910fd17](https://github.com/longitude-one/spatial-decoder/commit/910fd176dbffdeff6469fc913a6a4a0a3dc9447a))
* Readme file completed ([6bbac89](https://github.com/longitude-one/spatial-decoder/commit/6bbac891c79ef966f3cc8ef7cec7310cd913f164))
* record approved EWKB compatibility decisions ([c482eda](https://github.com/longitude-one/spatial-decoder/commit/c482eda1fa5ee439420e67e4f1b1cf54e60ca40c))
* update CONTRIBUTING.md and add README files for quality tools and tests ([a1c581c](https://github.com/longitude-one/spatial-decoder/commit/a1c581cc45a92312ae22f2d7a5636ea34640ad4b))

### 👷 CI/CD — 1.0.0-RC.1

* add dom extension to CI environment and composer dev dependencies ([77423b6](https://github.com/longitude-one/spatial-decoder/commit/77423b6b64cc3c6b3a47d0154645adc342b0cdbb))
* require integration validation before release tagging ([696ef0c](https://github.com/longitude-one/spatial-decoder/commit/696ef0c5178ebaa864c97db73c921518db751fcf))
* update CI configuration, add phpunit.ci.xml for coverage, and enhance documentation ([f9f243c](https://github.com/longitude-one/spatial-decoder/commit/f9f243c71a1cefa080b873c1ba26a2e3bf41aff0))
* Workflow CI added ([2e8a795](https://github.com/longitude-one/spatial-decoder/commit/2e8a795dc4c0675b4fb763debfa11e7fd2307160))

### 🔧 Maintenance — 1.0.0-RC.1

* Add pull request template for consistent contributions ([0a4036f](https://github.com/longitude-one/spatial-decoder/commit/0a4036f676f6f6cd9a0dbaf075a9472f8172274b))
* allow version range for longitude-one/spatial-types dependency ([0ab4418](https://github.com/longitude-one/spatial-decoder/commit/0ab4418aa18de860511077cbff965cb6384791e3))
* Composer file added ([73f9a09](https://github.com/longitude-one/spatial-decoder/commit/73f9a09bc5eda5c0347769ff38bceec1b4ae8979))
* Git files added ([992f75a](https://github.com/longitude-one/spatial-decoder/commit/992f75a9b124287661beec1f44e72e1a13005f21))
* refactor readme-version-updater to improve version extraction and update logic ([51a5bd3](https://github.com/longitude-one/spatial-decoder/commit/51a5bd3b288fa9ccaefee6e1230543c5e251b798))
* Reject SRIDs in the WKT Strategy ([30618e0](https://github.com/longitude-one/spatial-decoder/commit/30618e0fd6f5f24341970c9f86bc2c674814d6ab))
* update .gitattributes to improve export-ignore rules and maintain consistency ([25e4be8](https://github.com/longitude-one/spatial-decoder/commit/25e4be8c00eab3e8a9d696862081f6314c2672e8))
* update .markdownlint.json to include line length configuration ([58510e8](https://github.com/longitude-one/spatial-decoder/commit/58510e8553d5cd7a44cde5f1292335e9477e89c1))
* update file headers to reflect project name and copyright information ([6e4b8b9](https://github.com/longitude-one/spatial-decoder/commit/6e4b8b9b9bca8ae1f3e8738ad38455211f0f11d4))
* update README and documentation for installation and decoding examples ([2f73fae](https://github.com/longitude-one/spatial-decoder/commit/2f73faecca169c815b93751c8d9d3b6619cedd76))
* update README installation command to allow version range and add versioning context to configuration ([b094f67](https://github.com/longitude-one/spatial-decoder/commit/b094f671d84076aac5caadc8aa118a19202522be))

### 📊​ Quality tools — 1.0.0-RC.1

* add blank line after opening PHP tag in coverage-check.php ([54c7aa9](https://github.com/longitude-one/spatial-decoder/commit/54c7aa95d524a8fc79a17bce5aded75f30da2e61))
* **PHP-cs-fixer:** enable PHPUnit 11.x migration rules in PHP-CS-Fixer ([225df38](https://github.com/longitude-one/spatial-decoder/commit/225df3886e4d2e01b5b23f1891a655709eba35e8))
* **PHP-CS-FIXER:** update PHP-CS-Fixer configuration ([92479b7](https://github.com/longitude-one/spatial-decoder/commit/92479b7940b09f5983681162a494b31abe40dc27))
* **PHP-Stan:** Update phpstan dependencies and clean up configuration files ([4a593f1](https://github.com/longitude-one/spatial-decoder/commit/4a593f1622cf7f9260ecdb8d88d28b0cdf32b48c))
* **PHPMD:** add naming ruleset to main and test configurations ([dc7bb2f](https://github.com/longitude-one/spatial-decoder/commit/dc7bb2fd76f985d2520b925dcc21120db9938dbd))
* **PHPMD:** migrate rulesets from XML to YAML format ([d9cd13c](https://github.com/longitude-one/spatial-decoder/commit/d9cd13c09f24ab3b62b6cff2ad45366d3a6fc816))
* **PHPMD:** update PHP and PHPUnit migration rules to use auto configuration ([a9aa798](https://github.com/longitude-one/spatial-decoder/commit/a9aa7987571995ad19b08366666c67d2e0bf4f3e))
* **PHPMD:** upgrade PHPMD to 3.0.0 ([8bdd6c3](https://github.com/longitude-one/spatial-decoder/commit/8bdd6c373cd30183ef6b9795ac1d17cb81876b49))
* Quality tools added ([c323bad](https://github.com/longitude-one/spatial-decoder/commit/c323bad61fa6b54668ac52e1d819f8272e338a82))

### 📗​ PHPUnit tests — 1.0.0-RC.1

* Add PHPUnit configuration and initial tests for Decoder class ([f180cda](https://github.com/longitude-one/spatial-decoder/commit/f180cda3a24546c869a347da2ebc2233f60ee64a))
* Add unit test for normalization of floating-point and textual token values in Lexer ([ca42e87](https://github.com/longitude-one/spatial-decoder/commit/ca42e87bcdead824905c23896997615630e457fd))
* cover compound curve dispatcher validation guards ([b962db6](https://github.com/longitude-one/spatial-decoder/commit/b962db689cc02e134cbe9a61b467882d51d1c0ae))
* Enhance test cases for WKT representations ([db5ad0e](https://github.com/longitude-one/spatial-decoder/commit/db5ad0e87876c6b7e343386f81f2e2c60f2113bd))
* **EWKB:** add offline PostGIS EWKB interoperability corpus ([6ed0f80](https://github.com/longitude-one/spatial-decoder/commit/6ed0f80ccfed41a5c61ec1b7bbb44a0d545929bb))
* Update coordinate dimension test cases with edge values for precision ([89685ba](https://github.com/longitude-one/spatial-decoder/commit/89685ba56084aaed12b5b0446c5b459acae75e53))
* **WKB:** add functional PostGIS integration test ([c87fec3](https://github.com/longitude-one/spatial-decoder/commit/c87fec3bc2509f29ba0242b2467ae525385ed753))
* **wkb:** migrate legacy parser compatibility scenarios ([77c73f2](https://github.com/longitude-one/spatial-decoder/commit/77c73f238e9c4c0a25a32fafd190de1f315f5bf6))
* **wkb:** verify consistent malformed input rejection ([c523f17](https://github.com/longitude-one/spatial-decoder/commit/c523f1727a101b38feae14f22f5f493e748bb675))
