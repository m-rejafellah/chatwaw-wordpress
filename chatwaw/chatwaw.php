<?php
/**
 * Plugin Name:       ChatWaw
 * Plugin URI:        https://github.com/m-rejafellah/chatwaw-wordpress
 * Description:       Live chat for your site. See who is online and on which page, and answer your visitors from inside WordPress.
 * Version:           0.3.2
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            ChatWaw
 * Author URI:        https://chatwaw.io
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       chatwaw
 */

defined( 'ABSPATH' ) || exit;

define( 'CHATWAW_VERSION', '0.3.2' );
define( 'CHATWAW_OPTION', 'chatwaw_settings' );
define( 'CHATWAW_WIDGET_URL', 'https://cdn.chatwaw.io/widget.js' );
define( 'CHATWAW_APP_URL', 'https://app.chatwaw.io' );

/**
 * The only thing this plugin stores is the website's public widget key.
 * It is public by design (it is printed in the page source), so nothing
 * secret is ever saved in WordPress.
 */
function chatwaw_get_settings() {
	$saved = get_option( CHATWAW_OPTION, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return array(
		'key'     => isset( $saved['key'] ) && is_string( $saved['key'] ) ? $saved['key'] : '',
		'enabled' => ! isset( $saved['enabled'] ) || (bool) $saved['enabled'],
	);
}

/**
 * Accepts either the bare key or the whole install snippet pasted from the
 * dashboard, and returns the key, or '' when there is no valid key in it.
 */
function chatwaw_extract_key( $input ) {
	if ( ! is_string( $input ) ) {
		return '';
	}
	$input = trim( $input );
	if ( preg_match( '/data-key\s*=\s*["\']([^"\']+)["\']/', $input, $m ) ) {
		$input = $m[1];
	}
	return preg_match( '/^cw_[A-Za-z0-9_-]{16,64}$/', $input ) ? $input : '';
}

function chatwaw_sanitize_settings( $input ) {
	$current = chatwaw_get_settings();
	$input   = is_array( $input ) ? $input : array();
	$raw     = isset( $input['key'] ) ? wp_unslash( $input['key'] ) : '';
	$key     = chatwaw_extract_key( $raw );

	if ( '' === $key && '' !== trim( (string) $raw ) ) {
		add_settings_error( CHATWAW_OPTION, 'chatwaw_bad_key', __( 'That does not look like a ChatWaw widget key. Copy it again from your ChatWaw dashboard.', 'chatwaw' ) );
		$key = $current['key']; // keep the last good key
	}

	return array(
		'key'     => $key,
		'enabled' => ! empty( $input['enabled'] ),
	);
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'chatwaw',
			CHATWAW_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'chatwaw_sanitize_settings',
				'default'           => array(),
			)
		);
	}
);

/**
 * Who may open the inbox inside WordPress. Administrators by default; a site can widen it, for example to
 * editors: add_filter( 'chatwaw_inbox_capability', function () { return 'edit_others_posts'; } );
 * Opening the page is not enough to read anything: the person still has to approve with a ChatWaw login.
 */
function chatwaw_inbox_capability() {
	$cap = apply_filters( 'chatwaw_inbox_capability', 'manage_options' );
	return is_string( $cap ) && '' !== $cap ? $cap : 'manage_options';
}

/**
 * The address of the embedded inbox for this site's key, or '' when there is no valid key.
 * ChatWaw only lets this page be framed by the domains registered for that key, over HTTPS.
 */
function chatwaw_inbox_url() {
	$settings = chatwaw_get_settings();
	$key      = chatwaw_extract_key( $settings['key'] );
	return '' === $key ? '' : CHATWAW_APP_URL . '/embed?key=' . rawurlencode( $key );
}

/** This site's host name without "www.", as it should be registered in ChatWaw. */
function chatwaw_site_host() {
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	return is_string( $host ) ? preg_replace( '/^www\./', '', strtolower( $host ) ) : '';
}

/**
 * Where the "Connect to ChatWaw" button leads. ChatWaw sends the administrator back to this site's settings page
 * with the website's public key, so nobody copies a key by hand. The nonce in the return address is checked when
 * they come back: a key that arrives without it is ignored.
 */
function chatwaw_connect_url() {
	$return = add_query_arg(
		array(
			'page'          => 'chatwaw-settings',
			'chatwaw_state' => wp_create_nonce( 'chatwaw_connect' ),
		),
		admin_url( 'admin.php' )
	);
	return CHATWAW_APP_URL . '/#connect-site?return=' . rawurlencode( $return );
}

