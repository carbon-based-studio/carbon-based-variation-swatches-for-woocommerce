<?php
/**
 * Release invariants (version alignment; no WordPress).
 */
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ReleaseInvariantsTest extends TestCase {

	private string $pluginDir;

	protected function setUp(): void {
		$this->pluginDir = dirname( __DIR__ ) . '/production/carbon-based-variation-swatches-for-woocommerce';
	}

	public function test_version_header_matches_readme_stable_tag(): void {
		$main   = file_get_contents( $this->pluginDir . '/carbon-based-variation-swatches-for-woocommerce.php' );
		$readme = file_get_contents( $this->pluginDir . '/readme.txt' );
		$this->assertNotFalse( $main );
		$this->assertNotFalse( $readme );

		$this->assertSame( 1, preg_match( '/^\s*\*\s*Version:\s*(.+)$/m', $main, $header ) );
		$this->assertSame( 1, preg_match( '/^Stable tag:\s*(.+)$/m', $readme, $stable ) );

		$this->assertSame(
			trim( $header[1] ),
			trim( $stable[1] ),
			'Plugin header Version must match readme.txt Stable tag.'
		);
	}

	public function test_hub_register_is_present(): void {
		$main = (string) file_get_contents( $this->pluginDir . '/carbon-based-variation-swatches-for-woocommerce.php' );
		$this->assertStringContainsString( 'cbshub_plugins_hub_register(', $main );
		$this->assertFileExists( $this->pluginDir . '/includes/cbs-plugins-hub/bootstrap.php' );
	}
}
