<?php
/**
 * Tests that cloned content defaults reach the new network's root site.
 *
 * @since 3.2.2
 */

class WPMN_Tests_CloneNetworkContent extends WPMN_UnitTestCase {

	/**
	 * Creates a network that clones the given options from the current network.
	 *
	 * @param string   $domain           Domain for the new network.
	 * @param string[] $options_to_clone Network options to clone.
	 * @return int New network ID.
	 */
	private function clone_current_network( $domain, array $options_to_clone ) {
		$user_id = $this->factory->user->create( array( 'role' => 'administrator' ) );
		grant_super_admin( $user_id );

		$network_id = add_network(
			array(
				'domain'           => $domain,
				'path'             => '/',
				'site_name'        => 'Clone Content',
				'network_name'     => 'Clone Content',
				'user_id'          => $user_id,
				'network_admin_id' => $user_id,
				'clone_network'    => get_current_network_id(),
				'options_to_clone' => $options_to_clone,
			)
		);

		$this->assertNotWPError( $network_id );

		return (int) $network_id;
	}

	/**
	 * Returns the content of the root site's posts of one type.
	 *
	 * @param int    $network_id Network ID.
	 * @param string $post_type  Post type.
	 * @return string[] Post contents.
	 */
	private function root_site_contents( $network_id, $post_type ) {
		switch_to_blog( get_main_site_id( $network_id ) );

		try {
			$posts = get_posts(
				array(
					'post_type'   => $post_type,
					'post_status' => 'any',
					'numberposts' => -1,
				)
			);

			return wp_list_pluck( $posts, 'post_content' );
		} finally {
			restore_current_blog();
		}
	}

	/**
	 * The root site's first post uses the cloned first_post text.
	 *
	 * @since 3.2.2
	 */
	public function test_root_site_first_post_uses_cloned_text() {
		update_network_option( get_current_network_id(), 'first_post', 'Cloned first post for SITE_URL.' );

		$network_id = $this->clone_current_network( 'clone-post.example.com', array( 'first_post' ) );

		$contents = implode( "\n", $this->root_site_contents( $network_id, 'post' ) );
		$this->assertStringContainsString( 'Cloned first post for', $contents );
	}

	/**
	 * The root site's sample page uses the cloned first_page text.
	 *
	 * @since 3.2.2
	 */
	public function test_root_site_first_page_uses_cloned_text() {
		update_network_option( get_current_network_id(), 'first_page', 'Cloned sample page.' );

		$network_id = $this->clone_current_network( 'clone-page.example.com', array( 'first_page' ) );

		$contents = implode( "\n", $this->root_site_contents( $network_id, 'page' ) );
		$this->assertStringContainsString( 'Cloned sample page.', $contents );
	}

	/**
	 * Options that were not chosen are not copied before the root site exists.
	 *
	 * @since 3.2.2
	 */
	public function test_unselected_content_option_is_not_cloned() {
		update_network_option( get_current_network_id(), 'first_page', 'Should not be cloned.' );

		$network_id = $this->clone_current_network( 'clone-none.example.com', array( 'first_post' ) );

		$this->assertFalse( get_network_option( $network_id, 'first_page', false ) );

		$contents = implode( "\n", $this->root_site_contents( $network_id, 'page' ) );
		$this->assertStringNotContainsString( 'Should not be cloned.', $contents );
	}
}
