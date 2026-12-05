# Summary

<!-- One or two sentences describing what this PR changes and why. -->

## Type of change

- [ ] PHP source (Composer scripts, php-scoper config)
- [ ] Reusable workflow (`.github/workflows/reusable-*.yml`)
- [ ] PHPCS / PHPStan ruleset (`php/quality-assurance/`)
- [ ] Node config (eslint, stylelint, playwright, tsconfig)
- [ ] Documentation
- [ ] Other

## Checklist

- [ ] Tests added or updated (PHPUnit suites under `tests/Unit/`)
- [ ] The checks in CONTRIBUTING.md pass locally
- [ ] If this changes a reusable workflow's inputs or outputs, their `description:` states the new contract
- [ ] If this changes a ruleset, downstream consumer behavior is considered (Composer consumers on `^2.0` take it at the next release)

## Breaking changes for downstream consumers

<!-- Required if this PR changes a reusable workflow input, a Composer script signature, or any public-API surface that downstream repos depend on. Otherwise delete this section. -->
