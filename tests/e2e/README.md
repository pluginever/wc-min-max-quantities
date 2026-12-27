# E2E suite

Browser tests for Min Max Quantities free and Pro. Each spec file covers one page, `parts.md` says what each part of
the suite must do, and this page says how to work in it.

## Run a test

```sh
npm run test:smoke
npm run test:e2e:free
npm run test:e2e:pro
npm run test:e2e -- --project "redis:*"
npm run test:e2e -- --project "free:*" --grep "Settings link"
```

One state per command: all states share one site. The run saves the site's Pro, theme and cart pages to
`artifacts/site.json` and restores them at the end.

## Run on a clean site

The runner starts `.wp-env.test.json` on port 8951. For the pro states, add Pro next to free in
`.wp-env.test.override.json`, which git ignores:

```json
{ "plugins": [ "https://downloads.wordpress.org/plugin/woocommerce.zip", ".", "../wc-min-max-quantities-pro" ] }
```

`e2e-helpers.php`, loaded as an mu-plugin, answers Pro's licence and exposes a cache probe for the redis area.

## Where a test goes

One folder per area in `specs/`, one `.spec.ts` file per page, holding every test about that page. A screen's locators
live in its page object in `utils/pages/`, which reaches a spec as a fixture from `utils/test.js`.

## Write a test

- The title is a sentence a person would say, starting with who does it: `administrator sees the Settings link ...`.
- Below the title, the Given, When and Then lines as comments.
- A spec imports only from `utils/` and holds no locator. `npm run lint:js` fails on both.
- Each thing the person does is one `test.step`. Settings the test is not about are set with `api.setOptions`.

## Tags

| Tag | Means |
|---|---|
| `@smoke` | In the short run, `npm run test:e2e -- --grep @smoke` |
| `@pro` | Needs Pro; skipped in free states |
| `@free-only` | Runs without Pro; skipped in pro states |

## When a test fails

`artifacts/report` holds the HTML report and `artifacts/test-results` the video, screenshot and trace. The PHP log is
`artifacts/debug.log`. An error that is not ours goes in `utils/ignored-errors.js`, with its reason.