/**
 * Coming back from ChatWaw: save the key that was handed over.
 * Returns 'connected', 'refused' (not an administrator, or the nonce is missing or wrong, or not a key) or '' (nothing to do).
 */
function chatwaw_handle_connect_return( $query ) {
	if ( ! is_array( $query ) || ! isset( $query['chatwaw_key'] ) ) {
		return '';
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return 'refused';
	}
	$state = isset( $query['chatwaw_state'] ) && is_string( $query['chatwaw_state'] ) ? sanitize_text_field( wp_unslash( $query['chatwaw_state'] ) ) : '';
	if ( '' === $state || ! wp_verify_nonce( $state, 'chatwaw_connect' ) ) {
		return 'refused';
	}
	$key = chatwaw_extract_key( is_string( $query['chatwaw_key'] ) ? wp_unslash( $query['chatwaw_key'] ) : '' );
	if ( '' === $key ) {
		return 'refused';
	}
	update_option(
		CHATWAW_OPTION,
		array(
			'key'     => $key,
			'enabled' => true,
		)
	);
	return 'connected';
}

add_action(
	'admin_init',
	function () {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the nonce is verified inside chatwaw_handle_connect_return().
		$result = chatwaw_handle_connect_return( $_GET );
		if ( '' === $result ) {
			return;
		}
		// Reload without the key and the nonce in the address.
		wp_safe_redirect( add_query_arg( array( 'page' => 'chatwaw-settings', 'chatwaw_result' => $result ), admin_url( 'admin.php' ) ) );
		exit;
	}
);

add_action(
	'admin_menu',
	function () {
		add_menu_page(
			__( 'ChatWaw', 'chatwaw' ),
			__( 'ChatWaw', 'chatwaw' ),
			chatwaw_inbox_capability(),
			'chatwaw',
			'chatwaw_render_inbox_page',
			'dashicons-format-chat',
			81
		);
		add_submenu_page( 'chatwaw', __( 'ChatWaw inbox', 'chatwaw' ), __( 'Inbox', 'chatwaw' ), chatwaw_inbox_capability(), 'chatwaw', 'chatwaw_render_inbox_page' );
		add_submenu_page( 'chatwaw', __( 'ChatWaw settings', 'chatwaw' ), __( 'Settings', 'chatwaw' ), 'manage_options', 'chatwaw-settings', 'chatwaw_render_settings_page' );
	}
);

// The plugin's own stylesheet, on its two pages only.
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( is_string( $hook ) && false !== strpos( $hook, 'chatwaw' ) ) {
			wp_enqueue_style( 'chatwaw-admin', plugins_url( 'assets/admin.css', __FILE__ ), array(), CHATWAW_VERSION );
		}
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=chatwaw-settings' ) ) . '">' . esc_html__( 'Settings', 'chatwaw' ) . '</a>' );
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=chatwaw' ) ) . '">' . esc_html__( 'Inbox', 'chatwaw' ) . '</a>' );
		return $links;
	}
);

function chatwaw_render_header( $active ) {
	$settings = chatwaw_get_settings();
	$live     = '' !== $settings['key'] && $settings['enabled'];
	?>
	<header class="chatwaw-head">
		<div class="chatwaw-brand">
			<span class="chatwaw-logo dashicons dashicons-format-chat" aria-hidden="true"></span>
			<strong>ChatWaw</strong>
			<span class="chatwaw-pill <?php echo $live ? 'is-on' : 'is-off'; ?>">
				<?php
				if ( $live ) {
					esc_html_e( 'Chat is live on your site', 'chatwaw' );
				} elseif ( '' === $settings['key'] ) {
					esc_html_e( 'Not connected yet', 'chatwaw' );
				} else {
					esc_html_e( 'Chat is switched off', 'chatwaw' );
				}
				?>
			</span>
		</div>
		<nav class="chatwaw-tabs" aria-label="<?php esc_attr_e( 'ChatWaw', 'chatwaw' ); ?>">
			<a class="<?php echo 'inbox' === $active ? 'is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=chatwaw' ) ); ?>"><?php esc_html_e( 'Inbox', 'chatwaw' ); ?></a>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<a class="<?php echo 'settings' === $active ? 'is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=chatwaw-settings' ) ); ?>"><?php esc_html_e( 'Settings', 'chatwaw' ); ?></a>
			<?php endif; ?>
		</nav>
	</header>
	<?php
}

