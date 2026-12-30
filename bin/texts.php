<?php
/** Elenca in JSON i testi traducibili dei file PHP del plugin: li usa bin/build-lang.mjs. */
$root = dirname( __DIR__ );
$out  = array();
foreach ( array( 'includes', 'modules' ) as $dir ) {
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$root/$dir", FilesystemIterator::SKIP_DOTS ) ) as $file ) {
		if ( 'php' !== $file->getExtension() ) {
			continue;
		}
		$tokens = array_values( array_filter( token_get_all( file_get_contents( $file ) ), fn( $t ) => ! is_array( $t ) || ! in_array( $t[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) );
		foreach ( $tokens as $i => $token ) {
			if ( ! is_array( $token ) || ! preg_match( '/^(__|_e|_x|_n|esc_(html|attr)(__|_e|_x))$/', $token[1] ) || '(' !== $tokens[ $i + 1 ] ) {
				continue;
			}
			foreach ( '_n' === $token[1] ? array( 2, 4 ) : array( 2 ) as $at ) {
				$text = $tokens[ $i + $at ];
				if ( is_array( $text ) && T_CONSTANT_ENCAPSED_STRING === $text[0] ) {
					// La stringa viene dal nostro sorgente: eval la legge come farebbe PHP.
					$out[ eval( 'return ' . $text[1] . ';' ) ] = 1;
				} else {
					fwrite( STDERR, basename( $file ) . ": testo non fisso alla riga {$token[2]}\n" );
				}
			}
		}
	}
}
echo json_encode( array_map( 'strval', array_keys( $out ) ), JSON_UNESCAPED_UNICODE );
