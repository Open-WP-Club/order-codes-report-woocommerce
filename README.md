# Order Codes Report for WooCommerce

[Български](README.bg.md)

> **Requires WooCommerce 11.3 or newer.** WooCommerce 11.3 added the commodity code, country of origin and customs description fields this plugin reads. On older versions the plugin runs, but those columns stay empty and the Plugins screen shows a warning.

Gives your customers a spreadsheet of the product codes in each order: SKU, EAN/GTIN, MPN, commodity code (CN8/HS), country of origin and customs description, and if you want them the unit, weight, prices and VAT. It is sent with its own WooCommerce email, can be attached to other WooCommerce emails, and can be downloaded from **My Account**, for one order or for a whole month.

It was made for Bulgarian shops whose business customers must report the CN8 code of the goods they buy in their SAF-T audit file, but it works for any shop whose customers ask for product codes.

## How it works

- **No new product fields.** The plugin reads the fields WooCommerce already has: SKU, GTIN/EAN and MPN in **Product data → Inventory**, and the commodity code, country of origin and customs description in **Product data → Shipping → Customs** (WooCommerce 11.3+). Fill them in by hand, with the product CSV importer (columns `Commodity code (HS code)`, `Country of origin`) or through the REST API.
- **Codes are kept with the order.** When an order is placed, the codes of each line are copied into the order. Changing a product later does not change the reports of past orders. Orders placed before the plugin was installed get their codes the first time a report is made.
- **Variations** use their own codes and fall back to the parent product for empty ones.
- **Refunds** are taken into account: refunded quantities are subtracted, amounts cover the quantity that was kept, and fully refunded lines are left out.
- **Unit of measure.** WooCommerce has no such field, so the plugin adds **Unit of measure** to **Product data → Shipping** and to each variation. Empty means the default unit from the settings (*pcs*).

## Settings

### WooCommerce → Order Codes Report → Settings

| Setting | What it does |
| --- | --- |
| File format | Excel (XLSX, the default) keeps codes as text, so leading zeros survive; quantities, weights and amounts are numbers. CSV uses UTF-8 with a BOM and a semicolon or comma delimiter. XLSX needs the PHP `zip` extension; without it the plugin sends CSV. |
| Columns | SKU, Product, EAN / GTIN, MPN, Commodity code, Country of origin, Customs description, Unit, Quantity, Weight (unit weight × quantity), Unit price excl. VAT, Total excl. VAT, VAT, Total incl. VAT, Currency, and for files with several orders the order number and date. Amounts are after discounts. |
| Default unit of measure | Used for products without their own unit. |
| Who receives reports | Every customer, or only the **customer types** you tick: guests (orders without an account) and each user role, for example *Wholesale customer*. |
| Business customers | Optionally only orders from businesses: with a company name in the billing details, or a value in an order field you name, such as the VAT number field of your invoicing plugin (`_billing_vat_number`). |
| My Account | Adds a **Product codes** button to paid orders and a **Product codes** page for a period. |
| Download link in emails | **Off by default.** Adds a link to the Product codes email that downloads the file without signing in, useful for guest orders. The link is signed, works for the days you set (30 by default), and stops working when the order key changes. |

### Choosing customers

You choose customers by **type**, not one by one:

1. **The shop rule:** every customer, or only the ticked customer types (guests, and user roles such as *Customer* or *Wholesale customer*).
2. **And**, when ticked, only orders from businesses (company name or business ID field).
3. **Exceptions:** a single customer can still be set to *Always send* or *Never send* in **Users → Edit user → Product codes report**, or for many customers with the bulk actions in **Users**. The **Product codes** column in the Users list shows them. An exception wins over the rules above.

The same rules decide who gets emails, who sees the downloads in My Account and which orders the signed links serve. Shop managers can always download any order's report.

### WooCommerce → Order Codes Report → Product check

Lists the products and variations customers can buy whose codes are missing or look wrong:

- no commodity code, or a commodity code that is not 8 digits (the Bulgarian SAF-T asks for CN8);
- an EAN/GTIN whose check digit is wrong (GTIN-8, 12, 13 and 14), or no EAN/GTIN (a separate filter: not every product has one);
- no SKU.

