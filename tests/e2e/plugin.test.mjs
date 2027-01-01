/**
 * Integration tests: the plugin in WordPress with the real WooCommerce, in WordPress Playground.
 *
 * Run with `npm run test:e2e`. The first run downloads WordPress and WooCommerce.
 */
import { before, after, test } from 'node:test';
import assert from 'node:assert/strict';
import { startSite } from './site.mjs';

/**
 * Rows of a semicolon CSV report.
 *
 * @param {string} text CSV text.
 */
const csvRows = ( text ) =>
	text
		.replace( /^\uFEFF/, '' )
		.trim()
		.split( /\r?\n/ )
		.map( ( line ) => line.split( ';' ).map( ( cell ) => cell.replace( /^"(.*)"$/, '$1' ).replaceAll( '""', '"' ) ) );

/** @type {Awaited<ReturnType<typeof startSite>>} */
let site;

/**
 * Put the plugin settings back to the defaults, with some changes.
 *
 * @param {object} settings Settings to change.
 */
const settings = ( settings = {} ) =>
	`update_option( 'ocrw_settings', O\\Settings::sanitize( array_merge( O\\Settings::defaults(), json_decode( '${ JSON.stringify( settings ) }', true ) ) ) );`;

before( async () => {
	site = await startSite();
	await site.php( `
		if ( ${ process.env.OCRW_E2E_HPOS === 'yes' ? 'true' : 'false' } ) {
			// Store orders in WooCommerce's own tables (HPOS) instead of posts.
			wc_get_container()->get( Automattic\\WooCommerce\\Internal\\DataStores\\Orders\\DataSynchronizer::class )->create_database_tables();
			update_option( 'woocommerce_custom_orders_table_data_sync_enabled', 'no' );
			update_option( 'woocommerce_custom_orders_table_enabled', 'yes' );
		}
		update_option( 'woocommerce_weight_unit', 'kg' );
		// Skip the one-time redirect to the WooCommerce setup wizard after install.
		delete_transient( '_wc_activation_redirect' );
		update_option( 'woocommerce_onboarding_profile', array( 'skipped' => true ) );
		add_role( 'wholesale', 'Wholesale customer', array( 'read' => true ) );
		$good = new WC_Product_Simple();
		$good->set_name( 'Latex balloon' );
		$good->set_regular_price( '2' );
		$good->set_sku( 'BAL-001' );
		$good->set_global_unique_id( '3801234567898' );
		$good->set_customs_commodity_code( '95030099' );
		$good->set_customs_country_of_origin( 'BG' );
		$good->set_weight( '0.25' );
		$good->update_meta_data( '_ocrw_unit', 'pack' );
		$good->save();

		$bad = new WC_Product_Simple();
		$bad->set_name( 'Ribbon' );
		$bad->set_regular_price( '1' );
		$bad->set_global_unique_id( '3801234567893' );
		$bad->set_customs_commodity_code( '950300' );
		$bad->save();

		$buyer = wp_insert_user( array( 'user_login' => 'buyer', 'user_email' => 'buyer@example.test', 'user_pass' => wp_generate_password(), 'role' => 'wholesale' ) );
		$retail = wp_insert_user( array( 'user_login' => 'retail', 'user_email' => 'retail@example.test', 'user_pass' => wp_generate_password(), 'role' => 'customer' ) );
		update_option( 'ocrw_e2e', compact( 'buyer', 'retail' ) + array( 'good' => $good->get_id(), 'bad' => $bad->get_id() ) );
		ocrw_e2e_out( true );
	` );
}, { timeout: 600_000 } );

after( async () => {
	await site?.server[ Symbol.asyncDispose ]();
} );

const ids = `$ids = get_option( 'ocrw_e2e' ); $good = wc_get_product( $ids['good'] ); $bad = wc_get_product( $ids['bad'] );`;

