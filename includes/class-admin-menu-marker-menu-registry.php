<?php
/**
 * Reads currently registered admin menu items.
 *
 * @package AdminMenuMarker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Admin_Menu_Marker_Menu_Registry {

	/**
	 * Return visible main menu items.
	 *
	 * WordPress stores the rendered menu element ID at index 5 of each
	 * top-level $menu entry. Version 1.3.0 incorrectly tried to read this ID
	 * from the CSS class field at index 4.
	 *
	 * @return array
	 */
	public static function get_items(): array {
		global $menu;

		if ( ! is_array( $menu ) ) {
			return array();
		}

		$items = array();

		foreach ( $menu as $entry ) {
			if ( ! is_array( $entry ) || empty( $entry[2] ) ) {
				continue;
			}

			$classes = isset( $entry[4] ) ? (string) $entry[4] : '';

			if ( false !== strpos( $classes, 'wp-menu-separator' ) ) {
				continue;
			}

			$id = isset( $entry[5] ) ? sanitize_html_class( (string) $entry[5] ) : '';

			/*
			 * Some unusual custom menu implementations may not provide index 5.
			 * Build the same kind of stable ID WordPress uses for menu hooks.
			 */
			if ( '' === $id ) {
				$id = 'toplevel_page_' . sanitize_html_class(
					str_replace(
						array( '.php', '?' ),
						array( '', '_' ),
						(string) $entry[2]
					)
				);
			}

			if ( '' === $id || 0 === strpos( $id, 'separator' ) ) {
				continue;
			}

			$label = isset( $entry[0] ) ? wp_strip_all_tags( (string) $entry[0] ) : '';
			$label = trim( preg_replace( '/\s+\d+$/', '', $label ) ?? $label );

			if ( '' === $label ) {
				$label = (string) $entry[2];
			}

			$items[ $id ] = array(
				'id'    => $id,
				'label' => $label,
				'slug'  => sanitize_text_field( (string) $entry[2] ),
			);
		}

		uasort(
			$items,
			static function ( array $first, array $second ): int {
				return strnatcasecmp( $first['label'], $second['label'] );
			}
		);

		return $items;
	}
}
