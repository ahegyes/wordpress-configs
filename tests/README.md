# Tests

The tests prove that the shared configs, the scoping pipeline and the reusable workflows behave as documented, by running the real tools on fixtures, with only a workflow step's network and external commands replaced.

## Tiers

- **Unit** (`tests/Unit/`, `composer test`). PHPUnit tests that run PHPCS, PHPStan, php-scoper and workflow step scripts on fixtures copied to a temporary directory. A workflow-step test finds its step by job and `name` and runs the step's script with `bash -e`, as GitHub Actions does for a step that names no shell, so renaming a tested step breaks its test; the network and external commands the step calls are recording stand-ins the test writes, on `PATH` or in the project's `node_modules/.bin/`, and the suite's only doubles. The steps run with the `bash` on `PATH`, which must be 4.4 or newer, and most call `jq`, as on GitHub's Ubuntu runners. The dompdf render test is in the `slow` group.
- **CI smokes** (`.github/workflows/quality.yml`). Checks that run a shared config as a consumer would:
  - `npm run lint:config` loads each Node baseline against the installed toolchain through `Fixtures/node-config/smoke.mjs`;
  - the syntax lane for files that must parse on an older PHP, and Plugin Check, run on `Fixtures/build-fixture/`;
  - the block.json check runs on `Fixtures/block-json/`;
  - the supply-chain audit runs on this repository's own lockfiles.

## Mutation testing

Mutation testing is opt-in, with no gate or floor: `composer test:unit:mutation` runs Infection, which needs a coverage driver such as pcov. `php/phpstan/` stays out, because only a PHPStan subprocess runs its visitor, which `PhpstanConfigTest` pins. Each branch triages the mutants its run leaves escaped: a real gap gets a test row, and a harmless mutant stays escaped and unlisted.

## Not covered here

`reusable-playwright-e2e.yml` and `reusable-release.yml` need a plugin to act on, so CI checks them only with actionlint and zizmor, and the unit tests run the release's assertion steps and the Playwright version step; a full run of either happens first in a consumer's CI. `reusable-phpunit.yml`'s wp-env branch runs in no job here either: every consumer's Integration lane runs it, and a pull request that moves a consumer's pin catches a break.

## Fixtures

`tests/Fixtures/` holds the inputs the tiers above use:

| Fixture | Used by |
| --- | --- |
| `block-json/` | The block.json check: one schema-valid block. |
| `composer-audit/` | `SupplyChainAuditWorkflowTest`: reports captured from real Composer runs, one with a malware filter-list match, one with an advisory and one with a package in its cooldown. |
| `build-fixture/` | The older-PHP syntax lane and Plugin Check: a GitHub-distributed build with a scoped package under `vendor-prefixed/`. |
| `node-config/` | `npm run lint:config`: the smoke harness and its probe inputs. |
| `phpstan/` | `PhpstanConfigTest`: a level 10 probe, a project with nested vendor directories and a `@global` probe. |
| `plugin-stub/` | `PhpcsProfilesTest`: a minimal plugin that the production profile passes. |
| `scoping-project/` | `ScopePhpDependenciesTest`: a project with path-repository packages, stubs and a `scoper.inc.php`. |

Inline test data is preferred for small, scenario-specific inputs; a fixture directory holds data that is multi-line, real tool output, or shared by several tests.
