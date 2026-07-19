<?php
/**
 * Main plugin bootstrap.
 *
 * @package AdminMenuMarker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Admin_Menu_Marker_Plugin {

	public const OPTION_NAME = 'admin_menu_marker_settings';
	public const GENERAL_OPTION_NAME = 'admin_menu_marker_general_settings';
	private const RECENT_META = 'admin_menu_marker_recent';
	private const USAGE_META = 'admin_menu_marker_usage';

	public static function init(): void {
		add_action( 'plugins_loaded', array( __CLASS__, 'load_textdomain' ) );
		add_action( 'admin_menu', array( 'Admin_Menu_Marker_Settings', 'register_page' ), 999 );
		add_action( 'admin_init', array( 'Admin_Menu_Marker_Settings', 'register_setting' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( AMM_FILE ), array( __CLASS__, 'add_settings_link' ) );
		add_action( 'wp_ajax_admin_menu_marker_track_activity', array( __CLASS__, 'track_activity' ) );
		add_action( 'admin_post_admin_menu_marker_reset_activity', array( __CLASS__, 'reset_activity_data' ) );
	}

	public static function load_textdomain(): void {
		load_plugin_textdomain( 'admin-menu-marker', false, dirname( plugin_basename( AMM_FILE ) ) . '/languages' );
	}

	public static function add_settings_link( array $links ): array {
		$url = admin_url( 'options-general.php?page=admin-menu-marker' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'admin-menu-marker' ) . '</a>' );
		return $links;
	}

	public static function enqueue_assets( string $hook_suffix ): void {
		$settings = get_option( self::OPTION_NAME, array() );
		$settings = is_array( $settings ) ? $settings : array();
		$general  = get_option( self::GENERAL_OPTION_NAME, array() );
		$general  = is_array( $general ) ? $general : array();

		wp_register_style( 'admin-menu-marker-runtime', false, array(), AMM_VERSION );
		wp_enqueue_style( 'admin-menu-marker-runtime' );

		$css = self::build_runtime_css( $settings );
		if ( '' !== $css ) {
			wp_add_inline_style( 'admin-menu-marker-runtime', $css );
		}

		$icon_overrides = array();
		foreach ( $settings as $menu_id => $config ) {
			$icon = isset( $config['icon'] ) ? sanitize_key( (string) $config['icon'] ) : '';
			if ( '' !== $icon && 0 === strpos( $icon, 'dashicons-' ) ) {
				$icon_overrides[ sanitize_html_class( (string) $menu_id ) ] = $icon;
			}
		}

		if ( ! empty( $icon_overrides ) ) {
			wp_enqueue_script( 'admin-menu-marker-icons', AMM_URL . 'admin/js/icon-overrides.js', array(), AMM_VERSION, true );
			wp_localize_script( 'admin-menu-marker-icons', 'AdminMenuMarkerIcons', array( 'items' => $icon_overrides ) );
		}

		$pinned_ids = array();
		foreach ( $settings as $menu_id => $config ) {
			if ( ! empty( $config['pinned'] ) ) {
				$pinned_ids[] = sanitize_html_class( (string) $menu_id );
			}
		}

		if ( ! empty( $general['menu_search'] ) ) {
			wp_enqueue_script( 'admin-menu-marker-search', AMM_URL . 'admin/js/menu-search.js', array(), AMM_VERSION, true );
			wp_localize_script( 'admin-menu-marker-search', 'AdminMenuMarkerSearch', array(
				'placeholder' => __( 'Search menu…', 'admin-menu-marker' ),
				'clear'       => __( 'Clear menu search', 'admin-menu-marker' ),
			) );
			wp_add_inline_style( 'admin-menu-marker-runtime', self::get_menu_search_css() );
		}

		if ( ! empty( $general['command_palette'] ) ) {
			wp_enqueue_script( 'admin-menu-marker-command-palette', AMM_URL . 'admin/js/command-palette.js', array(), AMM_VERSION, true );
			wp_localize_script( 'admin-menu-marker-command-palette', 'AdminMenuMarkerCommandPalette', array(
				'title'       => __( 'Quick navigation', 'admin-menu-marker' ),
				'placeholder' => __( 'Search admin menu…', 'admin-menu-marker' ),
				'empty'       => __( 'No matching menu item found.', 'admin-menu-marker' ),
				'hint'        => __( 'Enter to open · Arrow keys to select · Esc to close', 'admin-menu-marker' ),
			) );
			wp_add_inline_style( 'admin-menu-marker-runtime', self::get_command_palette_css() );
		}

		if ( ! empty( $pinned_ids ) ) {
			wp_enqueue_script( 'admin-menu-marker-favorites', AMM_URL . 'admin/js/favorites.js', array(), AMM_VERSION, true );
			wp_localize_script( 'admin-menu-marker-favorites', 'AdminMenuMarkerFavorites', array(
				'ids'   => array_values( array_unique( $pinned_ids ) ),
				'title' => __( 'Pinned', 'admin-menu-marker' ),
			) );
			wp_add_inline_style( 'admin-menu-marker-runtime', self::get_favorites_css() );
		}

		$recent_enabled   = ! empty( $general['enable_recent'] );
		$frequent_enabled = ! empty( $general['enable_frequent'] );

		if ( $recent_enabled || $frequent_enabled ) {
			wp_enqueue_script( 'admin-menu-marker-activity', AMM_URL . 'admin/js/activity.js', array(), AMM_VERSION, true );
			wp_localize_script( 'admin-menu-marker-activity', 'AdminMenuMarkerActivity', array(
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'nonce'         => wp_create_nonce( 'admin_menu_marker_activity' ),
				'recentTitle'   => __( 'Recently used', 'admin-menu-marker' ),
				'frequentTitle' => __( 'Frequently used', 'admin-menu-marker' ),
				'recentItems'   => $recent_enabled ? self::get_recent_items() : array(),
				'frequentItems' => $frequent_enabled ? self::get_frequent_items() : array(),
			) );
			wp_add_inline_style( 'admin-menu-marker-runtime', self::get_activity_css() );
		}

		if ( 'settings_page_admin-menu-marker' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'admin-menu-marker-settings', AMM_URL . 'admin/css/settings.css', array(), AMM_VERSION );
		wp_enqueue_script( 'admin-menu-marker-settings', AMM_URL . 'admin/js/settings.js', array(), AMM_VERSION, true );
	}


	/**
	 * Reset activity data for the current user.
	 */
	public static function reset_activity_data(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'admin-menu-marker' ) );
		}

		check_admin_referer( 'admin_menu_marker_reset_activity' );

		$scope   = isset( $_POST['scope'] ) ? sanitize_key( wp_unslash( $_POST['scope'] ) ) : '';
		$user_id = get_current_user_id();
		$reset   = '';

		if ( 'recent' === $scope ) {
			delete_user_meta( $user_id, self::RECENT_META );
			$reset = 'recent';
		} elseif ( 'frequent' === $scope ) {
			delete_user_meta( $user_id, self::USAGE_META );
			$reset = 'frequent';
		} elseif ( 'all' === $scope ) {
			delete_user_meta( $user_id, self::RECENT_META );
			delete_user_meta( $user_id, self::USAGE_META );
			$reset = 'all';
		} else {
			wp_die( esc_html__( 'Invalid reset request.', 'admin-menu-marker' ) );
		}

		$redirect = add_query_arg(
			array(
				'page'      => 'admin-menu-marker',
				'amm_reset' => $reset,
			),
			admin_url( 'options-general.php' )
		);

		wp_safe_redirect( $redirect );
		exit;
	}

	public static function track_activity(): void {
		if ( ! current_user_can( 'read' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'admin-menu-marker' ) ), 403 );
		}
		check_ajax_referer( 'admin_menu_marker_activity', 'nonce' );

		$menu_id = isset( $_POST['menu_id'] ) ? sanitize_html_class( wp_unslash( $_POST['menu_id'] ) ) : '';
		$label   = isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : '';
		$url     = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';

		if ( '' === $menu_id || '' === $label || ! self::is_valid_admin_url( $url ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid menu item.', 'admin-menu-marker' ) ), 400 );
		}

		$user_id = get_current_user_id();
		$recent  = get_user_meta( $user_id, self::RECENT_META, true );
		$recent  = is_array( $recent ) ? $recent : array();
		$recent  = array_values( array_filter( $recent, static function ( $item ) use ( $menu_id ) {
			return ! is_array( $item ) || empty( $item['menu_id'] ) || $menu_id !== $item['menu_id'];
		} ) );
		array_unshift( $recent, array( 'menu_id' => $menu_id, 'label' => $label, 'url' => $url, 'timestamp' => time() ) );
		update_user_meta( $user_id, self::RECENT_META, array_slice( $recent, 0, 8 ) );

		$usage = get_user_meta( $user_id, self::USAGE_META, true );
		$usage = is_array( $usage ) ? $usage : array();
		$count = isset( $usage[ $menu_id ]['count'] ) ? absint( $usage[ $menu_id ]['count'] ) : 0;
		$usage[ $menu_id ] = array(
			'menu_id'   => $menu_id,
			'label'     => $label,
			'url'       => $url,
			'count'     => min( $count + 1, 1000000 ),
			'timestamp' => time(),
		);
		update_user_meta( $user_id, self::USAGE_META, $usage );
		wp_send_json_success();
	}

	private static function get_recent_items(): array {
		$recent = get_user_meta( get_current_user_id(), self::RECENT_META, true );
		if ( ! is_array( $recent ) ) {
			return array();
		}

		$allowed_ids = array_keys( Admin_Menu_Marker_Menu_Registry::get_items() );
		$items       = array();

		foreach ( $recent as $item ) {
			$clean = self::sanitize_activity_item( $item );
			if ( $clean && in_array( $clean['menu_id'], $allowed_ids, true ) ) {
				$items[] = $clean;
			}

			if ( 5 === count( $items ) ) {
				break;
			}
		}

		return $items;
	}

	private static function get_frequent_items(): array {
		$usage = get_user_meta( get_current_user_id(), self::USAGE_META, true );
		if ( ! is_array( $usage ) ) {
			return array();
		}

		$allowed_ids = array_keys( Admin_Menu_Marker_Menu_Registry::get_items() );
		$items       = array();

		foreach ( $usage as $item ) {
			$clean = self::sanitize_activity_item( $item );
			if ( $clean && in_array( $clean['menu_id'], $allowed_ids, true ) ) {
				$clean['count'] = isset( $item['count'] ) ? absint( $item['count'] ) : 0;
				$items[]        = $clean;
			}
		}

		usort(
			$items,
			static function ( array $first, array $second ): int {
				if ( $first['count'] === $second['count'] ) {
					return strnatcasecmp( $first['label'], $second['label'] );
				}

				return $second['count'] <=> $first['count'];
			}
		);

		return array_slice( $items, 0, 5 );
	}

	private static function sanitize_activity_item( $item ): array {
		if ( ! is_array( $item ) ) {
			return array();
		}

		$menu_id = isset( $item['menu_id'] ) ? sanitize_html_class( (string) $item['menu_id'] ) : '';
		$label   = isset( $item['label'] ) ? sanitize_text_field( (string) $item['label'] ) : '';
		$url     = isset( $item['url'] ) ? esc_url_raw( (string) $item['url'] ) : '';

		if ( '' === $menu_id || '' === $label || ! self::is_valid_admin_url( $url ) ) {
			return array();
		}

		return array(
			'menu_id' => $menu_id,
			'label'   => $label,
			'url'     => $url,
		);
	}


	/**
	 * Confirm that a stored URL points to this site's WordPress admin area.
	 *
	 * @param string $url URL to validate.
	 * @return bool
	 */
	private static function is_valid_admin_url( string $url ): bool {
		if ( '' === $url || '' === wp_validate_redirect( $url, '' ) ) {
			return false;
		}

		$admin_parts = wp_parse_url( admin_url() );
		$url_parts   = wp_parse_url( $url );

		if ( ! is_array( $admin_parts ) || ! is_array( $url_parts ) ) {
			return false;
		}

		foreach ( array( 'scheme', 'host', 'port' ) as $part ) {
			$admin_value = isset( $admin_parts[ $part ] ) ? (string) $admin_parts[ $part ] : '';
			$url_value   = isset( $url_parts[ $part ] ) ? (string) $url_parts[ $part ] : '';

			if ( $admin_value !== $url_value ) {
				return false;
			}
		}

		$admin_path = isset( $admin_parts['path'] ) ? trailingslashit( (string) $admin_parts['path'] ) : '/wp-admin/';
		$url_path   = isset( $url_parts['path'] ) ? (string) $url_parts['path'] : '';

		return 0 === strpos( trailingslashit( $url_path ), $admin_path );
	}

	private static function get_menu_search_css(): string {
		return '#adminmenu #amm-menu-search{margin:0;padding:8px 8px 6px;background:#1d2327;box-sizing:border-box}#adminmenu #amm-menu-search .amm-menu-search-wrap{position:relative}#adminmenu #amm-menu-search input{width:100%;min-height:32px;padding:4px 30px 4px 8px;border:1px solid #50575e;border-radius:4px;background:#2c3338;color:#f0f0f1;box-sizing:border-box}#adminmenu #amm-menu-search input::placeholder{color:#a7aaad}#adminmenu #amm-menu-search button{position:absolute;top:3px;right:3px;width:26px;height:26px;padding:0;border:0;background:transparent;color:#c3c4c7;cursor:pointer}#adminmenu #amm-menu-search button:hover,#adminmenu #amm-menu-search button:focus{color:#72aee6}#adminmenu li.amm-search-hidden{display:none!important}.folded #adminmenu #amm-menu-search{display:none}';
	}

	private static function get_command_palette_css(): string {
		return '#amm-command-palette[hidden]{display:none!important}#amm-command-palette{position:fixed;inset:0;z-index:100100;display:flex;align-items:flex-start;justify-content:center;padding:10vh 20px 20px;background:rgba(0,0,0,.52);box-sizing:border-box}#amm-command-palette .amm-command-dialog{width:min(620px,100%);max-height:72vh;overflow:hidden;background:#fff;border-radius:8px;box-shadow:0 24px 70px rgba(0,0,0,.35)}#amm-command-palette .amm-command-header{padding:16px;border-bottom:1px solid #dcdcde}#amm-command-palette .amm-command-title{display:block;margin-bottom:8px;font-size:13px;font-weight:600;color:#50575e}#amm-command-palette .amm-command-input{width:100%;min-height:44px;padding:8px 12px;font-size:17px;box-sizing:border-box}#amm-command-palette .amm-command-results{max-height:48vh;overflow-y:auto;margin:0;padding:6px}#amm-command-palette .amm-command-result{margin:0}#amm-command-palette .amm-command-link{display:flex;align-items:center;gap:10px;min-height:42px;padding:7px 10px;border-radius:5px;color:#1d2327;text-decoration:none;box-sizing:border-box}#amm-command-palette .amm-command-link:hover,#amm-command-palette .amm-command-result.is-active .amm-command-link{background:#2271b1;color:#fff}#amm-command-palette .amm-command-icon{width:22px;text-align:center}#amm-command-palette .amm-command-icon::before{font:normal 20px/1 dashicons}#amm-command-palette .amm-command-empty{padding:24px 16px;color:#646970;text-align:center}#amm-command-palette .amm-command-footer{padding:10px 16px;border-top:1px solid #dcdcde;background:#f6f7f7;color:#646970;font-size:12px}@media screen and (max-width:600px){#amm-command-palette{padding-top:30px}#amm-command-palette .amm-command-dialog{max-height:calc(100vh - 60px)}}';
	}

	private static function get_favorites_css(): string {
		return '#adminmenu #amm-favorites-panel{margin:0 0 6px;padding:0;background:#101517;border-bottom:1px solid rgba(255,255,255,.08)}#adminmenu #amm-favorites-panel .amm-favorites-title{padding:10px 12px 6px;color:#a7aaad;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase}#adminmenu #amm-favorites-panel .amm-favorites-list{margin:0;padding:0 0 6px}#adminmenu #amm-favorites-panel .amm-favorite-link{display:flex;align-items:center;min-height:34px;padding:0 12px;color:#f0f0f1;text-decoration:none;box-sizing:border-box}#adminmenu #amm-favorites-panel .amm-favorite-link:hover,#adminmenu #amm-favorites-panel .amm-favorite-link:focus{background:#2c3338;color:#72aee6}#adminmenu #amm-favorites-panel .amm-favorite-icon{width:24px;margin-right:8px;text-align:center}#adminmenu #amm-favorites-panel .amm-favorite-icon::before{font:normal 18px/1 dashicons}#adminmenu #amm-favorites-panel .amm-favorite-label{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.folded #adminmenu #amm-favorites-panel .amm-favorites-title,.folded #adminmenu #amm-favorites-panel .amm-favorite-label{display:none}.folded #adminmenu #amm-favorites-panel .amm-favorite-link{justify-content:center;padding:0}.folded #adminmenu #amm-favorites-panel .amm-favorite-icon{width:36px;margin:0}';
	}

	private static function get_activity_css(): string {
		return '#adminmenu .amm-activity-panel{margin:0 0 6px;padding:0;background:#151b1e;border-bottom:1px solid rgba(255,255,255,.08)}#adminmenu .amm-activity-title{padding:10px 12px 6px;color:#a7aaad;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase}#adminmenu .amm-activity-list{margin:0;padding:0 0 6px}#adminmenu .amm-activity-link{display:flex;align-items:center;min-height:32px;padding:0 12px;color:#f0f0f1;text-decoration:none;box-sizing:border-box}#adminmenu .amm-activity-link:hover,#adminmenu .amm-activity-link:focus{background:#2c3338;color:#72aee6}#adminmenu .amm-activity-icon{width:24px;margin-right:8px;text-align:center}#adminmenu .amm-activity-icon::before{font:normal 17px/1 dashicons}#adminmenu .amm-activity-label{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}#adminmenu .amm-activity-count{margin-left:auto;padding-left:6px;color:#a7aaad;font-size:11px}.folded #adminmenu .amm-activity-title,.folded #adminmenu .amm-activity-label,.folded #adminmenu .amm-activity-count{display:none}.folded #adminmenu .amm-activity-link{justify-content:center;padding:0}.folded #adminmenu .amm-activity-icon{width:36px;margin:0}';
	}

	private static function build_runtime_css( array $settings ): string {
		$css = '';
		foreach ( $settings as $menu_id => $config ) {
			if ( empty( $config['enabled'] ) ) { continue; }
			$color = isset( $config['color'] ) ? sanitize_hex_color( $config['color'] ) : '';
			if ( ! $color ) { continue; }
			$style = isset( $config['style'] ) ? sanitize_key( $config['style'] ) : 'background';
			if ( ! in_array( $style, array( 'background', 'border', 'dot' ), true ) ) { $style = 'background'; }
			$id_selector = '#' . self::escape_css_identifier( (string) $menu_id );
			$text_color = self::get_contrast_color( $color );
			if ( 'background' === $style ) {
				$css .= "#adminmenu li{$id_selector}>a{background-color:{$color}!important;color:{$text_color}!important;font-weight:600!important;border-left:4px solid {$text_color}!important}#adminmenu li{$id_selector}>a:hover,#adminmenu li{$id_selector}.wp-has-current-submenu>a,#adminmenu li{$id_selector}.current>a{background-color:{$color}!important;color:{$text_color}!important;filter:brightness(1.06)}#adminmenu li{$id_selector}>a .wp-menu-image::before{color:{$text_color}!important}";
			} elseif ( 'border' === $style ) {
				$css .= "#adminmenu li{$id_selector}>a{box-shadow:inset 5px 0 0 {$color}!important;font-weight:600!important}#adminmenu li{$id_selector}>a:hover,#adminmenu li{$id_selector}.wp-has-current-submenu>a,#adminmenu li{$id_selector}.current>a{box-shadow:inset 5px 0 0 {$color}!important}";
			} else {
				$css .= "#adminmenu li{$id_selector}>a .wp-menu-name::before{content:'';display:inline-block;width:9px;height:9px;margin:0 7px 1px 0;border-radius:50%;background-color:{$color};box-shadow:0 0 0 2px rgba(255,255,255,.15);vertical-align:middle}";
			}
		}
		return $css;
	}

	private static function get_contrast_color( string $hex ): string {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) { $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2]; }
		$luminance = 0.299 * hexdec( substr( $hex, 0, 2 ) ) + 0.587 * hexdec( substr( $hex, 2, 2 ) ) + 0.114 * hexdec( substr( $hex, 4, 2 ) );
		return $luminance > 160 ? '#1d2327' : '#ffffff';
	}

	private static function escape_css_identifier( string $identifier ): string {
		return preg_replace( '/[^A-Za-z0-9_-]/', '\\\\$0', $identifier ) ?? '';
	}
}
