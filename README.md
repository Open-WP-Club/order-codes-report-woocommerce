# Order Codes Report for WooCommerce

[Български](README.bg.md)

Gives your customers a spreadsheet of the product codes in each order: SKU, EAN/GTIN, MPN, commodity code (CN8/HS), country of origin and customs description. The file is attached to the order emails you choose and can be downloaded from **My Account → Orders**.

It was made for Bulgarian shops whose business customers must report the CN8 code of the goods they buy in their SAF-T audit file, but it works for any shop whose customers ask for product codes.

## How it works

- **No new product fields.** The plugin reads the fields WooCommerce already has: SKU, GTIN/EAN and MPN in **Product data → Inventory**, and the commodity code, country of origin and customs description in **Product data → Shipping → Customs** (WooCommerce 11.3+). Fill them in by hand, with the product CSV importer (columns `Commodity code (HS code)`, `Country of origin`) or through the REST API.
- **Codes are kept with the order.** When an order is placed, the codes of each line are copied into the order. Changing a product later does not change the reports of past orders. Orders placed before the plugin was installed get their codes the first time a report is made.
- **Variations** use their own codes and fall back to the parent product for empty ones.
- **Refunds** are taken into account: refunded quantities are subtracted and fully refunded lines are left out.

## Settings

**WooCommerce → Order Codes Report**

| Setting | What it does |
| --- | --- |
| File format | Excel (XLSX, the default) keeps codes as text, so leading zeros survive. CSV uses UTF-8 with a BOM and a semicolon or comma delimiter. XLSX needs the PHP `zip` extension; without it the plugin sends CSV. |
| Columns | SKU, Product, EAN / GTIN, MPN, Commodity code, Country of origin, Customs description, Quantity. |
| Attach to emails | Any WooCommerce customer email, for example *Completed order* or *Customer invoice*. |
| Customers | Every customer, or only customers with the roles you choose (for example your wholesale or B2B role). Guests have no role. |
| My Account | Adds a **Product codes** button to paid orders in My Account. |

Shop managers can download the report of any order from the order edit screen.

## Requirements

- WordPress 6.8+
- WooCommerce 11.3+ (older versions work, but without the customs fields)
- PHP 8.2+

## Developers

- `ocrw_product_codes` filters the codes stored for an order line: `apply_filters( 'ocrw_product_codes', array $codes, WC_Product $product )`. Use it to read a CN8 code kept in another field.
- `ocrw_customer_receives_report` filters whether the customer of an order gets the report: `apply_filters( 'ocrw_customer_receives_report', bool $receives, WC_Order $order )`.
- The codes are stored in the hidden order item meta `_ocrw_codes`.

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
