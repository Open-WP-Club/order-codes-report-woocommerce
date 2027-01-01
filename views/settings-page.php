<?php
/**
 * Settings tab.
 *
 * @package OpenWPClub\OrderCodesReport
 *
 * @var array{format: string, delimiter: string, columns: list<string>, unit: string, audience: string, customer_types: list<string>, business_only: bool, business_fields: list<string>, my_account: bool, guest_links: bool, guest_link_days: int} $settings
 * @var array<string, string> $columns
 * @var array<string, string> $customer_types
 * @var bool                  $zip_available
 * @var string                $email_url
 * @var bool                  $email_enabled
 */

use OpenWPClub\OrderCodesReport\Settings;

defined( 'ABSPATH' ) || exit;

$ocrw_option = Settings::OPTION;
?>
<?php settings_errors(); ?>
<p><?php esc_html_e( 'Give customers a spreadsheet of the product codes in each order. The codes come from the product fields WooCommerce already has: SKU, GTIN/EAN, MPN and, under Shipping → Customs, the commodity code, country of origin and customs description.', 'order-codes-report-woocommerce' ); ?></p>
<p><?php esc_html_e( 'Each order keeps the codes it was placed with, so later catalog changes do not change old reports.', 'order-codes-report-woocommerce' ); ?></p>

