<?php
/**
 * Run with the WordPress PHPUnit test suite and Snitch loaded before plugins_loaded.
 *
 * @package Snitch
 */

class Snitch_URL_Rules_Test extends WP_UnitTestCase {
	public function set_up() {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create() )->add_cap( 'edit_snitchs' );
		update_site_option(
			'snitch',
			array(
				'hosts' => array( 'blocked.example' ),
				'files' => array( 'existing.php' ),
			)
		);
		add_filter( 'wp_redirect', array( $this, 'capture_redirect' ) );
		add_filter( 'pre_http_request', array( $this, 'stop_transport' ), 99 );
	}

	public function capture_redirect( $location ) {
		// Stop the handler before exit so the test can inspect the result.
		throw new RuntimeException( $location );
	}

	public function stop_transport( $pre ) {
		return false === $pre ? new WP_Error( 'allowed' ) : $pre;
	}

	private function submit_rule( $field, $value, $status ) {
		$_POST    = array(
			'_wpnonce' => wp_create_nonce( 'snitch_url_rule' ),
			$field     => wp_slash( $value ),
		);
		$_REQUEST = $_POST;
		try {
			Snitch_CPT::handle_url_rule();
		} catch ( RuntimeException $redirect ) {
			$this->assertSame( admin_url( 'edit.php?post_type=snitch&snitch_url_status=' . $status ), $redirect->getMessage() );
			return;
		}
		$this->fail( 'Expected a redirect to Snitch.' );
	}

	public function test_exact_url_lifecycle() {
		$url = 'https://example.org:8443/api/report?a=1&b=2';
		$this->assertSame( array(), Snitch::get_options( 'urls' ) );
		$this->submit_rule( 'snitch_url', $url, 'blocked' );
		$this->submit_rule( 'snitch_url', $url, 'blocked' );
		$this->assertSame( array( $url ), Snitch::get_options( 'urls' ) );
		$this->assertSame( array( 'existing.php' ), Snitch::get_options( 'files' ) );

		$id = wp_remote_get( $url );
		$this->assertTrue( is_int( $id ) );
		$this->assertSame( $url, get_post_meta( $id, '_snitch_url', true ) );
		$this->assertSame( SNITCH_BLOCKED, (int) get_post_meta( $id, '_snitch_state', true ) );
		$this->assertTrue( is_int( wp_remote_get( 'https://blocked.example/path' ) ) );
		foreach ( array( 'https' => 'http', ':8443' => '', 'report' => 'status', 'b=2' => 'b=3' ) as $from => $to ) {
			$response = wp_remote_get( str_replace( $from, $to, $url ) );
			$this->assertSame( 'allowed', $response->get_error_code() );
		}

		Snitch_CPT::delete_items();
		$this->assertSame( array( $url ), Snitch::get_options( 'urls' ) );
		$this->submit_rule( 'snitch_remove_url', $url, 'removed' );
		$this->assertSame( 'allowed', wp_remote_get( $url )->get_error_code() );
	}

	public function test_missing_capability_or_invalid_nonce_prevents_changes() {
		$before = get_site_option( 'snitch' );
		foreach ( array( 'nonce', 'capability' ) as $failure ) {
			if ( 'capability' === $failure ) {
				wp_set_current_user( 0 );
			}
			$_POST    = array(
				'snitch_url' => 'https://example.org/report',
				'_wpnonce'   => 'nonce' === $failure ? 'invalid' : wp_create_nonce( 'snitch_url_rule' ),
			);
			$_REQUEST = $_POST;
			try {
				Snitch_CPT::handle_url_rule();
				$this->fail( 'Expected WordPress to reject the request.' );
			} catch ( WPDieException $exception ) {
				$this->assertSame( $before, get_site_option( 'snitch' ) );
			}
		}
	}

	public function test_invalid_rules_leave_options_unchanged() {
		$before = get_site_option( 'snitch' );
		foreach ( array( '', '/relative', 'example.org', 'https://bad host/', 'ftp://example.org', array( 'https://example.org' ) ) as $value ) {
			$this->submit_rule( 'snitch_url', $value, 'invalid' );
			$this->assertSame( $before, get_site_option( 'snitch' ) );
		}
	}
}
