=== Order Codes Report for WooCommerce ===
Contributors: openwpclub
Tags: woocommerce, sku, ean, commodity code, saf-t
Requires at least: 6.8
Tested up to: 7.1.4
Requires PHP: 8.2
Stable tag: 0.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Gives customers a spreadsheet of the product codes in each order: SKU, EAN/GTIN, commodity code (CN8/HS) and country of origin.

== Description ==

**Requires WooCommerce 11.3 or newer** for the commodity code, country of origin and customs description fields. On older versions those columns stay empty.

Business customers often need the codes of the goods they buy, for example the CN8 code for a Bulgarian SAF-T audit file. This plugin sends them a spreadsheet of the product codes in each order.

* Reads the product fields WooCommerce already has: SKU, GTIN/EAN, MPN, and under Shipping → Customs the commodity code, country of origin and customs description.
* Keeps the codes each order was placed with, so later catalog changes do not change old reports.
* XLSX (codes stay text, leading zeros are kept) or CSV.
* Its own email in WooCommerce → Settings → Emails, sent when an order is completed or paid, and the file can be attached to other WooCommerce emails too.
* Download button in My Account, download link on the order edit screen, and an order action to email the codes at any time.
* You choose who receives it: every customer, chosen roles, or customers you allow one by one, optionally only orders with a company name. Single customers can always be set to "Always" or "Never" from Users.
* HPOS compatible.

The plugin delivers the codes you enter. It does not check them against the Combined Nomenclature and it does not create a SAF-T file.

== Installation ==

1. Install and activate the plugin. WooCommerce 11.3 or newer must be active.
2. Fill in the product codes in the product editor, with the product CSV importer or through the REST API.
3. Choose the file format, columns and customers in WooCommerce → Order Codes Report.
4. Turn on the "Product codes" email in WooCommerce → Settings → Emails.

== Changelog ==

= 0.2.0 =
* The report has its own WooCommerce email, with its settings in WooCommerce → Settings → Emails.
* Order action: Email product codes to customer.
* Choose customers one by one (Users), only customers you allow, and only orders with a company name.

= 0.1.0 =
* First version.
