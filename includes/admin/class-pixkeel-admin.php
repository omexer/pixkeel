<?php
/**
 * Settings page (Settings API: options.php checks the nonce and capability).
 *
 * @package PixKeel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin UI.
 */
final class PixKeel_Admin {

	/** Menu slug. */
	const SLUG = 'pixkeel';

	/** Capability needed for the settings page. */
	const CAPABILITY = 'manage_options';

	/**
	 * Hooks.
	 */
	public static function register() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_filter( 'submenu_file', array( __CLASS__, 'highlight_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . PIXKEEL_BASENAME, array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Capability filter for the page and its option groups.
	 *
	 * @return string
	 */
	public static function capability() {
		/**
		 * Capability needed to change PixKeel settings.
		 *
		 * @param string $capability Capability.
		 */
		return (string) apply_filters( 'pixkeel_admin_capability', self::CAPABILITY );
	}

	/**
	 * Admin menu.
	 */
	public static function menu() {
		add_menu_page(
			__( 'PixKeel', 'pixkeel' ),
			__( 'PixKeel', 'pixkeel' ),
			self::capability(),
			self::SLUG,
			array( __CLASS__, 'render' ),
			'dashicons-chart-area',
			21 // Directly below Pages (20).
		);

		// One sidebar item per tab. All tabs share the PixKeel page, so every
		// item but the first is a plain link to it.
		foreach ( self::tabs() as $id => $label ) {
			add_submenu_page(
				self::SLUG,
				$label,
				esc_html( $label ),
				self::capability(),
				self::menu_slug( $id ),
				'general' === $id ? array( __CLASS__, 'render' ) : ''
			);
		}
	}

	/**
	 * Sidebar menu slug of a tab.
	 *
	 * @param string $tab Tab id.
	 * @return string
	 */
	private static function menu_slug( $tab ) {
		return 'general' === $tab ? self::SLUG : 'admin.php?page=' . self::SLUG . '&tab=' . rawurlencode( $tab );
	}

	/**
	 * Highlight the current tab in the sidebar.
	 *
	 * @param string|null $submenu_file Current submenu slug.
	 * @return string|null
	 */
	public static function highlight_menu( $submenu_file ) {
		global $plugin_page;
		return self::SLUG === $plugin_page ? self::menu_slug( self::current_tab() ) : $submenu_file;
	}

	/**
	 * Tabs.
	 *
	 * @return array id => label
	 */
	public static function tabs() {
		$tabs = array(
			'general' => __( 'Pixels', 'pixkeel' ),
		);
		if ( PixKeel::woocommerce_active() ) {
			$tabs['woocommerce'] = __( 'WooCommerce', 'pixkeel' );
		}

		/**
		 * Add admin tabs. Render a tab's own content on
		 * `pixkeel_admin_tab_{id}`; settings sections whose `tab` matches are
		 * rendered automatically.
		 *
		 * @param array $tabs id => label.
		 */
		return (array) apply_filters( 'pixkeel_admin_tabs', $tabs );
	}

	/**
	 * Current tab.
	 *
	 * @return string
	 */
	private static function current_tab() {
		$tabs = self::tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- tab navigation only.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		return isset( $tabs[ $tab ] ) ? $tab : 'general';
	}

	/**
	 * Register option groups (one per tab) and their sanitize callbacks.
	 */
	public static function register_settings() {
		$settings = pixkeel()->settings();
		foreach ( array_keys( self::tabs() ) as $tab ) {
			$group = 'pixkeel_' . $tab;
			foreach ( $settings->option_names( $tab ) as $option ) {
				// Sanitization is hooked once per option by PixKeel_Settings::hook_sanitize().
				register_setting(
					$group,
					$option,
					array(
						'type'         => 'array',
						'show_in_rest' => false,
						'default'      => array(),
					)
				);
			}
			add_filter(
				'option_page_capability_' . $group,
				array( __CLASS__, 'capability' )
			);
		}
	}

	/**
	 * Styles on our page only.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( $hook ) {
		// Registered everywhere so PixKeel Pro can reuse it on its own screens.
		wp_register_style( 'pixkeel-admin', PIXKEEL_URL . 'assets/css/admin.css', array(), PIXKEEL_VERSION );
		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'pixkeel-admin' );
	}

	/**
	 * Plugins screen links.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		$settings = '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Settings', 'pixkeel' ) . '</a>';
		array_unshift( $links, $settings );
		$upgrade = self::upgrade_url();
		if ( '' !== $upgrade ) {
			$links[] = '<a href="' . esc_url( $upgrade ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Upgrade to Pro', 'pixkeel' ) . '</a>';
		}
		return $links;
	}

	/**
	 * Upgrade link target ('' hides the link; PixKeel Pro hides it too).
	 *
	 * @return string
	 */
	public static function upgrade_url() {
		$url = defined( 'PIXKEEL_PRO_VERSION' ) ? '' : 'https://pixkeel.com/pro/';

		/**
		 * URL of the "Upgrade to Pro" link. Return '' to hide it.
		 *
		 * @param string $url URL.
		 */
		return (string) apply_filters( 'pixkeel_upgrade_url', $url );
	}

	/**
	 * Render the page.
	 */
	public static function render() {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'pixkeel' ) );
		}
		$tabs    = self::tabs();
		$current = self::current_tab();
		?>
		<div class="wrap pixkeel-ui pixkeel-wrap">
			<div class="pixkeel-header">
				<h1 class="pixkeel-title"><?php echo esc_html( $tabs[ $current ] ); ?></h1>
				<?php if ( '' !== self::upgrade_url() ) : ?>
					<a class="button button-primary" href="<?php echo esc_url( self::upgrade_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Upgrade to Pro', 'pixkeel' ); ?></a>
				<?php endif; ?>
			</div>
			<div class="pixkeel-body">
			<hr class="wp-header-end" />
			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only, set by options.php.
			if ( isset( $_GET['settings-updated'] ) && ! get_settings_errors( 'pixkeel' ) ) {
				add_settings_error( 'pixkeel', 'pixkeel_saved', __( 'Settings saved.', 'pixkeel' ), 'success' );
			}
			settings_errors( 'pixkeel' );

