<?php
/**
 * Esporta e importa le impostazioni in un file JSON.
 * L'importazione controlla i dati e chiede conferma prima di scrivere.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ad_addons_import_key() {
	return 'ad_addons_import_' . get_current_user_id();
}

function ad_addons_check_admin( $action ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Non hai i permessi per questa operazione.', 'ad-bricks-addons' ), 403 );
	}
	check_admin_referer( $action );
}

/** Impostazioni esportabili: solo chiavi note, senza i campi segreti. */
function ad_addons_export_data() {
	$opts  = (array) get_option( 'ad_addons_options', array() );
	$known = array();
	foreach ( ad_addons_modules() as $module ) {
		$known[ $module . '_enabled' ] = true;
	}
	foreach ( ad_addons_fields( true ) as $field ) {
		if ( 'secret' !== $field['type'] ) {
			$known[ $field['key'] ] = true;
		}
	}
	return array(
		'plugin'  => 'ad-bricks-addons',
		'version' => AD_ADDONS_VERSION,
		'options' => (object) array_intersect_key( $opts, $known ),
	);
}

/** Tiene solo i valori validi del file. Restituisce WP_Error se il file non va bene. */
function ad_addons_parse_import( $json ) {
	$data = json_decode( $json, true );
	if ( ! is_array( $data ) || 'ad-bricks-addons' !== ( $data['plugin'] ?? '' ) || ! is_array( $data['options'] ?? null ) ) {
		return new WP_Error( 'ad_import', __( 'Il file non è un\'esportazione di SupermegaYeah toolkit.', 'ad-bricks-addons' ) );
	}
	$clean = array();
	foreach ( ad_addons_modules() as $module ) {
		$key = $module . '_enabled';
		if ( isset( $data['options'][ $key ] ) ) {
			$clean[ $key ] = empty( $data['options'][ $key ] ) ? 0 : 1;
		}
	}
	foreach ( ad_addons_fields( true ) as $field ) {
		if ( 'secret' !== $field['type'] && isset( $data['options'][ $field['key'] ] ) ) {
			$clean[ $field['key'] ] = ad_addons_sanitize_field( $field, $data['options'][ $field['key'] ] );
		}
	}
	if ( ! $clean ) {
		return new WP_Error( 'ad_import', __( 'Il file non contiene impostazioni riconosciute.', 'ad-bricks-addons' ) );
	}
	return $clean;
}

add_action(
	'admin_post_ad_addons_export',
	function () {
		ad_addons_check_admin( 'ad_addons_export' );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="ad-addons-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( ad_addons_export_data(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		exit;
	}
);

add_action(
	'admin_post_ad_addons_import',
	function () {
		ad_addons_check_admin( 'ad_addons_import' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$file = isset( $_FILES['ad_file'] ) ? $_FILES['ad_file'] : null;
		if ( ! $file || UPLOAD_ERR_OK !== $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) || $file['size'] > MB_IN_BYTES ) {
			$result = new WP_Error( 'ad_import', __( 'Scegli un file JSON esportato da SupermegaYeah toolkit (massimo 1 MB).', 'ad-bricks-addons' ) );
		} else {
			$result = ad_addons_parse_import( file_get_contents( $file['tmp_name'] ) );
		}
		set_transient( ad_addons_import_key(), is_wp_error( $result ) ? array( 'error' => $result->get_error_message() ) : array( 'options' => $result ), 15 * MINUTE_IN_SECONDS );
		wp_safe_redirect( ad_addons_page_url( 'strumenti' ) );
		exit;
	}
);

