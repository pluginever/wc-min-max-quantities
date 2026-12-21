# Tests

Every test for Min Max Quantities free and Pro lives here and runs from here. Pro (`wc-min-max-quantities-pro`) has
no tests, test scripts or test packages.

## What a run loads

A PHPUnit run is WooCommerce and this plugin, plus the plugins in `TEST_PLUGINS` (comma-separated `folder/file.php`,
relative to the plugins folder, loaded in that order). A plugin it names that is not checked out stops the run with
its path. Pro gets a valid licence unless `WCMMQP_TESTS_UNLICENSED` is set.

| Run | PHPUnit | Browser |
|---|---|---|
| free | `composer test` | `npm run test:e2e:free` |
| Pro | `composer test:premium` | `npm run test:e2e:pro` |
| Pro, no licence | `composer test:unlicensed` | |

`composer test:premium` runs the premium suite only. The free suite expects free alone: Pro replaces free's cart
callbacks and limit lookup, so free's cart and limit tests fail with Pro loaded.

The browser suite works the same way: a state in `e2e/playwright.config.js` lists the plugins it activates, and
`e2e/specs/premium/` holds the browser tests only the Pro states run.

## Folders

| Folder | Holds |
|---|---|
| `phpunit/` | Free's tests, mirroring `includes/`; `TestCase.php` is the base |
| `phpunit/Premium/` | Pro's tests, mirroring Pro's `includes/`, with their own `TestCase.php` and `Support/` |
| `phpunit/Support/` | `Factories.php`: products and categories |
| `e2e/` | Browser tests; see `e2e/README.md` |
| `bin/install.sh` | Installs the WordPress test library |
| `bin/hooks.sh`, `bin/hooks-premium.sh` | List every hook free or Pro registers beside the test that fires it |

## Run

```sh
composer test:setup       # once: database wordpress_test_wcmmq, library /tmp/wordpress-tests-lib-wcmmq
composer test             # free suite, Pro not loaded
composer test:premium     # Pro loaded and licensed: premium suite
composer test:unlicensed  # Pro loaded without a licence: the licence gate tests
npm run test:smoke        # browser @smoke, free then Pro
```

## Add a test

- One file per class, in the folder that mirrors the class: `includes/Cart.php` is `phpunit/CartTest.php`, Pro's is
  `phpunit/Premium/CartTest.php`.
- Extend `TestCase` (`Premium\TestCase` for Pro). Fixtures come from `$this->factories`.
- Name the behaviour: `testTheMinimumIsEnforcedAtAddToCart`. Above it, three lines: `// Tests:`, `// Breaks:`, `// Why:`.
- A browser test goes in the spec file of the page it is about, under `e2e/specs/`.

## A red test

A red test is a finding about the product, not the test. Report it; do not edit the test to match the code. Where the
code is wrong, the test follows `readme.txt` and is skipped with the issue number until the fix lands.
