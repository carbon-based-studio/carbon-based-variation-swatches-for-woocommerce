<?php
/**
 * Compare the main plugin header with readme.txt.
 *
 * The plugin file is the source Licensing reads. The readme header must match.
 *
 * Usage: cbs_check_release_headers( $pluginDir ) from tools/php-lint.php.
 */
declare(strict_types=1);

/**
 * @return int Number of mismatches. Zero when the headers agree.
 */
function cbs_check_release_headers( string $pluginDir ): int {
	$slug      = basename( $pluginDir );
	$phpPath   = $pluginDir . DIRECTORY_SEPARATOR . $slug . '.php';
	$readmePath = $pluginDir . DIRECTORY_SEPARATOR . 'readme.txt';
	$errors    = array();

	if ( ! is_readable( $phpPath ) ) {
		$errors[] = "Main plugin file not found: {$phpPath}";
	}
	if ( ! is_readable( $readmePath ) ) {
		$errors[] = "readme.txt not found: {$readmePath}";
	}
	if ( array() !== $errors ) {
		fwrite( STDERR, implode( PHP_EOL, $errors ) . PHP_EOL );
		return count( $errors );
	}

	$php    = cbs_check_release_headers_map( (string) file_get_contents( $phpPath, false, null, 0, 8192 ) );
	$readme = cbs_check_release_headers_map( (string) file_get_contents( $readmePath, false, null, 0, 8192 ) );

	$pairs = array(
		'Version'             => 'Stable tag',
		'Requires at least'   => 'Requires at least',
		'Tested up to'        => 'Tested up to',
		'Requires PHP'        => 'Requires PHP',
		'Updated'             => 'Updated',
		'WC requires at least' => 'WC requires at least',
		'WC tested up to'     => 'WC tested up to',
	);

	foreach ( $pairs as $phpKey => $readmeKey ) {
		$left     = $php[ $phpKey ] ?? null;
		$right    = $readme[ $readmeKey ] ?? null;
		$optional = str_starts_with( $phpKey, 'WC ' );
		if ( $optional && null === $left && null === $right ) {
			continue;
		}
		// WordPress.org allows "Tested up to" only in readme.txt.
		if ( 'Tested up to' === $phpKey && null === $left && null !== $right ) {
			continue;
		}
		if ( null === $left || null === $right || $left !== $right ) {
			$errors[] = sprintf(
				'%s: plugin file %s, readme %s',
				$phpKey,
				null === $left ? '(missing)' : $left,
				null === $right ? '(missing)' : $right
			);
		}
	}

	if ( array() !== $errors ) {
		fwrite( STDERR, "Release headers do not match:\n" . implode( PHP_EOL, $errors ) . PHP_EOL );
		return count( $errors );
	}

	echo "Release headers match ({$slug}).\n";
	return 0;
}

/**
 * @return array<string, string>
 */
function cbs_check_release_headers_map( string $text ): array {
	$keys = array(
		'Version',
		'Stable tag',
		'Requires at least',
		'Tested up to',
		'Requires PHP',
		'Updated',
		'WC requires at least',
		'WC tested up to',
	);
	$out = array();

	foreach ( $keys as $key ) {
		$pattern = '/^[ \t\/*#@]*' . preg_quote( $key, '/' ) . ':[ \t]*(.*)$/mi';
		if ( ! preg_match( $pattern, $text, $matches ) ) {
			continue;
		}
		$value = trim( (string) $matches[1] );
		$value = preg_replace( '/\s*(?:\*\/|\?>).*/', '', $value );
		$value = trim( (string) $value );
		if ( '' !== $value ) {
			$out[ $key ] = $value;
		}
	}

	return $out;
}