test( 'an order keeps the codes it was placed with, and its file has amounts, unit and weight', async () => {
	const result = await site.php( `
		${ ids }
		${ settings( { columns: [ 'sku', 'gtin', 'commodity_code', 'unit', 'quantity', 'weight', 'unit_price', 'line_total', 'vat', 'line_total_incl' ] } ) }
		$order = ocrw_e2e_order( $ids['buyer'], $good, 4, 'Balloons Ltd' );
		$good->set_customs_commodity_code( '11111111' );
		$good->save();
		$path = O\\Report::write( wc_get_order( $order->get_id() ) );
		$good->set_customs_commodity_code( '95030099' );
		$good->save();
		ocrw_e2e_out( array( 'name' => basename( $path ), 'rows' => ocrw_e2e_read_sheet( $path ), 'id' => $order->get_id() ) );
		O\\Report::delete( $path );
	` );

	assert.equal( result.name, `order-${ result.id }-codes.xlsx` );
	assert.deepEqual( result.rows[ 0 ], [ 'SKU', 'EAN / GTIN', 'Commodity code (CN8 / HS)', 'Unit', 'Quantity', 'Weight (kg)', 'Unit price excl. VAT', 'Total excl. VAT', 'VAT', 'Total incl. VAT' ] );
	assert.deepEqual( result.rows[ 1 ], [ 'BAL-001', '3801234567898', '95030099', 'pack', '4', '1', '2.00', '8.00', '0.00', '8.00' ] );
} );

test( 'the Product codes email reaches only the chosen customer types', async () => {
	const result = await site.php( `
		${ ids }
		${ settings( { audience: 'types', customer_types: [ 'wholesale' ] } ) }
		update_option( 'woocommerce_ocrw_product_codes_settings', array( 'enabled' => 'yes', 'send_on' => 'completed', 'attach_to' => array( 'customer_completed_order' ) ) );
		delete_option( 'ocrw_e2e_mails' );
		ocrw_e2e_order( $ids['buyer'], $good, 2, 'Balloons Ltd' )->update_status( 'completed' );
		ocrw_e2e_order( $ids['retail'], $good, 1 )->update_status( 'completed' );
		ocrw_e2e_out( get_option( 'ocrw_e2e_mails', array() ) );
	` );

	const toBuyer = result.filter( ( mail ) => mail.to === 'buyer@example.test' );
	const toRetail = result.filter( ( mail ) => mail.to === 'retail@example.test' );
	const isCodesEmail = ( mail ) => mail.subject.startsWith( 'Product codes for your' );

	const buyerCodes = toBuyer.filter( isCodesEmail );
	assert.equal( buyerCodes.length, 1, 'One Product codes email.' );
	assert.match( buyerCodes[ 0 ].message, /95030099/, 'The codes table is in the email.' );

	const withFile = toBuyer.filter( ( mail ) => mail.files.length === 1 );
	assert.equal( withFile.length, 2, 'The Product codes email and the Completed order email carry the file.' );
	for ( const mail of withFile ) {
		assert.equal( mail.files[ 0 ].rows[ 1 ][ 0 ], 'BAL-001', mail.subject );
	}

	assert.ok( toRetail.length > 0, 'Retail customers still get the usual WooCommerce emails.' );
	assert.equal( toRetail.filter( isCodesEmail ).length, 0 );
	assert.ok( toRetail.every( ( mail ) => mail.files.length === 0 ) );
} );

test( 'business only: a company name or a business ID field is needed, exceptions still win', async () => {
	const result = await site.php( `
		${ ids }
		${ settings( { business_only: true, business_fields: '_billing_vat_number' } ) }
		$s = O\\Settings::get();
		$with_vat = ocrw_e2e_order( 0, $good );
		$with_vat->update_meta_data( '_billing_vat_number', 'BG123456789' );
		$with_vat->save();
		$retail = ocrw_e2e_order( $ids['retail'], $good );
		$before = O\\Access::customer_receives( $retail, $s );
		update_user_meta( $ids['retail'], O\\Access::USER_META, O\\Access::ALWAYS );
		$after = O\\Access::customer_receives( $retail, $s );
		delete_user_meta( $ids['retail'], O\\Access::USER_META );
		ocrw_e2e_out( array(
			'company' => O\\Access::customer_receives( ocrw_e2e_order( $ids['retail'], $good, 1, 'Shop Ltd' ), $s ),
			'vat'     => O\\Access::customer_receives( wc_get_order( $with_vat->get_id() ), $s ),
			'none'    => $before,
			'always'  => $after,
		) );
	` );

	assert.deepEqual( result, { company: true, vat: true, none: false, always: true } );
} );

test( 'the product check finds missing and invalid codes', async () => {
	const result = await site.php( `
		${ ids }
		$found = array();
		foreach ( O\\Product_Check::filter( O\\Product_Check::rows(), 'all' ) as $entry ) {
			$found[ $entry['row']['name'] ] = $entry['problems'];
		}
		ocrw_e2e_out( $found );
	` );

	assert.deepEqual( result, { Ribbon: [ 'not_cn8', 'bad_gtin', 'no_sku' ] } );
} );

