# Order Codes Report for WooCommerce

[Български](README.bg.md)

> **Requires WooCommerce 11.3 or newer.** WooCommerce 11.3 added the commodity code, country of origin and customs description fields this plugin reads. On older versions the plugin runs, but those columns stay empty and the Plugins screen shows a warning.

Gives your customers a spreadsheet of the product codes in each order: SKU, EAN/GTIN, MPN, commodity code (CN8/HS), country of origin and customs description. It is sent with its own WooCommerce email, can be attached to other WooCommerce emails, and can be downloaded from **My Account → Orders**.

It was made for Bulgarian shops whose business customers must report the CN8 code of the goods they buy in their SAF-T audit file, but it works for any shop whose customers ask for product codes.

## How it works

- **No new product fields.** The plugin reads the fields WooCommerce already has: SKU, GTIN/EAN and MPN in **Product data → Inventory**, and the commodity code, country of origin and customs description in **Product data → Shipping → Customs** (WooCommerce 11.3+). Fill them in by hand, with the product CSV importer (columns `Commodity code (HS code)`, `Country of origin`) or through the REST API.
- **Codes are kept with the order.** When an order is placed, the codes of each line are copied into the order. Changing a product later does not change the reports of past orders. Orders placed before the plugin was installed get their codes the first time a report is made.
- **Variations** use their own codes and fall back to the parent product for empty ones.
- **Refunds** are taken into account: refunded quantities are subtracted and fully refunded lines are left out.

## Settings

### WooCommerce → Order Codes Report

| Setting | What it does |
| --- | --- |
| File format | Excel (XLSX, the default) keeps codes as text, so leading zeros survive. CSV uses UTF-8 with a BOM and a semicolon or comma delimiter. XLSX needs the PHP `zip` extension; without it the plugin sends CSV. |
| Columns | SKU, Product, EAN / GTIN, MPN, Commodity code, Country of origin, Customs description, Quantity. |
| Who receives reports | Every customer (guests included), only customers with the roles you choose, or only customers you allow one by one. Optionally, only orders with a company name in the billing details. |
| My Account | Adds a **Product codes** button to paid orders in My Account. |

### Choosing customers

Reports go to a customer when:

1. **The customer's own setting says so.** In **Users → Edit user → Product codes report** choose *Always send* or *Never send*. This wins over every other rule. To change many customers at once, select them in **Users** and use the bulk actions *Product codes: always send / never send / follow the shop rule*. The **Product codes** column in the Users list shows the choice.
2. **Otherwise, the shop rule** in WooCommerce → Order Codes Report: every customer, customers with chosen roles, or only customers set to *Always send*.
3. **And**, when ticked, only orders with a company name in the billing details.

The same rules decide who gets emails and who sees the download button in My Account. Shop managers can always download any order's report from the order edit screen.

### WooCommerce → Settings → Emails → Product codes

The report has its own email, listed with the other WooCommerce emails. It is **off** until you turn it on. There you set:

- **Enable/Disable**, subject, heading, additional content and email type, like any WooCommerce email. Its template can be overridden in your theme at `woocommerce/emails/product-codes.php` (and `emails/plain/product-codes.php`).
- **Send when the order is** *Completed* or *Processing (paid)*.
- **Also attach the file to** other WooCommerce emails, for example *Completed order* or *Customer invoice*. This works even when the Product codes email itself is off.

From an order, **Order actions → Email product codes to customer** sends the email at any time, whatever the on/off switch and the customer rules. Each sent email adds an order note.

## Requirements

- WordPress 6.8+
- WooCommerce 11.3+ for the commodity code, country of origin and customs description. Older versions work, but those columns stay empty.
- PHP 8.2+

## Developers

- `ocrw_product_codes` filters the codes stored for an order line: `apply_filters( 'ocrw_product_codes', array $codes, WC_Product $product )`. Use it to read a CN8 code kept in another field.
- `ocrw_customer_receives_report` filters whether the customer of an order gets the report: `apply_filters( 'ocrw_customer_receives_report', bool $receives, WC_Order $order )`.
- The codes are stored in the hidden order item meta `_ocrw_codes`; the per-customer choice in the user meta `ocrw_access` (`always` or `never`).

The plugin reads orders only through the WooCommerce CRUD and declares compatibility with High-Performance Order Storage.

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
