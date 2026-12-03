# E2E suite: parts and acceptance criteria

What each part of the suite must do to count as working. What gets tested lives in `journeys.md`.

## Ground rules

- The suite runs on its own wp-env site at `http://localhost:8951`, from `.wp-env.test.json`.
- All tests live in this repository, Pro ones included. Pro joins the site through `.wp-env.test.override.json`.
- A test states what should be true, taken from `journeys.md` and `readme.txt`, never from what the code does.
- A red test is a finding. It is fixed in the product, and the test stays as written unless the journey changes.

## The system

- `playwright.config.js`, `areas.js`: projects come from the state and area tables.
- `utils/`: `test.js`, `cli.js`, `api.js`, `clock.js`, `urls.js`, `data/`, `pages/admin/`, `pages/public/`.
- `e2e-helpers.php`: the one mu-plugin, mapped in by `.wp-env.test.json`: Pro's licence answer and the cache probe.
- `setup.js`, `teardown.js`: site preflight, Pro, theme, cart pages, and restoring them.
- `coverage.js`: lists every ID in `journeys.md` that no test title carries.

Acceptance:

- `--project "free:*"`, `"pro:*"`, `"free-blocks:*"` and `"pro-blocks:*"` each select and run the right tests.
- Setup clears a Redis drop-in an interrupted run left, and proves PHP writes to the log the watch reads.
- Records created by a test are removed by `api` even when it fails, and options it set go back.
- Every page is watched by the `siteWatch` fixture; a console error, page error, PHP error or unexpected failed request
  fails the step it happened in.
- The ignore list is `utils/ignored-errors.js`, each entry with its reason.
- A pro state on a site without Pro fails at setup, naming the override file.
- Everything a run writes stays in `tests/e2e/artifacts/`.

## Test commands

- `package.json`: `test:e2e`, `test:e2e:free`, `test:e2e:pro`, `test:smoke`, `lint:js`.
- `.github/workflows/tests.yml`: PHPUnit, then the free @smoke states, and the pro ones when the Pro checkout secret
  exists.

## Areas

| Folder | States |
|---|---|
| `01-storefront` | free, pro, free-blocks, pro-blocks |
| `02-admin` | free, pro |
| `03-pro` | pro |
| `04-pro-storefront` | pro, pro-blocks |
| `05-wcfm` | wcfm |
| `06-multivendorx` | multivendorx |
| `07-redis` | redis |
| `08-upgrades` | free, pro |

## Whole suite

Acceptance:

- `npm run test:smoke` passes three times in a row.
- `npm run test:e2e:free`, `npm run test:e2e:pro` and the redis area pass.
- No root `artifacts/` folder and a clean `git status` after a run.
