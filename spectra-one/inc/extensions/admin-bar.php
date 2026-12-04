<?php
/**
 * Admin bar config
 *
 * @package Spectra One
 * @author Brainstorm Force
 * @since 1.0.0
 */

declare(strict_types=1);

namespace Swt;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

add_filter( 'admin_bar_menu', SWT_NS . 'add_admin_menu', 90, 1 );

/**
 * Add Admin menu item.
 *
 * @param object \WP_Admin_Bar $admin_bar Admin bar.
 * @since 1.0.0
 * @return void
 */
function add_admin_menu( \WP_Admin_Bar $admin_bar ): void {

	if ( is_admin() ) {
		return;
	}

	// Check if current user can have edit access.
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	global $_wp_current_template_content;
	$id                  = '';
	$get_block_templates = get_block_templates();
	$template_path       = get_post_meta( get_the_ID(), '_wp_page_template', true );

	foreach ( $get_block_templates as $single ) {

		if ( $template_path && $single->slug === $template_path ) {
			$id = $single->id;
			break;
		}

		if ( $single->content === $_wp_current_template_content ) {
			$id = $single->id;
			break;
		}
	}

	$title = __( 'Edit template', 'spectra-one' );
	$icon  = get_admin_bar_svg_icon( 'core-admin/pencil' );

	if ( '' === $icon ) {
		// WP < 7.2: no SVG admin bar icons, keep the Dashicon.
		$title = '<span class="ab-icon dashicons-edit" style="top:2px"></span>' . $title;
	}

	$node = array(
		'id'     => 'swt-edit-template',
		'parent' => null,
		'group'  => null,
		'title'  => $title,
		'href'   => esc_url( admin_url( 'site-editor.php?postType=wp_template&postId=' . rawurlencode( $id ) ) ),
		'meta'   => array(
			'title' => __( 'Edit template', 'spectra-one' ), // This title will show on hover.
		),
	);

	if ( '' !== $icon ) {
		// WP 7.2+: same SVG pencil as core's "Edit Post" node.
		$node['icon'] = $icon;
	}

	$admin_bar->add_menu( $node );
}

/**
 * Get an SVG admin bar icon name if the current WordPress supports it.
 *
 * WordPress 7.2 added the `icon` argument to WP_Admin_Bar::add_node() and
 * switched core nodes from Dashicons to registered SVG icons.
 *
 * @param string $icon_name Namespaced icon name, e.g. 'core-admin/pencil'.
 * @since 1.2.7
 * @return string Icon name when supported and registered, empty string otherwise.
 */
function get_admin_bar_svg_icon( string $icon_name ): string {
	if ( ! function_exists( 'wp_is_valid_icon_name' ) || ! class_exists( '\WP_Icons_Registry' ) ) {
		return '';
	}

	/** @psalm-suppress UndefinedClass */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- WP_Icons_Registry exists since WP 7.1; guarded above.
	if ( ! \WP_Icons_Registry::get_instance()->is_registered( $icon_name ) ) {
		return '';
	}

	return $icon_name;
}
