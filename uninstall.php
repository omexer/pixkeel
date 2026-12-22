<?php
/**
 * Removes PixKeel's options when the plugin is deleted.
 *
 * Order meta `_pixkeel_purchase_tracked` is kept on purpose: it stops a
 * re-installed copy from sending purchases of old orders a second time.
 *
 * @package PixKeel
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Delete the options of the current site.
 */
function pixkeel_uninstall_site() {
	delete_option( 'pixkeel_settings' );
	delete_option( 'pixkeel_version' );
}

if ( is_multisite() ) {
	$pixkeel_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $pixkeel_site_ids as $pixkeel_site_id ) {
		switch_to_blog( (int) $pixkeel_site_id );
		pixkeel_uninstall_site();
		restore_current_blog();
	}
} else {
	pixkeel_uninstall_site();
}
