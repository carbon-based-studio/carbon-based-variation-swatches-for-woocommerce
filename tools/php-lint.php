<?php
/**
 * Lint every PHP file in the production plugin tree (repo-root CI helper, not shipped).
 *
 * Usage: php tools/php-lint.php
 */
declare(strict_types=1);

$pluginDir = dirname( __DIR__ ) . DIRECTORY_SEPARATOR . 'production' . DIRECTORY_SEPARATOR . 'carbon-based-variation-swatches-for-woocommerce';
if ( ! is_dir( $pluginDir ) ) {
	fwrite( STDERR, "Plugin directory not found: {$pluginDir}\n" );
	exit( 1 );
}

$iterator = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator( $pluginDir, FilesystemIterator::SKIP_DOTS )
);

$failed = 0;
$checked = 0;
foreach ( $iterator as $file ) {
	if ( ! $file->isFile() || strtolower( $file->getExtension() ) !== 'php' ) {
		continue;
	}
	$path = $file->getPathname();
	$output = [];
	$code   = 0;
	exec( 'php -l ' . escapeshellarg( $path ) . ' 2>&1', $output, $code );
	++$checked;
	if ( $code !== 0 ) {
		fwrite( STDERR, implode( PHP_EOL, $output ) . PHP_EOL );
		++$failed;
	}
}

if ( $checked === 0 ) {
	fwrite( STDERR, "No PHP files found under {$pluginDir}\n" );
	exit( 1 );
}

echo "PHP lint passed ({$checked} files).\n";

require __DIR__ . '/check-release-headers.php';
$failed += cbs_check_release_headers( $pluginDir );

exit( $failed > 0 ? 1 : 0 );