			if ( 'general' === $current ) {
				self::render_status();
			}
			self::render_sections( $current );

			/**
			 * Render custom content of a tab.
			 */
			do_action( 'pixkeel_admin_tab_' . $current );
			?>
			</div>
		</div>
		<?php
	}

	/**
	 * Status table.
	 */
	private static function render_status() {
		$integrations = pixkeel()->registry()->all();
		if ( ! $integrations ) {
			return;
		}
		?>
		<div class="pixkeel-card pixkeel-card-flush">
		<table class="widefat striped pixkeel-status">
			<thead><tr><th><?php esc_html_e( 'Integration', 'pixkeel' ); ?></th><th><?php esc_html_e( 'Status', 'pixkeel' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $integrations as $integration ) : ?>
				<tr>
					<td><?php echo esc_html( $integration->label() ); ?></td>
					<td>
						<?php
						if ( $integration->active() ) {
							echo '<span class="pixkeel-badge pixkeel-badge-ok">' . esc_html__( 'Active', 'pixkeel' ) . '</span>';
						} elseif ( ! $integration->enabled() ) {
							echo '<span class="pixkeel-badge">' . esc_html__( 'Switched off', 'pixkeel' ) . '</span>';
						} else {
							echo '<span class="pixkeel-badge pixkeel-badge-warn">' . esc_html__( 'Not set up: no ID yet', 'pixkeel' ) . '</span>';
						}
						?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>
		<?php
	}

	/**
	 * Render the settings sections of a tab as one form.
	 *
	 * @param string $tab Tab id.
	 */
	private static function render_sections( $tab ) {
		$settings = pixkeel()->settings();
		$sections = array_filter(
			$settings->sections(),
			static function ( $s ) use ( $tab ) {
				return $s['tab'] === $tab && ! empty( $s['fields'] );
			}
		);
		if ( ! $sections ) {
			return;
		}
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="pixkeel-form">
			<?php settings_fields( 'pixkeel_' . $tab ); ?>
			<?php foreach ( $sections as $id => $section ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $section['option'] . '[__sections][]' ); ?>" value="<?php echo esc_attr( $id ); ?>" />
				<div class="pixkeel-card">
				<h2><?php echo esc_html( $section['title'] ); ?></h2>
				<?php if ( '' !== $section['description'] ) : ?>
					<p class="description"><?php echo esc_html( $section['description'] ); ?></p>
				<?php endif; ?>
				<table class="form-table" role="presentation">
					<?php foreach ( $section['fields'] as $key => $field ) : ?>
						<?php self::render_field( $id, $key, $field, $section['option'] ); ?>
					<?php endforeach; ?>
				</table>
				</div>
			<?php endforeach; ?>
			<?php submit_button(); ?>
		</form>
		<?php
	}

	/**
	 * Render one field row.
	 *
	 * @param string $section Section id.
	 * @param string $key     Field key.
	 * @param array  $field   Definition.
	 * @param string $option  Option name.
	 */
	private static function render_field( $section, $key, array $field, $option ) {
		$type  = $field['type'] ?? 'text';
		$value = pixkeel()->settings()->get( $section, $key );
		$name  = $option . '[' . $section . '][' . $key . ']';
		$id    = 'pixkeel-' . $section . '-' . $key;
		$label = (string) ( $field['label'] ?? $key );
		?>
		<tr>
			<th scope="row">
				<?php if ( 'bool' === $type ) : ?>
					<?php echo esc_html( $label ); ?>
				<?php else : ?>
					<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
				<?php endif; ?>
			</th>
			<td>
				<?php
				switch ( $type ) {
					case 'bool':
						printf(
							'<label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s /> <span class="screen-reader-text">%4$s</span></label>',
							esc_attr( $id ),
							esc_attr( $name ),
							checked( (bool) $value, true, false ),
							esc_html__( 'On', 'pixkeel' )
						);
						break;
					case 'select':
						printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
						foreach ( (array) ( $field['choices'] ?? array() ) as $choice => $choice_label ) {
							printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $choice ), selected( (string) $value, (string) $choice, false ), esc_html( $choice_label ) );
						}
						echo '</select>';
						break;
					case 'textarea':
						printf( '<textarea id="%1$s" name="%2$s" rows="4" class="large-text">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( (string) $value ) );
						break;
					default:
						printf(
							'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="regular-text" placeholder="%4$s" autocomplete="off" />',
							esc_attr( $id ),
							esc_attr( $name ),
							esc_attr( (string) $value ),
							esc_attr( (string) ( $field['placeholder'] ?? '' ) )
						);
				}
				if ( ! empty( $field['description'] ) ) {
					echo '<p class="description">' . esc_html( $field['description'] ) . '</p>';
				}
				?>
			</td>
		</tr>
		<?php
	}
}
