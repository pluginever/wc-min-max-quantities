# Min Max Quantities for WooCommerce

Run the PHPUnit suite on a local MySQL (root/root) with WooCommerce in the sibling `woocommerce` folder:

```bash
rm -rf vendor && composer install && composer test:setup
composer test
```

## Browser tests

Playwright journeys in `tests/e2e/`, on their own wp-env site at http://localhost:8951 (`.wp-env.test.json`).
Pro is brought in by a local, git-ignored `.wp-env.test.override.json`:

```json
{ "plugins": [ "https://downloads.wordpress.org/plugin/woocommerce.zip", ".", "../wc-min-max-quantities-pro" ] }
```

```bash
npm install && npx playwright install chromium && npm run build
npm run test:e2e:free   # free, classic then blocks storefront
npm run test:e2e:pro    # pro, classic then blocks storefront
npm run test:smoke      # the @smoke journeys, free and pro
npm run test:e2e -- --project "redis:*"   # one state per command
node tests/e2e/coverage.js                # journeys with no test
```

The journeys and what each must show are in `tests/e2e/journeys.md`. Reports, traces and the PHP log land in
`tests/e2e/artifacts/`.
