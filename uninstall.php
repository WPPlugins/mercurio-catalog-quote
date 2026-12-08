<?php
/**
 * Removes the settings and stored quote requests when the plugin is deleted (not on deactivation).
 *
 * @package MercurioCatalogQuote
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'mcquote_settings' );
$mcquote_ids = get_posts(
	array(
		'post_type'      => 'mcquote_quote',
		'post_status'    => 'any',
		'numberposts'    => -1,
		'fields'         => 'ids',
	)
);
foreach ( $mcquote_ids as $mcquote_id ) {
	wp_delete_post( (int) $mcquote_id, true );
}
