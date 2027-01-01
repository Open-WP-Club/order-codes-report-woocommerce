<?php
/**
 * PHPUnit bootstrap: loads the plugin classes with small WooCommerce and WordPress fakes.
 * WordPress functions are mocked per test with Brain Monkey.
 */

$autoloader = dirname( __DIR__ ) . '/vendor/autoload.php';
if ( ! file_exists( $autoloader ) ) {
	echo 'Please run `composer install` before running tests.' . PHP_EOL;
	exit( 1 );
}
require_once $autoloader;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/wordpress/' );
}
define( 'OCRW_VERSION', '0.3.0' );
define( 'DAY_IN_SECONDS', 86400 );
define( 'ARRAY_A', 'ARRAY_A' );
define( 'OCRW_FILE', dirname( __DIR__ ) . '/order-codes-report-woocommerce.php' );
define( 'OCRW_DIR', dirname( __DIR__ ) . '/' );
define( 'OCRW_URL', 'https://example.com/wp-content/plugins/order-codes-report-woocommerce/' );

/**
 * Product fake of an older WooCommerce: every getter returns the matching value from $props.
 */
class WC_Product {
	/** @var array<string, mixed> */
	public array $props;

	public int $parent_id;

	/** @param array<string, mixed> $props */
	public function __construct( array $props = array(), int $parent_id = 0 ) {
		$this->props     = $props;
		$this->parent_id = $parent_id;
	}

	public function get_parent_id(): int {
		return $this->parent_id;
	}

	public function get_sku() {
		return $this->props['sku'] ?? '';
	}

	public function get_global_unique_id() {
		return $this->props['gtin'] ?? '';
	}

	public function get_weight() {
		return $this->props['weight'] ?? '';
	}

	public function get_meta( string $key, bool $single = true ) {
		return '_ocrw_unit' === $key ? ( $this->props['unit'] ?? '' ) : '';
	}
}

/**
 * Product of a WooCommerce version with MPN and the customs fields (11.3+). The base fake has neither.
 */
class WC_Product_With_Customs extends WC_Product {
	public function get_mpn() {
		return $this->props['mpn'] ?? '';
	}

	public function get_customs_commodity_code() {
		return $this->props['commodity_code'] ?? null;
	}

	public function get_customs_country_of_origin() {
		return $this->props['country_of_origin'] ?? null;
	}

	public function get_customs_description() {
		return $this->props['customs_description'] ?? null;
	}
}

/**
 * Order line fake with in-memory meta.
 */
class WC_Order_Item_Product {
	/** @var array<string, mixed> */
	public array $meta = array();

	public int $saves = 0;

	public function __construct(
		public string $name = 'Balloon',
		public float $quantity = 1,
		public ?WC_Product $product = null,
		public float $total = 0,
		public float $total_tax = 0
	) {}

	public function get_total(): float {
		return $this->total;
	}

	public function get_total_tax(): float {
		return $this->total_tax;
	}

	public function get_name(): string {
		return $this->name;
	}

	public function get_quantity(): float {
		return $this->quantity;
	}

	public function get_product() {
		return $this->product ?? false;
	}

	public function get_meta( string $key, bool $single = true ) {
		return $this->meta[ $key ] ?? '';
	}

	public function update_meta_data( string $key, $value ): void {
		$this->meta[ $key ] = $value;
	}

	public function save(): int {
		++$this->saves;
		return 1;
	}
}

/**
 * Order fake.
 */
class WC_Order {
	/**
	 * @param array<int, WC_Order_Item_Product> $items    Lines keyed by item ID.
	 * @param array<int, float>                 $refunded Refunded quantity per item ID (negative, as WooCommerce returns it).
	 */
	public function __construct(
		public array $items = array(),
		public int $customer_id = 0,
		public string $status = 'completed',
		public array $refunded = array(),
		public int $id = 1042,
		public string $billing_company = '',
		public array $meta = array(),
		public string $order_key = 'test'
	) {}

	public function get_meta( string $key, bool $single = true ) {
		return $this->meta[ $key ] ?? '';
	}

	public function get_currency(): string {
		return 'EUR';
	}

	public function get_date_created() {
		return null;
	}

	public function get_order_key(): string {
		return $this->order_key;
	}

	public function get_billing_company(): string {
		return $this->billing_company;
	}

	public function get_items(): array {
		return $this->items;
	}

	public function get_qty_refunded_for_item( int $item_id ): float {
		return $this->refunded[ $item_id ] ?? 0;
	}

	public function get_customer_id(): int {
		return $this->customer_id;
	}

	public function has_status( $statuses ): bool {
		return in_array( $this->status, (array) $statuses, true );
	}

	public function get_id(): int {
		return $this->id;
	}

	public function get_order_number(): string {
		return (string) $this->id;
	}
}

/**
 * User fake.
 */
class WP_User {
	/** @param list<string> $roles */
	public function __construct( public array $roles = array(), public int $ID = 0 ) {}

	public function exists(): bool {
		return $this->ID > 0;
	}
}

foreach ( array( 'columns', 'settings', 'snapshot', 'spreadsheet', 'report', 'access', 'customer-access', 'email-options', 'download', 'emails', 'account', 'product-unit', 'product-check', 'period-export', 'bulk-download', 'guest-link' ) as $ocrw_class ) {
	require_once OCRW_DIR . 'includes/class-' . $ocrw_class . '.php';
}
