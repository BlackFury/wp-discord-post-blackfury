<?php
$cases = array( '', 'literal', 'encoded-image', 'limits', 'minimum', 'flood', 'concurrent-flood' );
$failures = 0;
foreach ( $cases as $case ) {
    $command = escapeshellarg( PHP_BINARY ) . ' -c ' . escapeshellarg( php_ini_loaded_file() ?: '' ) . ' ' . escapeshellarg( __DIR__ . '/phpbb-integration.php' ) . ( $case ? ' ' . escapeshellarg( $case ) : '' );
    $lines = array(); exec( $command . ' 2>&1', $lines, $status ); $output = trim( implode( "\n", $lines ) ); echo $output . "\n";
    if ( 0 !== $status || 1 !== count( $lines ) || 0 !== strpos( $output, 'PASS ' ) ) { ++$failures; }
}
echo count( $cases ) . " phpBB scenarios, $failures failures\n";
exit( $failures ? 1 : 0 );