Variations use the parent product's values when they have none, like in the reports. Each row links to the product; **Download this list** gives the list as a spreadsheet.

### Reports for a period

- **Customers:** **My Account → Product codes** downloads one file with all their paid orders between two dates (up to a year), for example for their accountant. It is shown to customers who receive reports.
- **Shop managers:** **WooCommerce → Order Codes Report → Export** downloads the paid orders (processing and completed) of a period, optionally of one billing email and only of customers who receive reports.
- **Chosen orders:** select orders in **WooCommerce → Orders** and use the bulk action **Download product codes** for one file. It works with both order storages (HPOS and posts).

### WooCommerce → Settings → Emails → Product codes

The report has its own email, listed with the other WooCommerce emails. It is **off** until you turn it on. There you set:

- **Enable/Disable**, subject, heading, additional content and email type, like any WooCommerce email. Its templates can be overridden in your theme at `woocommerce/emails/product-codes.php`, `emails/plain/product-codes.php` and `emails/codes-table.php` (the table).
- **Send when the order is** *Completed* or *Processing (paid)*.
- **Also attach the file to** other WooCommerce emails, for example *Completed order* or *Customer invoice*. This works even when the Product codes email itself is off.

With WooCommerce's **block email editor** turned on, the Product codes email opens in it like the WooCommerce emails: you edit the text around the codes table, which the plugin puts where the email content block is.

From an order, **Order actions → Email product codes to customer** sends the email at any time, whatever the on/off switch and the customer rules.

## Requirements

- WordPress 6.8+
- WooCommerce 11.3+ for the commodity code, country of origin and customs description. Older versions work, but those columns stay empty.
- PHP 8.2+

## Developers

- `ocrw_product_codes` filters the codes stored for an order line: `apply_filters( 'ocrw_product_codes', array $codes, WC_Product $product )`. Use it to read a CN8 code kept in another field.
- `ocrw_customer_receives_report` filters whether the customer of an order gets the report: `apply_filters( 'ocrw_customer_receives_report', bool $receives, WC_Order $order )`.
- The codes are stored in the hidden order item meta `_ocrw_codes`, the unit of measure in the product meta `_ocrw_unit`, the per-customer exception in the user meta `ocrw_access` (`always` or `never`).

The plugin reads orders only through the WooCommerce CRUD and declares compatibility with High-Performance Order Storage.

### Tests

- `composer test` runs the unit tests, `composer check` every check (PHPCS, PHPStan, PHPUnit, …).
- `npm install && npm run test:e2e` runs the integration tests: WordPress with the real WooCommerce in WordPress Playground, with emails, downloads over HTTP and the access rules. `OCRW_E2E_HPOS=yes` runs them with orders in WooCommerce's own tables. CI runs both.

## Legal note

The plugin delivers the codes you enter; it does not check them against the Combined Nomenclature and it does not create a SAF-T file. Ask your accountant which codes your customers need.

## License

GPL v2 or later.

<!-- OPENWPCLUB_SPONSORS_START -->
## Open-source supporters

These companies help keep Open WP Club plugins free and maintained.

<a href="https://openwpclub.com/sponsors/"><picture><source media="(prefers-color-scheme: dark)" srcset="https://openwpclub.com/sponsorship/supporters-dark.png"><img src="https://openwpclub.com/sponsorship/supporters.png" alt="Open WP Club supporters" width="960"></picture></a>

## Sponsored placements

Clearly labelled promotional campaigns, separate from our supporters.

<a href="https://openwpclub.com/advertise/"><picture><source media="(prefers-color-scheme: dark)" srcset="https://openwpclub.com/sponsorship/repos/order-codes-report-woocommerce/campaigns-dark.png"><img src="https://openwpclub.com/sponsorship/repos/order-codes-report-woocommerce/campaigns.png" alt="Open WP Club sponsored placements" width="960"></picture></a>

[Support our work](https://openwpclub.com/sponsors/) · [Discuss a campaign](https://openwpclub.com/advertise/)
<!-- OPENWPCLUB_SPONSORS_END -->
