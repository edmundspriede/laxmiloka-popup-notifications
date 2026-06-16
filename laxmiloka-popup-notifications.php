<?php
/**
 * Plugin Name:       Laxmiloka Popup Notifications
 * Description:       A shared Interactivity API popup/toast service. Any other Interactivity widget on the page can push notification / success / error popups by calling the "laxmiloka/popups" store. Popups are either self-destructable (auto-dismiss after a configurable time) or require user input (blocking close button).
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Ed
 * Text Domain:       laxmiloka-popup-notifications
 *
 * No shortcode is required: the popup stack is injected into the footer of every
 * front-end page so the store is always available. Drop [lpn_demo] on a page to
 * see (and copy) a working cross-widget integration.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LPN_VERSION', '1.0.0' );
define( 'LPN_FILE', __FILE__ );
define( 'LPN_PATH', plugin_dir_path( __FILE__ ) );
define( 'LPN_URL', plugin_dir_url( __FILE__ ) );

/*
 * Where the popup stack is anchored. Override in wp-config.php with e.g.
 *   define( 'LPN_POSITION', 'top-right' );
 * Falls back to the "lpn_position" option, then to "bottom-right".
 * Valid values: top-left, top-right, top-center,
 *               bottom-left, bottom-right, bottom-center.
 */
// define( 'LPN_POSITION', 'bottom-right' );

/*
 * How long (ms) a self-destructable popup stays before it auto-dismisses.
 * Override in wp-config.php with e.g. define( 'LPN_DURATION', 8000 );
 * Falls back to the "lpn_duration" option, then to 5000.
 */
// define( 'LPN_DURATION', 5000 );

final class LPN_Plugin {

	/** Shared store namespace. Consumers call store( LPN_Plugin::STORE ). */
	const STORE = 'laxmiloka/popups';

	/** Allowed anchor positions. */
	const POSITIONS = array(
		'top-left',
		'top-right',
		'top-center',
		'bottom-left',
		'bottom-right',
		'bottom-center',
	);

	public function __construct() {
		add_action( 'init', array( $this, 'register_assets' ) );
		// Always available on the front end so any widget can use the store.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_footer', array( $this, 'render_stack' ) );

		// Optional copy/paste demo widget.
		add_shortcode( 'lpn_demo', array( $this, 'render_demo' ) );
	}

	/* ------------------------------------------------------------------ *
	 * Configuration helpers — constant, then option, then default. All
	 * filterable so other code (e.g. per-template overrides) can adjust.
	 * ------------------------------------------------------------------ */

	/** Anchor position for the popup stack. */
	public static function position() {
		$position = defined( 'LPN_POSITION' )
			? LPN_POSITION
			: get_option( 'lpn_position', 'bottom-right' );

		$position = apply_filters( 'lpn/position', $position );

		return in_array( $position, self::POSITIONS, true ) ? $position : 'bottom-right';
	}

	/** Default auto-dismiss delay (ms) for self-destructable popups. */
	public static function duration() {
		$duration = defined( 'LPN_DURATION' )
			? (int) LPN_DURATION
			: (int) get_option( 'lpn_duration', 5000 );

		$duration = (int) apply_filters( 'lpn/duration', $duration );

		return max( 1000, $duration );
	}

	/* ------------------------------------------------------------------ *
	 * Assets — Interactivity API script module + stylesheet.
	 * ------------------------------------------------------------------ */

	public function register_assets() {
		wp_register_script_module(
			'lpn-popups',
			LPN_URL . 'assets/js/frontend.js',
			array( '@wordpress/interactivity' ),
			LPN_VERSION
		);

		// Demo widget — depends on the popups module so the store is loaded.
		wp_register_script_module(
			'lpn-demo',
			LPN_URL . 'assets/js/demo.js',
			array( '@wordpress/interactivity', 'lpn-popups' ),
			LPN_VERSION
		);

		wp_register_style(
			'lpn-popups',
			LPN_URL . 'assets/css/frontend.css',
			array(),
			LPN_VERSION
		);
	}

