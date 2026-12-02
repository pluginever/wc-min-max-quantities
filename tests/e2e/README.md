# E2E suite

Browser tests for Min Max Quantities free and Pro. `journeys.md` says what is tested, `parts.md` says what each part
must do, and this page says how to work in the suite.

## Run a test

```sh
npm run test:smoke
npm run test:e2e:free
npm run test:e2e:pro
npm run test:e2e -- --project "redis:*"
npm run test:e2e -- --project "free:*" --grep J4
```

One state per command: all states share one site. The run saves the site's Pro, theme and cart pages to
`artifacts/site.json` and restores them at the end.

## Run on a clean site

The runner starts `.wp-env.test.json` on port 8951. For the pro states, add Pro next to free in
`.wp-env.test.override.json`, which git ignores:

```json
{ "plugins": [ "https://downloads.wordpress.org/plugin/woocommerce.zip", ".", "../wc-min-max-quantities-pro" ] }
```

The mu-plugins in `support/mu-plugins/` answer Pro's licence and expose a cache probe for the redis area.

## Where a test goes

One folder per area in `specs/`, matching the sections of `journeys.md`. A screen's locators live in its page object in
`support/pages/`, which reaches a spec as a fixture from `support/test.js`.

## Write a test

- The title is `J4 | Sentence a person would say @smoke`, starting with the journey ID.
- A spec imports only from `support/` and holds no locator. `npm run lint:js` fails on both.
- Each thing the person does is one `test.step`. Settings a journey is not about are set with `api.setOptions`.

## Tags

| Tag | Means |
|---|---|
| `@smoke` | In the short run, `npm run test:e2e -- --grep @smoke` |
| `@pro` | Needs Pro; skipped in free states |
| `@free-only` | Runs without Pro; skipped in pro states |

## When a test fails

`artifacts/report` holds the HTML report and `artifacts/test-results` the video, screenshot and trace. The PHP log is
`artifacts/debug.log`. An error that is not ours goes in `support/ignored-errors.js`, with its reason.
