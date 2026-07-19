<?php
/**
 * Settings screen.
 *
 * @package AdminMenuMarker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Admin_Menu_Marker_Settings {

	/**
	 * Register settings page.
	 */
	public static function register_page(): void {
		add_options_page(
			__( 'Admin Menu Marker', 'admin-menu-marker' ),
			__( 'Admin Menu Marker', 'admin-menu-marker' ),
			'manage_options',
			'admin-menu-marker',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Register option.
	 */
	public static function register_setting(): void {
		register_setting(
			'admin_menu_marker_group',
			Admin_Menu_Marker_Plugin::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array(),
			)
		);

		register_setting(
			'admin_menu_marker_group',
			Admin_Menu_Marker_Plugin::GENERAL_OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_general' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Sanitize general settings.
	 *
	 * @param mixed $input Submitted input.
	 * @return array
	 */
	public static function sanitize_general( $input ): array {
		if ( ! is_array( $input ) ) {
			return array();
		}

		return array(
			'menu_search'     => ! empty( $input['menu_search'] ) ? 1 : 0,
			'command_palette' => ! empty( $input['command_palette'] ) ? 1 : 0,
			'enable_recent'    => ! empty( $input['enable_recent'] ) ? 1 : 0,
			'enable_frequent'  => ! empty( $input['enable_frequent'] ) ? 1 : 0,
		);
	}

	/**
	 * Sanitize settings.
	 *
	 * @param mixed $input Submitted input.
	 * @return array
	 */
	public static function sanitize( $input ): array {
		if ( ! is_array( $input ) ) {
			return array();
		}

		$allowed_ids = array_keys( Admin_Menu_Marker_Menu_Registry::get_items() );
		$clean       = array();

		foreach ( $allowed_ids as $menu_id ) {
			$enabled = ! empty( $input[ $menu_id ]['enabled'] );
			$pinned  = ! empty( $input[ $menu_id ]['pinned'] );
			$icon    = isset( $input[ $menu_id ]['icon'] ) ? sanitize_key( $input[ $menu_id ]['icon'] ) : '';

			$allowed_icons = array_keys( self::get_icon_options() );
			if ( ! in_array( $icon, $allowed_icons, true ) ) {
				$icon = '';
			}

			if ( ! $enabled && ! $pinned && '' === $icon ) {
				continue;
			}

			$color = isset( $input[ $menu_id ]['color'] )
				? sanitize_hex_color( $input[ $menu_id ]['color'] )
				: '';

			if ( ! $color ) {
				$color = '#d63638';
			}

			$style = isset( $input[ $menu_id ]['style'] )
				? sanitize_key( $input[ $menu_id ]['style'] )
				: 'background';

			if ( ! in_array( $style, array( 'background', 'border', 'dot' ), true ) ) {
				$style = 'background';
			}

			$clean[ $menu_id ] = array(
				'enabled' => $enabled ? 1 : 0,
				'pinned'  => $pinned ? 1 : 0,
				'color'   => $color,
				'style'   => $style,
				'icon'    => $icon,
			);
		}

		return $clean;
	}

	/**
	 * Return the curated Dashicons available for menu overrides.
	 *
	 * @return array<string,string>
	 */
	private static function get_icon_options(): array {
		return array(
			''                  => __( 'Use original icon', 'admin-menu-marker' ),
			'dashicons-admin-home' => __( 'Home', 'admin-menu-marker' ),
			'dashicons-admin-post' => __( 'Posts', 'admin-menu-marker' ),
			'dashicons-admin-page' => __( 'Pages', 'admin-menu-marker' ),
			'dashicons-admin-media' => __( 'Media', 'admin-menu-marker' ),
			'dashicons-admin-plugins' => __( 'Plugins', 'admin-menu-marker' ),
			'dashicons-admin-users' => __( 'Users', 'admin-menu-marker' ),
			'dashicons-admin-tools' => __( 'Tools', 'admin-menu-marker' ),
			'dashicons-admin-settings' => __( 'Settings', 'admin-menu-marker' ),
			'dashicons-cart' => __( 'Cart', 'admin-menu-marker' ),
			'dashicons-products' => __( 'Products', 'admin-menu-marker' ),
			'dashicons-store' => __( 'Store', 'admin-menu-marker' ),
			'dashicons-chart-bar' => __( 'Chart', 'admin-menu-marker' ),
			'dashicons-email' => __( 'Email', 'admin-menu-marker' ),
			'dashicons-tickets-alt' => __( 'Tickets', 'admin-menu-marker' ),
			'dashicons-star-filled' => __( 'Star', 'admin-menu-marker' ),
			'dashicons-marker' => __( 'Marker', 'admin-menu-marker' ),
			'dashicons-search' => __( 'Search', 'admin-menu-marker' ),
			'dashicons-performance' => __( 'Performance', 'admin-menu-marker' ),
			'dashicons-shield' => __( 'Shield', 'admin-menu-marker' ),
		);
	}

	/**
	 * Render settings page.
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$items    = Admin_Menu_Marker_Menu_Registry::get_items();
		$settings = get_option( Admin_Menu_Marker_Plugin::OPTION_NAME, array() );
		$general  = get_option( Admin_Menu_Marker_Plugin::GENERAL_OPTION_NAME, array() );

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		if ( ! is_array( $general ) ) {
			$general = array();
		}

		$reset_scope = isset( $_GET['amm_reset'] ) ? sanitize_key( wp_unslash( $_GET['amm_reset'] ) ) : '';
		if ( in_array( $reset_scope, array( 'recent', 'frequent', 'all' ), true ) ) {
			$messages = array(
				'recent'   => __( 'Recently used menu data was reset.', 'admin-menu-marker' ),
				'frequent' => __( 'Frequently used menu data was reset.', 'admin-menu-marker' ),
				'all'      => __( 'All menu activity data was reset.', 'admin-menu-marker' ),
			);
			?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $messages[ $reset_scope ] ); ?></p></div>
			<?php
		}
		?>
		<div class="wrap amm-wrap">
			<h1><?php esc_html_e( 'Admin Menu Marker', 'admin-menu-marker' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Highlight the admin menu entries that you use most often. Every menu entry can have its own color and marker style.', 'admin-menu-marker' ); ?>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'admin_menu_marker_group' ); ?>

				<div class="amm-general-settings">
					<h2><?php esc_html_e( 'General features', 'admin-menu-marker' ); ?></h2>
					<label>
						<input
							type="checkbox"
							name="<?php echo esc_attr( Admin_Menu_Marker_Plugin::GENERAL_OPTION_NAME ); ?>[menu_search]"
							value="1"
							<?php checked( ! empty( $general['menu_search'] ) ); ?>
						>
						<strong><?php esc_html_e( 'Enable admin menu search', 'admin-menu-marker' ); ?></strong>
					</label>
					<p class="description"><?php esc_html_e( 'Adds a compact search field above the left admin menu. The menu is filtered immediately while typing.', 'admin-menu-marker' ); ?></p>

					<label class="amm-general-option">
						<input
							type="checkbox"
							name="<?php echo esc_attr( Admin_Menu_Marker_Plugin::GENERAL_OPTION_NAME ); ?>[command_palette]"
							value="1"
							<?php checked( ! empty( $general['command_palette'] ) ); ?>
						>
						<strong><?php esc_html_e( 'Enable quick navigation with Ctrl + K', 'admin-menu-marker' ); ?></strong>
					</label>
					<p class="description"><?php esc_html_e( 'Opens a searchable command palette for the visible admin menu. Use the arrow keys and Enter to navigate.', 'admin-menu-marker' ); ?></p>

					<label class="amm-general-option">
						<input type="checkbox" name="<?php echo esc_attr( Admin_Menu_Marker_Plugin::GENERAL_OPTION_NAME ); ?>[enable_recent]" value="1" <?php checked( ! empty( $general['enable_recent'] ) ); ?>>
						<strong><?php esc_html_e( 'Show recently used menu items', 'admin-menu-marker' ); ?></strong>
					</label>
					<p class="description"><?php esc_html_e( 'Shows up to five recently opened admin menu items for the current user.', 'admin-menu-marker' ); ?></p>

					<label class="amm-general-option">
						<input type="checkbox" name="<?php echo esc_attr( Admin_Menu_Marker_Plugin::GENERAL_OPTION_NAME ); ?>[enable_frequent]" value="1" <?php checked( ! empty( $general['enable_frequent'] ) ); ?>>
						<strong><?php esc_html_e( 'Show frequently used menu items', 'admin-menu-marker' ); ?></strong>
					</label>
					<p class="description"><?php esc_html_e( 'Counts menu openings locally per user and shows the five most frequently used entries.', 'admin-menu-marker' ); ?></p>
				</div>

				<div class="notice notice-info inline amm-pin-help">
					<p><strong><?php esc_html_e( 'How pinning works', 'admin-menu-marker' ); ?></strong></p>
					<p><?php esc_html_e( 'Select the checkbox in the Pin column and save the settings. The menu item will then appear in a separate Pinned section at the top of the WordPress admin menu while remaining available in its original position.', 'admin-menu-marker' ); ?></p>
				</div>

				<table class="widefat striped amm-table">
					<thead>
						<tr>
							<th class="amm-column-enabled"><?php esc_html_e( 'Active', 'admin-menu-marker' ); ?></th>
							<th class="amm-column-pinned" title="<?php esc_attr_e( 'Show this item in the Pinned section at the top of the admin menu.', 'admin-menu-marker' ); ?>"><?php esc_html_e( 'Pin', 'admin-menu-marker' ); ?></th>
							<th><?php esc_html_e( 'Menu item', 'admin-menu-marker' ); ?></th>
							<th class="amm-column-color"><?php esc_html_e( 'Color', 'admin-menu-marker' ); ?></th>
							<th class="amm-column-style"><?php esc_html_e( 'Marker style', 'admin-menu-marker' ); ?></th>
							<th class="amm-column-icon"><?php esc_html_e( 'Icon', 'admin-menu-marker' ); ?></th>
							<th><?php esc_html_e( 'Preview', 'admin-menu-marker' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $items as $menu_id => $item ) : ?>
							<?php
							$config  = isset( $settings[ $menu_id ] ) && is_array( $settings[ $menu_id ] ) ? $settings[ $menu_id ] : array();
							$enabled = ! empty( $config['enabled'] );
							$pinned  = ! empty( $config['pinned'] );
							$color   = ! empty( $config['color'] ) ? $config['color'] : '#d63638';
							$style   = ! empty( $config['style'] ) ? $config['style'] : 'background';
							$icon    = isset( $config['icon'] ) ? sanitize_key( $config['icon'] ) : '';
							$name    = Admin_Menu_Marker_Plugin::OPTION_NAME . '[' . $menu_id . ']';
							?>
							<tr class="amm-setting-row" data-menu-label="<?php echo esc_attr( $item['label'] ); ?>">
								<td>
									<label>
										<input
											type="checkbox"
											class="amm-enabled"
											name="<?php echo esc_attr( $name ); ?>[enabled]"
											value="1"
											<?php checked( $enabled ); ?>
										>
										<span class="screen-reader-text"><?php /* translators: %s: Admin menu item label. */ echo esc_html( sprintf( __( 'Activate %s', 'admin-menu-marker' ), $item['label'] ) ); ?></span>
									</label>
								</td>
								<td>
									<label>
										<input
											type="checkbox"
											class="amm-pinned"
											name="<?php echo esc_attr( $name ); ?>[pinned]"
											value="1"
											<?php checked( $pinned ); ?>
										>
										<span class="screen-reader-text"><?php /* translators: %s: Admin menu item label. */ echo esc_html( sprintf( __( 'Pin %s', 'admin-menu-marker' ), $item['label'] ) ); ?></span>
									</label>
								</td>
								<td>
									<strong><?php echo esc_html( $item['label'] ); ?></strong>
									<div class="amm-menu-slug"><?php echo esc_html( $item['slug'] ); ?></div>
								</td>
								<td>
									<input
										type="color"
										class="amm-color"
										name="<?php echo esc_attr( $name ); ?>[color]"
										value="<?php echo esc_attr( $color ); ?>"
										aria-label="<?php /* translators: %s: Admin menu item label. */ echo esc_attr( sprintf( __( 'Color for %s', 'admin-menu-marker' ), $item['label'] ) ); ?>"
									>
								</td>
								<td>
									<select
										class="amm-style"
										name="<?php echo esc_attr( $name ); ?>[style]"
										aria-label="<?php /* translators: %s: Admin menu item label. */ echo esc_attr( sprintf( __( 'Marker style for %s', 'admin-menu-marker' ), $item['label'] ) ); ?>"
									>
										<option value="background" <?php selected( $style, 'background' ); ?>><?php esc_html_e( 'Full background', 'admin-menu-marker' ); ?></option>
										<option value="border" <?php selected( $style, 'border' ); ?>><?php esc_html_e( 'Colored border', 'admin-menu-marker' ); ?></option>
										<option value="dot" <?php selected( $style, 'dot' ); ?>><?php esc_html_e( 'Colored dot', 'admin-menu-marker' ); ?></option>
									</select>
								</td>
								<td>
									<select
										class="amm-icon"
										name="<?php echo esc_attr( $name ); ?>[icon]"
										aria-label="<?php /* translators: %s: Admin menu item label. */ echo esc_attr( sprintf( __( 'Icon for %s', 'admin-menu-marker' ), $item['label'] ) ); ?>"
									>
										<?php foreach ( self::get_icon_options() as $icon_class => $icon_label ) : ?>
											<option value="<?php echo esc_attr( $icon_class ); ?>" <?php selected( $icon, $icon_class ); ?>><?php echo esc_html( $icon_label ); ?></option>
										<?php endforeach; ?>
									</select>
								</td>
								<td>
									<div class="amm-preview" aria-hidden="true">
										<span class="amm-preview-dot"></span>
										<span class="amm-preview-label"><?php echo esc_html( $item['label'] ); ?></span>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<?php submit_button( __( 'Save markers', 'admin-menu-marker' ) ); ?>
			</form>

			<div class="amm-activity-tools">
				<h2><?php esc_html_e( 'Menu activity data', 'admin-menu-marker' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Reset the locally stored recent and usage history for your current WordPress user account.', 'admin-menu-marker' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="admin_menu_marker_reset_activity">
					<?php wp_nonce_field( 'admin_menu_marker_reset_activity' ); ?>
					<button type="submit" class="button" name="scope" value="recent"><?php esc_html_e( 'Reset recently used', 'admin-menu-marker' ); ?></button>
					<button type="submit" class="button" name="scope" value="frequent"><?php esc_html_e( 'Reset frequently used', 'admin-menu-marker' ); ?></button>
					<button type="submit" class="button button-secondary" name="scope" value="all" onclick="return window.confirm('<?php echo esc_js( __( 'Reset all menu activity data for your user account?', 'admin-menu-marker' ) ); ?>');"><?php esc_html_e( 'Reset all activity data', 'admin-menu-marker' ); ?></button>
				</form>
			</div>
		</div>
		<?php
	}
}
