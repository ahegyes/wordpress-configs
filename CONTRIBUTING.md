# Contributing

Releases are signed `vX.Y.Z` tags of `trunk`, with notes GitHub generates from the merged pull requests, so a pull request's title is its release note. Merge nothing to `trunk` that you would not release. [The README's contract](README.md#contract-and-versioning) sets what a release may change: a change to a Composer callback or a shared ruleset reaches every Composer consumer on `^2.0` at its next update after the release, and a change to a Node baseline or to the package's `prettier` alias of `wp-prettier` reaches npm consumers when they move their tag; state its consumer impact as for a workflow input.

## Before opening a pull request

Install the dependencies on the PHP, Composer, Node and npm versions the README lists, then run the local equivalents of the CI checks:

```sh
composer packages-install
npm install
composer quality-check
composer audit --abandoned=report
npm run lint:scripts
npm run lint:config
npm audit --omit=dev --audit-level=high
actionlint
zizmor --config .github/zizmor.yml .github/
```

`composer quality-check` validates the manifest strictly, then runs both PHPCS profiles, PHPStan and the unit suite. CI also runs smokes with no local command, such as Plugin Check, the older-PHP syntax lane and CodeQL; [tests/README.md](tests/README.md) describes the test tiers.

## Reusable workflows are public API

A minor release may add an input only when it is optional and its default keeps the current behavior, and may move a default that follows a new PHP or WordPress release. Renaming, removing or re-typing an input, or changing another default in a way callers can see, ships in the next major as a coordinated migration: release the change and move every consumer's pin in the same window, never by automerge, because a caller passing an input the workflow no longer declares fails at startup without a failed check on the pull request that moved the pin.

Give every input a `description:` that states what it does and the values it accepts; it is the input's only documentation. [SECURITY.md](SECURITY.md#release-workflow) sets how consumers review a pin bump that changes the release workflow.

Dependabot cannot see the actionlint `version` and the `ZIZMOR_VERSION` that `reusable-workflow-checks.yml` pins, so bump them by hand to the newest release each pinned action supports.

## Filing changes

- Keep one concern per pull request.
- State the consumer impact in the description, especially for a reusable workflow.
- Fill in the template's breaking-changes section.
- Follow the code, documentation and commit conventions in [AGENTS.md](AGENTS.md).
