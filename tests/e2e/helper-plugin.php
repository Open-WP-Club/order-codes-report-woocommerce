<?php
/**
 * Test helpers loaded as a must-use plugin in the integration tests only.
 *
 * @package OpenWPClub\OrderCodesReport
 */

defined( 'ABSPATH' ) || exit;

// Keep every email instead of sending it.
add_filter(
	'pre_wp_mail',
	static function ( $result, array $mail ) {
		$files = array();
		foreach ( (array) $mail['attachments'] as $file ) {
			$files[] = array(
				'name'  => basename( $file ),
				'rows'  => ocrw_e2e_read_sheet( $file ),
			);
		}
		$mails   = get_option( 'ocrw_e2e_mails', array() );
		$mails[] = array(
			'to'      => $mail['to'],
			'subject' => $mail['subject'],
			'message' => $mail['message'],
			'files'   => $files,
		);
		update_option( 'ocrw_e2e_mails', $mails, false );

		return true;
	},
	10,
	2
);

/**
 * Rows of an XLSX or CSV report file.
 *
 * @param string $file Path.
 * @return list<list<string>>
 */
function ocrw_e2e_read_sheet( string $file ): array {
	if ( ! is_file( $file ) ) {
		return array();
	}

	if ( str_ends_with( $file, '.csv' ) ) {
		return ocrw_e2e_read_csv( (string) file_get_contents( $file ) );
	}

	$zip = new ZipArchive();
	$zip->open( $file );
	$sheet = simplexml_load_string( (string) $zip->getFromName( 'xl/worksheets/sheet1.xml' ) );
	$zip->close();

	$rows = array();
	foreach ( $sheet->sheetData->row as $row ) {
		$cells = array();
		foreach ( $row->c as $cell ) {
			$cells[] = 'inlineStr' === (string) $cell['t'] ? (string) $cell->is->t : (string) $cell->v;
		}
		$rows[] = $cells;
	}

	return $rows;
}

/**
 * Rows of CSV text.
 *
 * @param string $csv CSV text, with or without a byte order mark.
 * @return list<list<string>>
 */
function ocrw_e2e_read_csv( string $csv ): array {
	$csv = preg_replace( '/^\xEF\xBB\xBF/', '', $csv );
	$rows = array();
	foreach ( preg_split( '/\r\n|\n/', trim( $csv ) ) as $line ) {
		$rows[] = str_getcsv( $line, ';', '"', '' );
	}

	return $rows;
}

/**
 * Sign a user in for an HTTP request: the Cookie header, and the user set as current for nonces.
 *
 * @param int $user_id User ID.
 */
function ocrw_e2e_login( int $user_id ): string {
	$expires = time() + HOUR_IN_SECONDS;
	$token   = WP_Session_Tokens::get_instance( $user_id )->create( $expires );
	$auth    = wp_generate_auth_cookie( $user_id, $expires, 'auth', $token );
	$login   = wp_generate_auth_cookie( $user_id, $expires, 'logged_in', $token );

	$_COOKIE[ LOGGED_IN_COOKIE ] = $login;
	wp_set_current_user( $user_id );

	return AUTH_COOKIE . '=' . rawurlencode( $auth ) . '; ' . LOGGED_IN_COOKIE . '=' . rawurlencode( $login );
}

/**
 * A paid order of a product.
 *
 * @param int        $customer_id Customer, 0 for a guest.
 * @param WC_Product $product     Product.
 * @param int        $quantity    Quantity.
 * @param string     $company     Billing company.
 * @param string     $date        Order date, Y-m-d.
 */
function ocrw_e2e_order( int $customer_id, WC_Product $product, int $quantity = 1, string $company = '', string $date = '' ): WC_Order {
	$order = wc_create_order( array( 'customer_id' => $customer_id ) );
	$order->set_billing_email( $customer_id > 0 ? get_userdata( $customer_id )->user_email : 'guest@example.test' );
	$order->set_billing_first_name( 'Test' );
	$order->set_billing_company( $company );
	$order->add_product( $product, $quantity );
	$order->calculate_totals();
	if ( '' !== $date ) {
		$order->set_date_created( $date . 'T12:00:00' );
	}
	$order->set_status( 'processing' );
	$order->save();

	return $order;
}