add_action(
	'admin_post_ad_addons_import_confirm',
	function () {
		ad_addons_check_admin( 'ad_addons_import_confirm' );
		$pending = get_transient( ad_addons_import_key() );
		delete_transient( ad_addons_import_key() );
		$done = 'annullato';
		if ( isset( $_POST['ad_apply'] ) && ! empty( $pending['options'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- verificato sopra.
			update_option( 'ad_addons_options', array_merge( (array) get_option( 'ad_addons_options', array() ), $pending['options'] ) );
			$done = 'fatto';
		} elseif ( isset( $_POST['ad_apply'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- verificato sopra.
			$done = 'scaduto';
		}
		wp_safe_redirect( add_query_arg( 'ad-import', $done, ad_addons_page_url( 'strumenti' ) ) );
		exit;
	}
);

function ad_addons_form_open( $action, $extra = '' ) {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . ( $extra ? ' ' . $extra : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- testo fisso.
	echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
	wp_nonce_field( $action );
}

function ad_addons_render_tools() {
	$pending = get_transient( ad_addons_import_key() );

	$notes = array(
		'fatto'     => array( 'success', __( 'Impostazioni importate.', 'ad-bricks-addons' ) ),
		'annullato' => array( 'info', __( 'Importazione annullata: le impostazioni sono rimaste come prima.', 'ad-bricks-addons' ) ),
		'scaduto'   => array( 'error', __( 'È passato troppo tempo e non è cambiato nulla. Scegli di nuovo il file.', 'ad-bricks-addons' ) ),
	);
	$note  = isset( $_GET['ad-import'] ) ? sanitize_key( $_GET['ad-import'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $notes[ $note ] ) && ! $pending ) {
		echo '<div class="notice notice-' . esc_attr( $notes[ $note ][0] ) . '"><p>' . esc_html( $notes[ $note ][1] ) . '</p></div>';
	}
	if ( ! empty( $pending['error'] ) ) {
		delete_transient( ad_addons_import_key() );
		echo '<div class="notice notice-error"><p>' . esc_html( $pending['error'] ) . '</p></div>';
	}

	if ( ! empty( $pending['options'] ) ) {
		ad_addons_render_import_preview( $pending['options'] );
		return;
	}

	echo '<section class="ad-card"><h2>' . esc_html__( 'Esporta', 'ad-bricks-addons' ) . '</h2><p>' . esc_html__( 'Scarica le impostazioni di questo sito in un file, da importare in un altro. Password e chiavi non vengono incluse.', 'ad-bricks-addons' ) . '</p>';
	ad_addons_form_open( 'ad_addons_export' );
	echo '<button type="submit" class="ad-btn ad-btn-primary">' . esc_html__( 'Scarica il file', 'ad-bricks-addons' ) . '</button></form></section>';

	echo '<section class="ad-card"><h2>' . esc_html__( 'Importa', 'ad-bricks-addons' ) . '</h2><p>' . esc_html__( 'Prima di cambiare qualcosa vedrai l\'elenco delle differenze e potrai annullare.', 'ad-bricks-addons' ) . '</p>';
	ad_addons_form_open( 'ad_addons_import', 'enctype="multipart/form-data"' );
	echo '<p><label for="ad_file" class="screen-reader-text">' . esc_html__( 'File JSON', 'ad-bricks-addons' ) . '</label><input type="file" id="ad_file" name="ad_file" accept=".json,application/json" required></p>';
	echo '<button type="submit" class="ad-btn">' . esc_html__( 'Controlla il file', 'ad-bricks-addons' ) . '</button></form></section>';
}

/** Nelle altre schede ricorda che c'è un file controllato ma non applicato. */
function ad_addons_render_import_pending() {
	$pending = get_transient( ad_addons_import_key() );
	if ( ! empty( $pending['options'] ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Hai controllato un file di impostazioni ma non l\'hai ancora applicato: qui vedi i valori di prima.', 'ad-bricks-addons' ) . ' <a href="' . esc_url( ad_addons_page_url( 'strumenti' ) ) . '">' . esc_html__( 'Applica o annulla', 'ad-bricks-addons' ) . '</a></p></div>';
	}
}

function ad_addons_render_import_preview( $options ) {
	$labels = array();
	foreach ( ad_addons_module_info() as $module => $info ) {
		$labels[ $module . '_enabled' ] = $info['label'];
	}
	$defaults = array();
	$fields   = array();
	foreach ( ad_addons_fields( true ) as $field ) {
		$labels[ $field['key'] ]   = $field['label'];
		$defaults[ $field['key'] ] = $field['default'];
		$fields[ $field['key'] ]   = $field;
	}
	$current = (array) get_option( 'ad_addons_options', array() ) + $defaults;
	$show    = function ( $key, $value ) use ( $fields ) {
		if ( '_enabled' === substr( $key, -8 ) ) {
			return $value ? __( 'Acceso', 'ad-bricks-addons' ) : __( 'Spento', 'ad-bricks-addons' );
		}
		if ( 'checkbox' === ( $fields[ $key ]['type'] ?? '' ) ) {
			return $value ? __( 'Sì', 'ad-bricks-addons' ) : __( 'No', 'ad-bricks-addons' );
		}
		$value = $fields[ $key ]['options'][ $value ] ?? $value;
		return '' === (string) $value ? '–' : (string) $value;
	};

	echo '<section class="ad-card"><h2>' . esc_html__( 'Controlla le modifiche', 'ad-bricks-addons' ) . '</h2>';
	$rows = '';
	foreach ( $options as $key => $value ) {
		$old = $current[ $key ] ?? 0;
		if ( (string) $old !== (string) $value ) {
			$rows .= '<tr><td>' . esc_html( $labels[ $key ] ?? $key ) . '</td><td>' . esc_html( $show( $key, $old ) ) . '</td><td>' . esc_html( $show( $key, $value ) ) . '</td></tr>';
		}
	}
	if ( $rows ) {
		echo '<p><strong>' . esc_html__( 'Non è ancora cambiato nulla.', 'ad-bricks-addons' ) . '</strong> ' . esc_html__( 'Per usare i valori della colonna "Dopo" premi "Applica le modifiche".', 'ad-bricks-addons' ) . '</p>';
		echo '<div class="ad-table-wrap"><table class="ad-table"><thead><tr><th>' . esc_html__( 'Impostazione', 'ad-bricks-addons' ) . '</th><th>' . esc_html__( 'Adesso', 'ad-bricks-addons' ) . '</th><th>' . esc_html__( 'Dopo', 'ad-bricks-addons' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- pulito sopra.
	} else {
		echo '<p>' . esc_html__( 'Il file è identico alle impostazioni attuali.', 'ad-bricks-addons' ) . '</p>';
	}
	ad_addons_form_open( 'ad_addons_import_confirm' );
	if ( $rows ) {
		echo '<button type="submit" name="ad_apply" value="1" class="ad-btn ad-btn-primary">' . esc_html__( 'Applica le modifiche', 'ad-bricks-addons' ) . '</button> ';
	}
	echo '<button type="submit" class="ad-btn">' . ( $rows ? esc_html__( 'Annulla', 'ad-bricks-addons' ) : esc_html__( 'Chiudi', 'ad-bricks-addons' ) ) . '</button></form></section>';
}