	public function enqueue() {
		wp_enqueue_script_module( 'lpn-popups' );
		wp_enqueue_style( 'lpn-popups' );
	}

	/* ------------------------------------------------------------------ *
	 * The popup stack. Printed once in the footer of every front-end page.
	 * ------------------------------------------------------------------ */

	public function render_stack() {
		//if ( is_admin() ) {
		//	return;
		//}

		// Seed the shared store. Consumers read/extend this same namespace.
		wp_interactivity_state(
			self::STORE,
			array(
				'position'        => self::position(),
				'defaultDuration' => self::duration(),
				'popups'          => array(), // Filled at runtime by actions.add().
			)
		);

		ob_start();
		?>
		<div
			class="lpn-stack"
			data-wp-interactive="<?php echo esc_attr( self::STORE ); ?>"
			data-wp-bind--data-position="state.position"
			aria-live="polite"
			aria-atomic="false">

			<template data-wp-each--popup="state.popups" data-wp-each-key="context.popup.id">
				<div
					class="lpn-popup"
					data-wp-bind--data-type="context.popup.type"
					data-wp-bind--role="state.popupRole"
					data-wp-class--is-leaving="context.popup.leaving"
					data-wp-init="callbacks.scheduleDismiss">

					<span class="lpn-popup__icon" aria-hidden="true">
						<svg class="lpn-icon lpn-icon--notification" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
						</svg>
						<svg class="lpn-icon lpn-icon--success" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
						</svg>
						<svg class="lpn-icon lpn-icon--error" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>
						</svg>
					</span>

					<div class="lpn-popup__body">
						<p class="lpn-popup__message" data-wp-text="context.popup.message"></p>
						<!-- Optional action link (e.g. "please login here"). -->
						<a class="lpn-popup__link"
							data-wp-bind--href="context.popup.linkUrl"
							data-wp-bind--hidden="!context.popup.linkUrl"
							data-wp-text="context.popup.linkText"></a>
					</div>

					<!-- Close button only for popups that need user input. -->
					<button
						type="button"
						class="lpn-popup__close"
						data-wp-bind--hidden="context.popup.destructable"
						data-wp-on--click="actions.dismiss"
						aria-label="<?php esc_attr_e( 'Close', 'laxmiloka-popup-notifications' ); ?>"><i class="eicon-editor-close" aria-hidden="true"></i></button>
				</div>
			</template>
		</div>
		<?php
		echo wp_interactivity_process_directives( ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/* ------------------------------------------------------------------ *
	 * Demo widget — a self-contained Interactivity widget in its OWN store
	 * that pushes popups into the shared "laxmiloka/popups" store. This is
	 * exactly the pattern any other widget (e.g. your forms) would use.
	 * ------------------------------------------------------------------ */

	public function render_demo() {
		wp_enqueue_script_module( 'lpn-demo' );

		ob_start();
		?>
		<div class="lpn-demo" data-wp-interactive="laxmiloka/popup-demo">
			<p><strong><?php esc_html_e( 'Popup demo', 'laxmiloka-popup-notifications' ); ?></strong></p>
			<div class="lpn-demo__row">
				<button type="button" class="lpn-demo__btn" data-wp-on--click="actions.notify"><?php esc_html_e( 'Notification (auto)', 'laxmiloka-popup-notifications' ); ?></button>
				<button type="button" class="lpn-demo__btn" data-wp-on--click="actions.success"><?php esc_html_e( 'Success (auto)', 'laxmiloka-popup-notifications' ); ?></button>
				<button type="button" class="lpn-demo__btn" data-wp-on--click="actions.error"><?php esc_html_e( 'Error (blocking)', 'laxmiloka-popup-notifications' ); ?></button>
			</div>
		</div>
		<?php
		echo wp_interactivity_process_directives( ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

new LPN_Plugin();