<form method="post" action="options.php">
	<?php settings_fields( Settings::GROUP ); ?>
	<input type="hidden" name="<?php echo esc_attr( $ocrw_option ); ?>[submitted]" value="1" />

	<h2><?php esc_html_e( 'File', 'order-codes-report-woocommerce' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'File format', 'order-codes-report-woocommerce' ); ?></th>
			<td>
				<fieldset>
					<label>
						<input type="radio" name="<?php echo esc_attr( $ocrw_option ); ?>[format]" value="xlsx" <?php checked( $settings['format'], 'xlsx' ); ?> <?php disabled( ! $zip_available ); ?> />
						<?php esc_html_e( 'Excel (XLSX): codes stay text, leading zeros are kept', 'order-codes-report-woocommerce' ); ?>
					</label><br />
					<label>
						<input type="radio" name="<?php echo esc_attr( $ocrw_option ); ?>[format]" value="csv" <?php checked( $settings['format'], 'csv' ); ?> />
						<?php esc_html_e( 'CSV', 'order-codes-report-woocommerce' ); ?>
					</label>
					<?php if ( ! $zip_available ) : ?>
						<p class="description"><?php esc_html_e( 'XLSX needs the PHP zip extension, which this server does not have. Reports are sent as CSV.', 'order-codes-report-woocommerce' ); ?></p>
					<?php endif; ?>
				</fieldset>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="ocrw-delimiter"><?php esc_html_e( 'CSV delimiter', 'order-codes-report-woocommerce' ); ?></label></th>
			<td>
				<select id="ocrw-delimiter" name="<?php echo esc_attr( $ocrw_option ); ?>[delimiter]">
					<option value=";" <?php selected( $settings['delimiter'], ';' ); ?>><?php esc_html_e( 'Semicolon (;), for Excel with European settings', 'order-codes-report-woocommerce' ); ?></option>
					<option value="," <?php selected( $settings['delimiter'], ',' ); ?>><?php esc_html_e( 'Comma (,)', 'order-codes-report-woocommerce' ); ?></option>
				</select>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Columns', 'order-codes-report-woocommerce' ); ?></th>
			<td>
				<fieldset style="columns: 2; max-width: 640px;">
					<?php foreach ( $columns as $ocrw_key => $ocrw_label ) : ?>
						<label style="display: block;">
							<input type="checkbox" name="<?php echo esc_attr( $ocrw_option ); ?>[columns][]" value="<?php echo esc_attr( $ocrw_key ); ?>" <?php checked( in_array( $ocrw_key, $settings['columns'], true ) ); ?> />
							<?php echo esc_html( $ocrw_label ); ?>
						</label>
					<?php endforeach; ?>
				</fieldset>
				<p class="description"><?php esc_html_e( 'When no column is ticked, the default columns are used. Files with several orders always start with the order number and date. Amounts are after discounts; for partly refunded lines they cover the quantity that was kept.', 'order-codes-report-woocommerce' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="ocrw-unit"><?php esc_html_e( 'Default unit of measure', 'order-codes-report-woocommerce' ); ?></label></th>
			<td>
				<input type="text" class="small-text" id="ocrw-unit" name="<?php echo esc_attr( $ocrw_option ); ?>[unit]" value="<?php echo esc_attr( $settings['unit'] ); ?>" placeholder="<?php echo esc_attr( Settings::default_unit( Settings::defaults() ) ); ?>" />
				<p class="description"><?php esc_html_e( 'For products without their own unit (Product data → Shipping → Unit of measure).', 'order-codes-report-woocommerce' ); ?></p>
			</td>
		</tr>
	</table>

	<h2><?php esc_html_e( 'Customers', 'order-codes-report-woocommerce' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Who receives reports', 'order-codes-report-woocommerce' ); ?></th>
			<td>
				<fieldset>
					<label>
						<input type="radio" name="<?php echo esc_attr( $ocrw_option ); ?>[audience]" value="all" <?php checked( $settings['audience'], 'all' ); ?> />
						<?php esc_html_e( 'Every customer', 'order-codes-report-woocommerce' ); ?>
					</label><br />
					<label>
						<input type="radio" name="<?php echo esc_attr( $ocrw_option ); ?>[audience]" value="types" <?php checked( $settings['audience'], 'types' ); ?> />
						<?php esc_html_e( 'Only these customer types:', 'order-codes-report-woocommerce' ); ?>
					</label>
					<div style="margin: 8px 0 0 24px;">
						<?php foreach ( $customer_types as $ocrw_type => $ocrw_type_label ) : ?>
							<label style="display: block;">
								<input type="checkbox" name="<?php echo esc_attr( $ocrw_option ); ?>[customer_types][]" value="<?php echo esc_attr( $ocrw_type ); ?>" <?php checked( in_array( $ocrw_type, $settings['customer_types'], true ) ); ?> />
								<?php echo esc_html( $ocrw_type_label ); ?>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Business customers', 'order-codes-report-woocommerce' ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( $ocrw_option ); ?>[business_only]" value="1" <?php checked( $settings['business_only'] ); ?> />
					<?php esc_html_e( 'Only orders from businesses', 'order-codes-report-woocommerce' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'An order is from a business when it has a company name in the billing details, or a value in one of the fields below.', 'order-codes-report-woocommerce' ); ?></p>
				<p>
					<label for="ocrw-business-fields"><?php esc_html_e( 'Order fields with a business ID (VAT number, company ID)', 'order-codes-report-woocommerce' ); ?></label><br />
					<input type="text" class="regular-text code" id="ocrw-business-fields" name="<?php echo esc_attr( $ocrw_option ); ?>[business_fields]" value="<?php echo esc_attr( implode( ', ', $settings['business_fields'] ) ); ?>" placeholder="_billing_vat_number, _billing_eik" />
				</p>
				<p class="description"><?php esc_html_e( 'Order meta keys, separated by commas, as your checkout or invoicing plugin stores them. Optional.', 'order-codes-report-woocommerce' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Exceptions', 'order-codes-report-woocommerce' ); ?></th>
			<td>
				<p class="description">
					<?php
					printf(
						/* translators: %s: link to the Users screen. */
						esc_html__( 'A single customer can still be set to always or never receive reports, whatever these rules say: open the customer in %s (the "Product codes report" field), or select customers there and use the bulk actions.', 'order-codes-report-woocommerce' ),
						'<a href="' . esc_url( admin_url( 'users.php' ) ) . '">' . esc_html__( 'Users', 'order-codes-report-woocommerce' ) . '</a>'
					);
					?>
				</p>
			</td>
		</tr>
	</table>

	<h2><?php esc_html_e( 'Delivery', 'order-codes-report-woocommerce' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Emails', 'order-codes-report-woocommerce' ); ?></th>
			<td>
				<p>
					<?php if ( $email_enabled ) : ?>
						<?php esc_html_e( 'The "Product codes" email is on.', 'order-codes-report-woocommerce' ); ?>
					<?php else : ?>
						<?php esc_html_e( 'The "Product codes" email is off.', 'order-codes-report-woocommerce' ); ?>
					<?php endif; ?>
					<a href="<?php echo esc_url( $email_url ); ?>"><?php esc_html_e( 'Manage it in WooCommerce → Settings → Emails', 'order-codes-report-woocommerce' ); ?></a>
				</p>
				<p class="description"><?php esc_html_e( 'There you turn it on, choose when it is sent, edit its subject and text, and pick other WooCommerce emails that should carry the file too.', 'order-codes-report-woocommerce' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'My Account', 'order-codes-report-woocommerce' ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( $ocrw_option ); ?>[my_account]" value="1" <?php checked( $settings['my_account'] ); ?> />
					<?php esc_html_e( 'Let customers download reports in My Account: for each paid order, and for a period on the "Product codes" page', 'order-codes-report-woocommerce' ); ?>
				</label>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Download link in emails', 'order-codes-report-woocommerce' ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( $ocrw_option ); ?>[guest_links]" value="1" <?php checked( $settings['guest_links'] ); ?> />
					<?php esc_html_e( 'Add a download link to the "Product codes" email that works without signing in', 'order-codes-report-woocommerce' ); ?>
				</label>
				<p>
					<label for="ocrw-link-days"><?php esc_html_e( 'The link works for', 'order-codes-report-woocommerce' ); ?></label>
					<input type="number" class="small-text" min="1" max="365" id="ocrw-link-days" name="<?php echo esc_attr( $ocrw_option ); ?>[guest_link_days]" value="<?php echo esc_attr( (string) $settings['guest_link_days'] ); ?>" />
					<?php esc_html_e( 'days', 'order-codes-report-woocommerce' ); ?>
				</p>
				<p class="description"><?php esc_html_e( 'Off by default. Useful for guest orders. Anyone who has the email can use the link until it expires.', 'order-codes-report-woocommerce' ); ?></p>
			</td>
		</tr>
	</table>

	<?php submit_button(); ?>
</form>
