<?php
/**
 * The "Product codes" WooCommerce email.
 *
 * Loaded only from the woocommerce_email_classes filter, once WC_Email exists.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * Sends the customer the product codes of an order, with the report file attached.
 * Listed with the other emails in WooCommerce → Settings → Emails.
 */
class Product_Codes_Email extends \WC_Email {

	/**
	 * Whether the current send was started by a shop manager from the order screen.
	 *
	 * @var bool
	 */
	private bool $sent_by_manager = false;

	/**
	 * Set up the email.
	 */
	public function __construct() {
		$this->id             = Email_Options::ID;
		$this->customer_email = true;
		$this->title          = __( 'Product codes', 'order-codes-report-woocommerce' );
		$this->description    = __( 'Sends customers a spreadsheet with the product codes of their order (SKU, EAN, commodity code). Who receives it is set in WooCommerce → Order Codes Report.', 'order-codes-report-woocommerce' );
		$this->email_group    = 'order-updates';
		$this->template_base  = OCRW_DIR . 'views/';
		$this->template_html  = 'emails/product-codes.php';
		$this->template_plain = 'emails/plain/product-codes.php';
		$this->placeholders   = array(
			'{order_date}'   => '',
			'{order_number}' => '',
		);

		add_action( 'woocommerce_order_status_completed_notification', array( $this, 'trigger_completed' ), 10, 2 );
		foreach ( array( 'pending', 'failed', 'on-hold', 'cancelled' ) as $from ) {
			add_action( 'woocommerce_order_status_' . $from . '_to_processing_notification', array( $this, 'trigger_processing' ), 10, 2 );
		}

		parent::__construct();
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'Product codes for your {site_title} order #{order_number}', 'order-codes-report-woocommerce' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Product codes for order #{order_number}', 'order-codes-report-woocommerce' );
	}

	/**
	 * Default text under the table.
	 *
	 * @return string
	 */
	public function get_default_additional_content() {
		return __( 'The attached file lists the same codes for your records.', 'order-codes-report-woocommerce' );
	}

	/**
	 * The email's settings: WooCommerce's own fields plus when to send it and which other emails get the file.
	 */
	public function init_form_fields() {
		parent::init_form_fields();

		$fields = array();
		foreach ( $this->form_fields as $key => $field ) {
			$fields[ $key ] = $field;
			if ( 'enabled' !== $key ) {
				continue;
			}

			// Off until the shop turns it on, the same default Email_Options::is_turned_on() uses.
			$fields['enabled']['default'] = 'no';

			$fields['send_on']   = array(
				'title'       => __( 'Send when the order is', 'order-codes-report-woocommerce' ),
				'type'        => 'select',
				'class'       => 'wc-enhanced-select',
				'default'     => 'completed',
				'options'     => array(
					'completed'  => __( 'Completed', 'order-codes-report-woocommerce' ),
					'processing' => __( 'Processing (paid)', 'order-codes-report-woocommerce' ),
				),
				'desc_tip'    => true,
				'description' => __( 'Shop managers can also send it any time from the order screen: Order actions → Email product codes to customer.', 'order-codes-report-woocommerce' ),
			);
			$fields['attach_to'] = array(
				'title'       => __( 'Also attach the file to', 'order-codes-report-woocommerce' ),
				'type'        => 'multiselect',
				'class'       => 'wc-enhanced-select',
				'default'     => array(),
				'options'     => array(),
				'desc_tip'    => true,
				'description' => __( 'Other WooCommerce emails that carry the same file, for customers who receive reports. This works even when this email is turned off.', 'order-codes-report-woocommerce' ),
			);
		}

		$this->form_fields = $fields;
	}

	/**
	 * Fill in the list of other emails. It is built late: the mailer is still loading when this email is constructed.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function get_form_fields() {
		$fields = parent::get_form_fields();
		if ( isset( $fields['attach_to'] ) && did_action( 'woocommerce_email' ) ) {
			$fields['attach_to']['options'] = Settings::email_choices();
		}

		return $fields;
	}

	/**
	 * Send when an order is completed.
	 *
	 * @param int   $order_id Order ID.
	 * @param mixed $order    The order.
	 */
	public function trigger_completed( $order_id, $order = false ): void {
		if ( 'completed' === Email_Options::send_on() ) {
			$this->trigger( (int) $order_id, $order );
		}
	}