/**
 * The inbox: ChatWaw's own page in a frame. WordPress stores no ChatWaw password, token or API key, and this
 * site's code cannot read what is inside the frame. The frame is sandboxed: it cannot navigate this admin page.
 */
function chatwaw_render_inbox_page() {
	if ( ! current_user_can( chatwaw_inbox_capability() ) ) {
		return;
	}
	$url = chatwaw_inbox_url();
	?>
	<div class="wrap chatwaw-wrap">
		<h1 class="screen-reader-text"><?php esc_html_e( 'ChatWaw inbox', 'chatwaw' ); ?></h1>
		<?php chatwaw_render_header( 'inbox' ); ?>

		<?php if ( '' === $url ) : ?>
			<section class="chatwaw-card chatwaw-empty">
				<h2><?php esc_html_e( 'Connect this site to ChatWaw', 'chatwaw' ); ?></h2>
				<p><?php esc_html_e( 'Paste your widget key in the settings. The chat then appears on your site, and your conversations appear here.', 'chatwaw' ); ?></p>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<a class="button button-primary button-hero" href="<?php echo esc_url( admin_url( 'admin.php?page=chatwaw-settings' ) ); ?>"><?php esc_html_e( 'Open settings', 'chatwaw' ); ?></a>
				<?php endif; ?>
			</section>
		<?php elseif ( ! is_ssl() ) : ?>
			<section class="chatwaw-card chatwaw-empty">
				<h2><?php esc_html_e( 'The inbox needs a secure admin (HTTPS)', 'chatwaw' ); ?></h2>
				<p><?php esc_html_e( 'For your safety ChatWaw only shows conversations inside an admin opened over HTTPS. The chat on your site keeps working. You can answer from the ChatWaw dashboard.', 'chatwaw' ); ?></p>
				<a class="button button-primary" href="<?php echo esc_url( CHATWAW_APP_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open the ChatWaw dashboard', 'chatwaw' ); ?></a>
			</section>
		<?php else : ?>
			<div class="chatwaw-frame">
				<iframe
					src="<?php echo esc_url( $url ); ?>"
					title="<?php esc_attr_e( 'ChatWaw inbox', 'chatwaw' ); ?>"
					sandbox="allow-scripts allow-same-origin allow-forms allow-popups allow-popups-to-escape-sandbox allow-downloads"
					allow="clipboard-write"
					referrerpolicy="strict-origin"
					loading="eager"></iframe>
			</div>
			<p class="chatwaw-foot">
				<?php
				printf(
					/* translators: 1: this site's domain, 2: link to the ChatWaw dashboard */
					esc_html__( 'Nothing shows above? In ChatWaw, under Websites, check that %1$s is listed as an address of this website. You can also answer from the %2$s.', 'chatwaw' ),
					'<code>' . esc_html( chatwaw_site_host() ) . '</code>',
					'<a href="' . esc_url( CHATWAW_APP_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'ChatWaw dashboard', 'chatwaw' ) . '</a>'
				);
				?>
			</p>
		<?php endif; ?>
	</div>
	<?php
}