test( 'a customer downloads a period from My Account: only their own paid orders', async () => {
	const prepared = await site.php( `
		${ ids }
		${ settings( { format: 'csv', audience: 'types', customer_types: [ 'wholesale' ] } ) }
		$first  = ocrw_e2e_order( $ids['buyer'], $good, 1, 'Balloons Ltd', '2026-11-03' );
		$second = ocrw_e2e_order( $ids['buyer'], $good, 5, 'Balloons Ltd', '2026-11-20' );
		$later  = ocrw_e2e_order( $ids['buyer'], $good, 7, 'Balloons Ltd', '2026-12-02' );
		$other  = ocrw_e2e_order( $ids['retail'], $good, 9, '', '2026-11-10' );
		$retail_menu = ( function () use ( $ids ) { wp_set_current_user( $ids['retail'] ); return array_keys( wc_get_account_menu_items() ); } )();
		$cookie = ocrw_e2e_login( $ids['buyer'] );
		ocrw_e2e_out( array(
			'cookie'  => $cookie,
			'nonce'   => wp_create_nonce( O\\Period_Export::CUSTOMER_ACTION ),
			'menu'    => array_keys( wc_get_account_menu_items() ),
			'retail_menu' => $retail_menu,
			'orders'  => array( $first->get_order_number(), $second->get_order_number(), $later->get_order_number(), $other->get_order_number() ),
		) );
	` );

	assert.ok( prepared.menu.includes( 'product-codes' ) );
	assert.ok( ! prepared.retail_menu.includes( 'product-codes' ), 'Retail customers are not a chosen type.' );

	const url = `${ site.url }/wp-admin/admin-post.php?action=ocrw_period_download&_wpnonce=${ prepared.nonce }&from=2026-11-01&to=2026-11-30`;
	const response = await fetch( url, { headers: { cookie: prepared.cookie }, redirect: 'manual' } );
	assert.equal( response.status, 200 );
	assert.match( response.headers.get( 'content-disposition' ), /product-codes-2026-11-01-2026-11-30\.csv/ );

	const rows = csvRows( await response.text() );
	assert.deepEqual( rows[ 0 ].slice( 0, 2 ), [ 'Order', 'Order date' ] );
	assert.deepEqual( rows.slice( 1 ).map( ( row ) => row[ 0 ] ), prepared.orders.slice( 0, 2 ) );
	assert.deepEqual( rows.slice( 1 ).map( ( row ) => row[ 1 ] ), [ '2026-11-03', '2026-11-20' ] );

	const empty = await fetch( url.replace( '2026-11-01', '2020-01-01' ).replace( '2026-11-30', '2020-01-31' ), { headers: { cookie: prepared.cookie } } );
	assert.equal( empty.status, 200, 'Back on the My Account page.' );
	assert.match( await empty.text(), /There are no paid orders with products in this period\./ );

	const backwards = await fetch( url.replace( '2026-11-01', '2026-12-01' ), { headers: { cookie: prepared.cookie } } );
	assert.equal( backwards.status, 200 );
	assert.match( await backwards.text(), /Choose a start date before the end date/ );

	const forged = await fetch( url.replace( prepared.nonce, 'nope' ), { headers: { cookie: prepared.cookie }, redirect: 'manual' } );
	assert.equal( forged.status, 403 );
} );

