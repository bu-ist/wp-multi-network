<?php
/**
 * Custom test case base class for PHPUnit.
 */

class WPMN_UnitTestCase extends WP_UnitTestCase {

	/**
	 * Files, links and folders made by create_must_use_copy().
	 *
	 * @var string[]
	 */
	private $must_use_paths = array();

	public function tear_down() {
		foreach ( array_reverse( $this->must_use_paths ) as $path ) {
			if ( is_link( $path ) || is_file( $path ) ) {
				unlink( $path );
			} elseif ( is_dir( $path ) ) {
				rmdir( $path );
			}
		}

		$this->must_use_paths = array();

		parent::tear_down();
	}

	/**
	 * Puts a copy of the loader in the must-use plugins directory.
	 *
	 * @since 3.2.2
	 *
	 * @param bool $linked Whether the copy's folder in mu-plugins is a symlink to a folder elsewhere.
	 * @return string The copy's path as __FILE__ would report it, with symlinks resolved.
	 */
	protected function create_must_use_copy( $linked = false ) {
		$folder = WPMU_PLUGIN_DIR . '/wp-multi-network';

		if ( file_exists( $folder ) ) {
			$this->markTestSkipped( 'The must-use plugins directory already has a wp-multi-network folder.' );
		}

		if ( ! is_dir( WPMU_PLUGIN_DIR ) ) {
			mkdir( WPMU_PLUGIN_DIR, 0777, true );
			$this->must_use_paths[] = WPMU_PLUGIN_DIR;
		}

		$target = $folder;

		if ( $linked ) {
			$target = get_temp_dir() . 'wpmn-linked-' . uniqid();
			mkdir( $target );
			$this->must_use_paths[] = $target;

			if ( ! symlink( $target, $folder ) ) {
				$this->markTestSkipped( 'Symbolic links are not available.' );
			}
		} else {
			mkdir( $folder );
		}

		$this->must_use_paths[] = $folder;

		$file = $target . '/wpmn-loader.php';
		file_put_contents( $file, "<?php\n" );
		$this->must_use_paths[] = $file;

		return (string) realpath( $file );
	}

	/**
	 * Runs a callback as if the plugin had been loaded from another file.
	 *
	 * @since 3.2.2
	 *
	 * @param string   $file     Loader path.
	 * @param callable $callback Code to run.
	 * @return mixed What the callback returns.
	 */
	protected function as_loaded_from( $file, $callback ) {
		$loaded_file = wpmn()->file;
		wpmn()->file = $file;

		try {
			return $callback();
		} finally {
			wpmn()->file = $loaded_file;
		}
	}
}
