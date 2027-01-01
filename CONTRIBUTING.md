# Contributing

Thanks for your interest in contributing! :tada:

## Issues

Found a bug or have a feature request? [Create an issue](https://github.com/Open-WP-Club/order-codes-report-woocommerce/issues/new).

Bug reports help most with the WordPress, WooCommerce and plugin versions, the steps to reproduce, and what you expected instead.

## Pull requests

1. Fork the repository and create a branch: `git checkout -b feature-name`
2. Make your changes, following the WordPress Coding Standards (tabs).
3. Run `composer check` and try the change on a WordPress site with WooCommerce.
4. Push to your fork and open a pull request.

## Project layout

| Path | Contents |
| --- | --- |
| `order-codes-report-woocommerce.php` | Plugin header, constants, includes and every hook. |
| `includes/class-columns.php` | Report columns and their labels. |
| `includes/class-settings.php` | The settings option and the WooCommerce → Order Codes Report screen. |
| `includes/class-snapshot.php` | Copies the product codes into each order line and builds the report lines. |
| `includes/class-spreadsheet.php` | CSV and XLSX writers (no libraries: XLSX is built with `ZipArchive`). |
| `includes/class-report.php` | Writes an order's report into a private temporary folder. |
| `includes/class-access.php` | Who receives and who may download a report: the per-customer choice, then the shop rule. |
| `includes/class-customer-access.php` | The per-customer choice in Users: profile field, list column and bulk actions. |
| `includes/class-email-options.php` | Reads the "Product codes" email settings without loading the WooCommerce mailer. |
| `includes/class-product-codes-email.php` | The "Product codes" `WC_Email`, loaded from `woocommerce_email_classes`. |
| `includes/class-download.php` | The signed `admin-post.php` download link. |
| `includes/class-emails.php` | Registers the email, attaches the file to other emails, the order action. |
| `includes/class-account.php` | Buttons in My Account and the order edit screen. |
| `includes/class-product-unit.php` | The Unit of measure field of products and variations. |
| `includes/class-product-check.php` | The Product check tab: missing codes, CN8 length, EAN check digit. |
| `includes/class-period-export.php` | Period reports: My Account → Product codes and the Export tab. |
| `includes/class-bulk-download.php` | The "Download product codes" bulk action of the orders list (HPOS and posts). |
| `includes/class-guest-link.php` | Optional signed download links for the email, off by default. |
| `views/settings-page.php`, `views/product-check.php` | Templates of the Settings and Product check tabs. |
| `views/emails/` | Email templates (HTML, plain, the shared codes table, and the block email editor template in `block/`); themes override them in `woocommerce/emails/`. |

## Tests

The unit tests run without WordPress: WordPress functions are mocked with
[Brain Monkey](https://github.com/Brain-WP/BrainMonkey) and WooCommerce
objects are small fakes in `tests/bootstrap.php`. CI runs them on PHP 8.6
(PHPUnit 13 needs 8.4+); the plugin itself requires PHP 8.2+, and CI lints
every shipped file on PHP 8.2.

```bash
composer install
composer test
```

The integration tests run the plugin in WordPress with the real WooCommerce,
in [WordPress Playground](https://github.com/WordPress/wordpress-playground)
(`tests/e2e/`). They check reports, emails, the access rules, the Product
check and the downloads over HTTP. Node 22+ is needed; the first run downloads
WordPress and WooCommerce. CI runs them twice: with orders in posts and in
WooCommerce's own tables (HPOS).

```bash
npm install
npm run test:e2e
OCRW_E2E_HPOS=yes npm run test:e2e
```

## Translations

English strings live in the code with the `order-codes-report-woocommerce`
text domain. `languages/` holds the template (`.pot`) and the Bulgarian
translation (`.po`, `.mo`, `.l10n.php`). After changing strings, regenerate
them:

```bash
wp i18n make-pot . languages/order-codes-report-woocommerce.pot --exclude=vendor,tests
wp i18n update-po languages/order-codes-report-woocommerce.pot
wp i18n make-mo languages
wp i18n make-php languages
```

## Quality checks

`composer install` also installs git hooks from
[openwpclub/dev-tools](https://github.com/Open-WP-Club/dev-tools): the
pre-commit hook checks the staged files (coding standard and security sniffs,
secrets, `ABSPATH` guards), the pre-push hook runs every check, PHPStan and the
tests included. Run them yourself with `composer check`, and let PHPCS fix the
formatting with `vendor/bin/owc-check --fix`. CI runs the same checks.
