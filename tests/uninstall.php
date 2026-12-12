<?php
/**
 * Run only on a disposable two-site network with Snitch inactive.
 * SNITCH_TEST_WP_ROOT=/path/to/wordpress php tests/uninstall.php
 */

$root = getenv( 'SNITCH_TEST_WP_ROOT' );
if ( ! $root || PHP_SAPI !== 'cli' ) {
	exit( 1 );
}

define( 'DISABLE_WP_CRON', true );
define( 'WP_HTTP_BLOCK_EXTERNAL', true );
require $root . '/wp-load.php';
require_once dirname( dirname( __FILE__ ) ) . '/snitch.php';

function snitch_check( $condition, $message ) {
	if ( ! $condition ) {
		throw new Exception( $message );
	}
}

snitch_check( is_multisite(), 'Requires multisite' );
$sites = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
snitch_check( 2 === count( $sites ), 'Requires two sites' );
$original = get_current_blog_id();

foreach ( $sites as $site ) {
	switch_to_blog( $site );
	Snitch::activation();
	snitch_check( get_role( 'administrator' )->has_cap( 'edit_snitch' ), 'Missing initial capability' );
	$ids = array();
	$count = $site === $sites[0] ? 205 : 1205;
	for ( $i = 0; $i < $count; ++$i ) {
		$id = wp_insert_post( array( 'post_type' => 'snitch', 'post_title' => 'Snitch test' ) );
		snitch_check( $id && add_post_meta( $id, '_snitch_url', 'example.org' ), 'Insert failed' );
		$ids[] = $id;
	}

	if ( $site === $sites[1] ) {
		$other = wp_insert_post( array( 'post_title' => 'Unrelated' ) );
		add_post_meta( $other, 'url', 'keep' );
		add_post_meta( $other, 'xsnitchyhost', 'keep' );
		$orphan = wp_insert_post( array( 'post_title' => 'Temporary' ) );
		wp_delete_post( $orphan, true );
		add_post_meta( $orphan, '_snitch_host', 'orphan' );
	}

	Snitch_CPT::delete_items( 200 );
	$expected = array_slice( $ids, -200 );
	$posts = $wpdb->get_col( "SELECT ID FROM $wpdb->posts WHERE post_type = 'snitch' ORDER BY ID" );
	$meta = $wpdb->get_col( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = '_snitch_url' ORDER BY post_id" );
	snitch_check( $expected === array_map( 'intval', $posts ), 'Wrong posts retained' );
	snitch_check( $expected === array_map( 'intval', $meta ), 'Wrong metadata retained' );
	if ( $site === $sites[1] ) {
		snitch_check( '1' === $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->postmeta WHERE meta_key = '_snitch_host'" ), 'Missing orphan before uninstall' );
	}
	restore_current_blog();
}

snitch_check( get_site_option( 'snitch' ), 'Missing initial network option' );
Snitch::uninstall();
snitch_check( $original === get_current_blog_id() && ! ms_is_switched(), 'Site context changed' );
snitch_check( false === get_site_option( 'snitch' ), 'Network option remains' );

foreach ( $sites as $site ) {
	switch_to_blog( $site );
	snitch_check( '0' === $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->posts WHERE post_type = 'snitch'" ), 'Posts remain' );
	snitch_check( '0' === $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->postmeta WHERE LEFT(meta_key, 8) = '_snitch_'" ), 'Metadata remains' );
	snitch_check( ! preg_grep( '/_snitchs?$/', array_keys( get_role( 'administrator' )->capabilities ) ), 'Capabilities remain' );
	snitch_check( ! wp_next_scheduled( 'snitch_cleanup' ), 'Scheduled cleanup remains' );
	if ( $site === $sites[1] ) {
		snitch_check( $wpdb->get_var( "SELECT ID FROM $wpdb->posts WHERE ID = $other" ), 'Unrelated post removed' );
		snitch_check( '2' === $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->postmeta WHERE post_id = $other AND meta_value = 'keep'" ), 'Unrelated metadata removed' );
	}
	restore_current_blog();
}
echo "Passed\n";
