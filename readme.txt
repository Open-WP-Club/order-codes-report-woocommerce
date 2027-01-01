=== Order Codes Report for WooCommerce ===
Contributors: openwpclub
Tags: woocommerce, sku, ean, commodity code, saf-t
Requires at least: 6.8
Tested up to: 7.1.4
Requires PHP: 8.2
Stable tag: 0.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Gives customers a spreadsheet of the product codes in each order: SKU, EAN/GTIN, commodity code (CN8/HS) and country of origin.

== Description ==

**Requires WooCommerce 11.3 or newer** for the commodity code, country of origin and customs description fields. On older versions those columns stay empty.

Business customers often need the codes of the goods they buy, for example the CN8 code for a Bulgarian SAF-T audit file. This plugin sends them a spreadsheet of the product codes in each order.

* Reads the product fields WooCommerce already has: SKU, GTIN/EAN, MPN, and under Shipping → Customs the commodity code, country of origin and customs description.
* Keeps the codes each order was placed with, so later catalog changes do not change old reports.
* Optional columns for unit of measure, weight, unit price, totals and VAT. Adds a Unit of measure field to products and variations.
* XLSX (codes stay text, leading zeros are kept) or CSV.
* Its own email in WooCommerce → Settings → Emails, sent when an order is completed or paid, and the file can be attached to other WooCommerce emails too.
* Download button in My Account, download link on the order edit screen, and an order action to email the codes at any time.
* Reports for a period: customers download a month from My Account, shop managers export a period or the orders they select.
* Product check: finds products with no commodity code, a code that is not 8 digits (CN8), an invalid EAN check digit or no SKU.
* You choose who receives it by customer type: every customer, or guests and the user roles you tick, optionally only orders from businesses (company name or VAT number field). Single customers can be set to "Always" or "Never" from Users as exceptions.
* Optional signed download link in the email, for guests. Off by default.
* Works with the WooCommerce block email editor.
* HPOS compatible.

The plugin delivers the codes you enter. It does not check them against the Combined Nomenclature and it does not create a SAF-T file.

== Installation ==

1. Install and activate the plugin. WooCommerce 11.3 or newer must be active.
2. Fill in the product codes in the product editor, with the product CSV importer or through the REST API.
3. Choose the file format, columns and customers in WooCommerce → Order Codes Report.
4. Turn on the "Product codes" email in WooCommerce → Settings → Emails.

== Changelog ==

= 0.3.0 =
* Choose customers by type (guests and user roles); customers chosen one by one become exceptions. Settings from 0.2 are carried over.
* Business customers: a VAT number or company ID field counts like a company name.
* Product check tab for missing and invalid codes.
* Reports for a period in My Account and in the new Export tab, and the "Download product codes" bulk action on the orders list.
* New columns: unit of measure, weight, unit price, totals excl. and incl. VAT, VAT, currency.
* Optional signed download link in the Product codes email (off by default).
* Support for the WooCommerce block email editor.

= 0.2.0 =
* The report has its own WooCommerce email, with its settings in WooCommerce → Settings → Emails.
* Order action: Email product codes to customer.
* Choose customers one by one (Users), only customers you allow, and only orders with a company name.

= 0.1.0 =
* First version.