	/**
	 * Send when an order is paid and processing.
	 *
	 * @param int   $order_id Order ID.
	 * @param mixed $order    The order.
	 */
	public function trigger_processing( $order_id, $order = false ): void {
		if ( 'processing' === Email_Options::send_on() ) {
			$this->trigger( (int) $order_id, $order );
		}
	}

	/**
	 * Send the email.
	 *
	 * @param int   $order_id Order ID.
	 * @param mixed $order    The order.
	 * @param bool  $manual   Sent by a shop manager: ignores the on/off switch and the customer rules.
	 * @return bool Whether the email was sent.
	 */
	public function trigger( $order_id, $order = false, bool $manual = false ): bool {
		if ( ! $order instanceof \WC_Order ) {
			$order = wc_get_order( $order_id );
		}
		if ( ! $order instanceof \WC_Order ) {
			return false;
		}

		if ( ! $manual && ( ! $this->is_enabled() || ! Access::customer_receives( $order, Settings::get() ) ) ) {
			return false;
		}

		$this->setup_locale();

		$this->object                         = $order;
		$this->sent_by_manager                = $manual;
		$this->recipient                      = $order->get_billing_email();
		$this->placeholders['{order_date}']   = wc_format_datetime( $order->get_date_created() );
		$this->placeholders['{order_number}'] = $order->get_order_number();

		$sent = false;
		if ( $this->get_recipient() && array() !== Snapshot::lines( $order ) ) {
			$sent = (bool) $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}

		$this->restore_locale();

		return $sent;
	}

	/**
	 * The attachments: whatever other plugins add, plus the report file.
	 *
	 * @return array<int, string>
	 */
	public function get_attachments() {
		$attachments = parent::get_attachments();
		$attachments = is_array( $attachments ) ? $attachments : array();

		if ( $this->object instanceof \WC_Order ) {
			$path = Report::write( $this->object );
			if ( null !== $path ) {
				Emails::remove_after_request( $path );
				$attachments[] = $path;
			}
		}

		return $attachments;
	}

	/**
	 * HTML body.
	 *
	 * @return string
	 */
	public function get_content_html() {
		return wc_get_template_html( $this->template_html, $this->template_args( false ), '', $this->template_base );
	}

	/**
	 * Plain text body.
	 *
	 * @return string
	 */
	public function get_content_plain() {
		return wc_get_template_html( $this->template_plain, $this->template_args( true ), '', $this->template_base );
	}

	/**
	 * The content that replaces the email content placeholder of the block email editor: the codes table.
	 *
	 * @return string
	 */
	public function get_block_editor_email_template_content() {
		$args = $this->template_args( false );

		return wc_get_template_html(
			'emails/codes-table.php',
			array(
				'rows'      => $args['rows'],
				'guest_url' => $args['guest_url'],
			),
			'',
			$this->template_base
		);
	}

	/**
	 * Variables for the templates.
	 *
	 * @param bool $plain_text Whether this is the plain text version.
	 * @return array{order: \WC_Order|null, rows: list<list<string>>, email_heading: string, additional_content: string, sent_to_admin: bool, plain_text: bool, email: self, sent_by_manager: bool, guest_url: string}
	 */
	private function template_args( bool $plain_text ): array {
		$order = $this->object instanceof \WC_Order ? $this->object : null;

		return array(
			'order'              => $order,
			'rows'               => null === $order ? array() : Report::rows( Snapshot::lines( $order ), Settings::get()['columns'] ),
			'email_heading'      => $this->get_heading(),
			'additional_content' => $this->get_additional_content(),
			'sent_to_admin'      => false,
			'plain_text'         => $plain_text,
			'email'              => $this,
			'sent_by_manager'    => $this->sent_by_manager,
			'guest_url'          => null === $order ? '' : Guest_Link::url( $order ),
		);
	}
}