function chatwaw_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings = chatwaw_get_settings();
	?>
	<div class="wrap chatwaw-wrap">
		<h1 class="screen-reader-text"><?php esc_html_e( 'ChatWaw settings', 'chatwaw' ); ?></h1>
		<?php chatwaw_render_header( 'settings' ); ?>
		<?php settings_errors( CHATWAW_OPTION ); ?>
		<?php
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only chooses which fixed sentence to show.
		$result = isset( $_GET['chatwaw_result'] ) ? sanitize_text_field( wp_unslash( $_GET['chatwaw_result'] ) ) : '';
		if ( 'connected' === $result ) :
			?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Connected. The chat is now live on your site. Open Inbox to answer your visitors from here.', 'chatwaw' ); ?></p></div>
		<?php elseif ( 'refused' === $result ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'The connection could not be completed. Press Connect to ChatWaw and try again.', 'chatwaw' ); ?></p></div>
		<?php endif; ?>

		<div class="chatwaw-grid">
			<section class="chatwaw-card">
				<h2><?php esc_html_e( 'Connection', 'chatwaw' ); ?></h2>
				<?php if ( '' === $settings['key'] ) : ?>
					<p><?php esc_html_e( 'One click: log in to ChatWaw (or create a free account), confirm, and you are sent back here with the chat switched on.', 'chatwaw' ); ?></p>
				<?php else : ?>
					<p><?php esc_html_e( 'This site is connected to ChatWaw.', 'chatwaw' ); ?></p>
				<?php endif; ?>
				<?php if ( is_ssl() ) : ?>
					<p><a class="button button-primary button-hero" href="<?php echo esc_url( chatwaw_connect_url() ); ?>"><?php echo esc_html( '' === $settings['key'] ? __( 'Connect to ChatWaw', 'chatwaw' ) : __( 'Connect again', 'chatwaw' ) ); ?></a></p>
				<?php else : ?>
					<p class="description"><?php esc_html_e( 'One-click connection needs an admin opened over HTTPS. You can still paste the key below.', 'chatwaw' ); ?></p>
				<?php endif; ?>
				<form method="post" action="options.php" class="chatwaw-form">
					<?php settings_fields( 'chatwaw' ); ?>
					<label for="chatwaw-key"><?php esc_html_e( 'Widget key (filled in for you when you connect)', 'chatwaw' ); ?></label>
					<input type="text" id="chatwaw-key" class="code" autocomplete="off" spellcheck="false"
						name="<?php echo esc_attr( CHATWAW_OPTION ); ?>[key]"
						value="<?php echo esc_attr( $settings['key'] ); ?>" placeholder="cw_..." />
					<p class="description"><?php esc_html_e( 'Paste the key, or the whole install code. The key is public: nothing secret is stored in WordPress.', 'chatwaw' ); ?></p>

					<label class="chatwaw-switch">
						<input type="checkbox" name="<?php echo esc_attr( CHATWAW_OPTION ); ?>[enabled]" value="1" <?php checked( $settings['enabled'] ); ?> />
						<span><?php esc_html_e( 'Show the chat widget to visitors', 'chatwaw' ); ?></span>
					</label>
					<?php submit_button( __( 'Save', 'chatwaw' ), 'primary', 'submit', false ); ?>
				</form>
			</section>

			<section class="chatwaw-card">
				<h2><?php esc_html_e( 'How to connect', 'chatwaw' ); ?></h2>
				<ol class="chatwaw-steps">
					<li><?php esc_html_e( 'Press Connect to ChatWaw.', 'chatwaw' ); ?></li>
					<li><?php esc_html_e( 'Log in, or create your free account.', 'chatwaw' ); ?></li>
					<li>
						<?php
						printf(
							/* translators: %s: this site's domain */
							esc_html__( 'Confirm that %s is your site. You come back here and the chat is live.', 'chatwaw' ),
							'<code>' . esc_html( chatwaw_site_host() ) . '</code>'
						);
						?>
					</li>
					<li><?php esc_html_e( 'Open Inbox and press Connect once more to answer your visitors from WordPress.', 'chatwaw' ); ?></li>
				</ol>
			</section>
		</div>
	</div>
	<?php
}

/**
 * Front end: one script tag, loaded from the ChatWaw CDN. The chat itself runs
 * in a sandboxed iframe, so it cannot read or change anything on this site.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$settings = chatwaw_get_settings();
		if ( '' === $settings['key'] || ! $settings['enabled'] ) {
			return;
		}
		// Version is null on purpose: the CDN controls caching of widget.js.
		wp_enqueue_script( 'chatwaw-widget', CHATWAW_WIDGET_URL, array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	}
);

function chatwaw_script_tag( $tag, $handle ) {
	if ( 'chatwaw-widget' !== $handle ) {
		return $tag;
	}
	$settings = chatwaw_get_settings();
	if ( '' === chatwaw_extract_key( $settings['key'] ) ) {
		return '';
	}
	// Built from scratch so no other plugin's attributes can end up on the tag.
	// The extra attributes ask cache plugins (LiteSpeed, WP Rocket, Cloudflare) not to merge or delay it: merged, it loses its key.
	return '<script src="' . esc_url( CHATWAW_WIDGET_URL ) . '" data-key="' . esc_attr( $settings['key'] ) . '" async data-no-optimize="1" data-no-defer="1" data-no-minify="1" data-cfasync="false" nowprocket></script>' . "\n"; // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript
}
add_filter( 'script_loader_tag', 'chatwaw_script_tag', 10, 2 );
