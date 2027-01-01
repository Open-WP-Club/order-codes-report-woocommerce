<?php
/**
 * Settings screen.
 *
 * @package OpenWPClub\OrderCodesReport
 *
 * @var array{format: string, delimiter: string, columns: list<string>, emails: list<string>, audience: string, roles: list<string>, my_account: bool} $settings
 * @var array<string, string> $columns
 * @var array<string, string> $emails
 * @var array<string, string> $roles
 * @var bool                  $zip_available
 */

use OpenWPClub\OrderCodesReport\Settings;

defined( 'ABSPATH' ) || exit;

$ocrw_option = Settings::OPTION;
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Order Codes Report', 'order-codes-report-woocommerce' ); ?></h1>
	<?php settings_errors(); ?>
	<p><?php esc_html_e( 'Give customers a spreadsheet of the product codes in each order. The codes come from the product fields WooCommerce already has: SKU, GTIN/EAN, MPN and, under Shipping → Customs, the commodity code, country of origin and customs description.', 'order-codes-report-woocommerce' ); ?></p>
	<p><?php esc_html_e( 'Each order keeps the codes it was placed with, so later catalog changes do not change old reports.', 'order-codes-report-woocommerce' ); ?></p>

	<form method="post" action="options.php">
		<?php settings_fields( Settings::GROUP ); ?>
		<input type="hidden" name="<?php echo esc_attr( $ocrw_option ); ?>[submitted]" value="1" />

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
					<fieldset>
						<?php foreach ( $columns as $ocrw_key => $ocrw_label ) : ?>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( $ocrw_option ); ?>[columns][]" value="<?php echo esc_attr( $ocrw_key ); ?>" <?php checked( in_array( $ocrw_key, $settings['columns'], true ) ); ?> />
								<?php echo esc_html( $ocrw_label ); ?>
							</label><br />
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'When no column is ticked, the default columns are used.', 'order-codes-report-woocommerce' ); ?></p>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Attach to emails', 'order-codes-report-woocommerce' ); ?></th>
				<td>
					<fieldset>
						<?php foreach ( $emails as $ocrw_email_id => $ocrw_email_title ) : ?>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( $ocrw_option ); ?>[emails][]" value="<?php echo esc_attr( $ocrw_email_id ); ?>" <?php checked( in_array( $ocrw_email_id, $settings['emails'], true ) ); ?> />
								<?php echo esc_html( $ocrw_email_title ); ?>
							</label><br />
						<?php endforeach; ?>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Customers', 'order-codes-report-woocommerce' ); ?></th>
				<td>
					<fieldset>
						<label>
							<input type="radio" name="<?php echo esc_attr( $ocrw_option ); ?>[audience]" value="all" <?php checked( $settings['audience'], 'all' ); ?> />
							<?php esc_html_e( 'Every customer, guests included', 'order-codes-report-woocommerce' ); ?>
						</label><br />
						<label>
							<input type="radio" name="<?php echo esc_attr( $ocrw_option ); ?>[audience]" value="roles" <?php checked( $settings['audience'], 'roles' ); ?> />
							<?php esc_html_e( 'Only customers with one of these roles (for example, your B2B role):', 'order-codes-report-woocommerce' ); ?>
						</label>
						<div style="margin: 8px 0 0 24px;">
							<?php foreach ( $roles as $ocrw_role => $ocrw_role_name ) : ?>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $ocrw_option ); ?>[roles][]" value="<?php echo esc_attr( $ocrw_role ); ?>" <?php checked( in_array( $ocrw_role, $settings['roles'], true ) ); ?> />
									<?php echo esc_html( translate_user_role( $ocrw_role_name ) ); ?>
								</label><br />
							<?php endforeach; ?>
						</div>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'My Account', 'order-codes-report-woocommerce' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( $ocrw_option ); ?>[my_account]" value="1" <?php checked( $settings['my_account'] ); ?> />
						<?php esc_html_e( 'Let customers download the report of their paid orders from My Account', 'order-codes-report-woocommerce' ); ?>
					</label>
				</td>
			</tr>
		</table>

		<?php submit_button(); ?>
	</form>
</div>