test( 'shop managers export a period and have the bulk action on the orders screen', async () => {
	const prepared = await site.php( `
		${ ids }
		${ settings( { format: 'csv' } ) }
		$first  = ocrw_e2e_order( $ids['buyer'], $good, 2, 'Balloons Ltd' );
		$second = ocrw_e2e_order( $ids['retail'], $good, 3 );
		$cookie = ocrw_e2e_login( 1 );
		ocrw_e2e_out( array(
			'cookie' => $cookie,
			'nonce'  => wp_create_nonce( O\\Period_Export::ADMIN_ACTION ),
			'bulk_nonce' => wp_create_nonce( Automattic\\WooCommerce\\Utilities\\OrderUtil::custom_orders_table_usage_is_enabled() ? 'bulk-orders' : 'bulk-posts' ),
			'hpos'   => Automattic\\WooCommerce\\Utilities\\OrderUtil::custom_orders_table_usage_is_enabled(),
			'orders' => array( $first->get_id(), $second->get_id() ),
			'bulk'   => array_keys( apply_filters( 'bulk_actions-woocommerce_page_wc-orders', array() ) ),
			'legacy' => array_keys( apply_filters( 'bulk_actions-edit-shop_order', array() ) ),
		) );
	` );

	assert.ok( prepared.bulk.includes( 'ocrw_download_codes' ) );
	assert.ok( prepared.legacy.includes( 'ocrw_download_codes' ) );

	const response = await fetch(
		`${ site.url }/wp-admin/admin-post.php?action=ocrw_admin_export&_wpnonce=${ prepared.nonce }&from=2026-11-01&to=2026-11-30&email=buyer%40example.test`,
		{ headers: { cookie: prepared.cookie }, redirect: 'manual' }
	);
	assert.equal( response.status, 200, response.headers.get( 'location' ) ?? '' );
	const rows = csvRows( await response.text() );
	assert.equal( rows.length, 3, 'The header and the two November orders of buyer@example.test.' );

	assert.equal( prepared.hpos, process.env.OCRW_E2E_HPOS === 'yes', 'The order storage under test.' );
	// The orders screen of the storage WooCommerce uses: its own tables (HPOS) or posts.
	const screen = prepared.hpos ? 'admin.php?page=wc-orders' : 'edit.php?post_type=shop_order';
	const field = prepared.hpos ? 'id' : 'post';
	const query = prepared.orders.map( ( id ) => `${ field }%5B%5D=${ id }` ).join( '&' );
	const bulk = await fetch(
		`${ site.url }/wp-admin/${ screen }&action=ocrw_download_codes&_wpnonce=${ prepared.bulk_nonce }&${ query }`,
		{ headers: { cookie: prepared.cookie }, redirect: 'manual' }
	);
	assert.equal( bulk.status, 200, bulk.headers.get( 'location' ) ?? '' );
	assert.match( bulk.headers.get( 'content-disposition' ), /orders-product-codes-\d{4}-\d{2}-\d{2}\.csv/ );
	const bulkRows = csvRows( await bulk.text() );
	assert.deepEqual( bulkRows.slice( 1 ).map( ( row ) => [ row[ 0 ], row[ 2 ] ] ), prepared.orders.map( ( id ) => [ String( id ), 'BAL-001' ] ) );
} );

test( 'guest download links are off by default, and signed and checked when turned on', async () => {
	const off = await site.php( `
		${ ids }
		${ settings() }
		ocrw_e2e_out( O\\Guest_Link::url( ocrw_e2e_order( 0, $good ) ) );
	` );
	assert.equal( off, '' );

	const on = await site.php( `
		${ ids }
		${ settings( { guest_links: true, guest_link_days: 3 } ) }
		delete_option( 'ocrw_e2e_mails' );
		$order = ocrw_e2e_order( 0, $good, 2 );
		$order->update_status( 'completed' );
		$mails = get_option( 'ocrw_e2e_mails', array() );
		$codes = array_values( array_filter( $mails, static fn ( $mail ) => str_starts_with( $mail['subject'], 'Product codes for your' ) ) );
		preg_match( '/href="([^"]*ocrw_guest_download[^"]*)"/', $codes[0]['message'] ?? '', $match );
		ocrw_e2e_out( html_entity_decode( $match[1] ?? '' ) );
	` );
	assert.match( on, /action=ocrw_guest_download/ );

	const link = on.replace( /^https?:\/\/[^/]+/, site.url );
	const response = await fetch( link, { redirect: 'manual' } );
	assert.equal( response.status, 200 );
	assert.match( response.headers.get( 'content-type' ), /spreadsheetml/ );

	const tampered = await fetch( link.replace( /expires=(\d+)/, ( _, time ) => `expires=${ Number( time ) + 86400 }` ), { redirect: 'manual' } );
	assert.equal( tampered.status, 403 );
} );

test( 'the Product codes email works in the block email editor', async () => {
	const result = await site.php( `
		${ ids }
		${ settings() }
		$order = ocrw_e2e_order( $ids['buyer'], $good, 3, 'Balloons Ltd' );
		$emails = WC()->mailer()->get_emails();
		$email = $emails['OCRW_Product_Codes_Email'];
		$email->object = $order;
		ocrw_e2e_out( array(
			'registered' => in_array( 'ocrw_product_codes', (array) apply_filters( 'woocommerce_transactional_emails_for_block_editor', array() ), true ),
			'template'   => wc_get_template_html( 'emails/block/product-codes.php', array(), '', OCRW_DIR . 'views/' ),
			'content'    => $email->get_block_editor_email_template_content(),
		) );
	` );

	assert.equal( result.registered, true );
	assert.match( result.template, /<!-- wp:woocommerce\/email-content/ );
	assert.match( result.template, /##WOO_CONTENT##/ );
	assert.match( result.template, /<!--\[woocommerce\/order-number\]-->/ );
	assert.match( result.content, /BAL-001/ );
} );
