# CONTRIBUTING

Contributions are welcome, and are accepted via pull requests.
Please review these guidelines before submitting any pull requests.

## Process

1. Fork the project
2. Create a new branch
3. Code, test, commit and push
4. Open a pull request detailing your changes. Make sure to follow the [template](.github/PULL_REQUEST_TEMPLATE.md)

## Target branch

* Bug fixes and backward-compatible changes target `3.x`. They are merged into `4.x` regularly, so they don't need a separate pull request.
* Breaking changes target `4.x`. Describe the required upgrade steps in [UPGRADE.md](UPGRADE.md).

## Guidelines

* Please follow the coding standards enforced by [Doctrine Coding Standard](https://github.com/doctrine/coding-standard/). You can check the code style by running `composer test:cs` and automatically format it using `./vendor/bin/phpcbf`.
* Send a coherent commit history, making sure each individual commit in your pull request is meaningful.
* You may need to [rebase](https://git-scm.com/book/en/v2/Git-Branching-Rebasing) to avoid merge conflicts.
* Please remember that we follow [SemVer](http://semver.org).

## Setup

Clone your fork, then install all dependencies:

    composer update

## Tests

Run code style checks:

    composer test:cs

Apply the [Rector](https://getrector.com) rules from `rector.php`, then fix the code style with `./vendor/bin/phpcbf`:

    composer rector

Only show what would change:

    composer rector -- --dry-run

Run all tests:

    composer test

Code analysis:

    composer test:types

Unit tests:

    composer test:unit
