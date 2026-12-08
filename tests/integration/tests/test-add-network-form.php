<?php
/**
 * Tests the Add Network form handler.
 *
 * @since 3.2.2
 */

require_once TESTS_PLUGIN_DIR . '/wp-multi-network/includes/classes/class-wp-ms-networks-admin.php';

class WPMN_Tests_AddNetworkForm extends WPMN_UnitTestCase {

	/**
	 * Creates a network through the Add Network form handler.
	 *
	 * @param array<string, string> $post Extra posted fields.
	 * @return string The URL the handler redirected to.
	 */
	private function submit_add_network_form( array $post ) {
		$user_id = $this->factory->user->create( array( 'role' => 'administrator' ) );
		grant_super_admin( $user_id );
		wp_set_current_user( $user_id );

		$old_get     = $_GET;
		$old_post    = $_POST;
		$old_request = $_REQUEST;
		$_GET        = array();
		$_POST       = array_merge(
			array(
				'action'       => 'create',
				'network_edit' => wp_create_nonce( 'edit_network' ),
			),
			$post
		);
		$_REQUEST    = array_merge( $_GET, $_POST );

		$redirect_to = '';
		$stop        = static function ( $location ) use ( &$redirect_to ) {
			$redirect_to = $location;
			throw new RuntimeException( 'redirect' );
		};
		add_filter( 'wp_redirect', $stop );

		try {
			$admin = new WP_MS_Networks_Admin();
			$admin->route_save_handlers();
		} catch ( RuntimeException $exception ) {
			$this->assertSame( 'redirect', $exception->getMessage() );
		} finally {
			remove_filter( 'wp_redirect', $stop );
			$_GET     = $old_get;
			$_POST    = $old_post;
			$_REQUEST = $old_request;
		}

		return $redirect_to;
	}

	/**
	 * Network-active plugins cloned from the source network stay active.
	 *
	 * @since 3.2.2
	 */
	public function test_form_keeps_cloned_network_plugins() {
		$source_id = get_current_network_id();
		update_network_option(
			$source_id,
			'active_sitewide_plugins',
			array(
				'hello.php'                        => 1,
				'wp-multi-network/wpmn-loader.php' => 1,
			)
		);

		$copy_plugins = static function ( $options ) {
			$options['active_sitewide_plugins'] = 'Active plugins';
			return $options;
		};
		add_filter( 'network_options_to_copy', $copy_plugins );

		try {
			$redirect_to = $this->submit_add_network_form(
				array(
					'title'  => 'Form Plugins',
					'domain' => 'form-plugins.example.com',
					'path'   => '/',
				)
			);
		} finally {
			remove_filter( 'network_options_to_copy', $copy_plugins );
		}

		$this->assertStringContainsString( 'network_created=1', $redirect_to );

		$network = get_network_by_path( 'form-plugins.example.com', '/' );
		$this->assertInstanceOf( 'WP_Network', $network );

		$active = get_network_option( (int) $network->id, 'active_sitewide_plugins', array() );
		$this->assertArrayHasKey( 'hello.php', $active, 'A plugin cloned from the source network should stay listed in active_sitewide_plugins.' );
		$this->assertArrayHasKey( 'wp-multi-network/wpmn-loader.php', $active );
	}

	/**
	 * Without plugin cloning, the form still leaves this plugin active.
	 *
	 * @since 3.2.2
	 */
	public function test_form_self_activates_without_cloned_plugins() {
		$redirect_to = $this->submit_add_network_form(
			array(
				'title'  => 'Form Default',
				'domain' => 'form-default.example.com',
				'path'   => '/',
			)
		);

		$this->assertStringContainsString( 'network_created=1', $redirect_to );

		$network = get_network_by_path( 'form-default.example.com', '/' );
		$this->assertInstanceOf( 'WP_Network', $network );

		$active = get_network_option( (int) $network->id, 'active_sitewide_plugins', array() );
		$this->assertSame( array( 'wp-multi-network/wpmn-loader.php' ), array_keys( $active ) );
	}

	/**
	 * A must-use copy is not added to the new network's plugin list.
	 *
	 * @since 3.2.2
	 */
	public function test_form_does_not_self_activate_as_must_use() {
		$redirect_to = $this->as_loaded_from(
			$this->create_must_use_copy(),
			function () {
				return $this->submit_add_network_form(
					array(
						'title'  => 'Form Must-Use',
						'domain' => 'form-must-use.example.com',
						'path'   => '/',
					)
				);
			}
		);

		$this->assertStringContainsString( 'network_created=1', $redirect_to );

		$network = get_network_by_path( 'form-must-use.example.com', '/' );
		$this->assertInstanceOf( 'WP_Network', $network );

		$active = (array) get_network_option( (int) $network->id, 'active_sitewide_plugins', array() );
		$this->assertArrayNotHasKey( 'wp-multi-network/wpmn-loader.php', $active, 'A must-use copy should not be listed as a network-active plugin' );
	}
}
