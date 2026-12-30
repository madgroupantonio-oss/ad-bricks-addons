<?php
/**
 * Campi del modulo "Eventi".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$general  = __( 'Generale', 'ad-bricks-addons' );
$map      = __( 'Mappa', 'ad-bricks-addons' );
$bookings = __( 'Prenotazioni', 'ad-bricks-addons' );
$emails   = __( 'Email', 'ad-bricks-addons' );

return array(
	array(
		'key'     => 'events_slug',
		'label'   => __( 'Prima parte dell\'indirizzo', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => 'eventi',
		'section' => $general,
		'desc'    => __( 'Con "eventi" un evento sta in /eventi/nome-evento/.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'events_auto_page',
		'label'   => __( 'Pagina dell\'evento già pronta', 'ad-bricks-addons' ),
		'type'    => 'checkbox',
		'default' => 1,
		'section' => $general,
		'desc'    => __( 'Aggiunge data, luogo, prenotazione, galleria e mappa sotto il testo. Si ferma da sola se in Bricks c\'è un modello per gli eventi.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'events_lang',
		'label'   => __( 'Lingua delle scritte per i visitatori', 'ad-bricks-addons' ),
		'type'    => 'select',
		'default' => 'auto',
		'options' => array(
			'auto' => __( 'Automatica: segue la lingua di WordPress', 'ad-bricks-addons' ),
			'it'   => __( 'Italiano', 'ad-bricks-addons' ),
			'en'   => __( 'Inglese', 'ad-bricks-addons' ),
			'fr'   => __( 'Francese', 'ad-bricks-addons' ),
		),
		'section' => $general,
		'desc'    => __( 'Vale per etichette, pulsanti, date, modulo di prenotazione ed email. I pannelli seguono la lingua del tuo profilo: italiano o inglese. Se il sito ha più lingue, ogni pagina usa la sua.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'events_map_type',
		'label'   => __( 'Mappa', 'ad-bricks-addons' ),
		'type'    => 'select',
		'default' => 'osm',
		'options' => array(
			'osm'    => __( 'OpenStreetMap, con il segnaposto dell\'evento', 'ad-bricks-addons' ),
			'google' => __( 'Google Maps, cerca da sola l\'indirizzo', 'ad-bricks-addons' ),
		),
		'section' => $map,
		'desc'    => __( 'Con Google la mappa compare anche negli eventi senza segnaposto. Controlla che la tua informativa sui cookie la nomini.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'events_map_consent',
		'label'   => __( 'Consenso per la mappa', 'ad-bricks-addons' ),
		'type'    => 'select',
		'default' => 'functional',
		'options' => array(
			'functional'  => __( 'Cookie funzionali di CookieFirst', 'ad-bricks-addons' ),
			'performance' => __( 'Cookie di prestazione di CookieFirst', 'ad-bricks-addons' ),
			'advertising' => __( 'Cookie pubblicitari di CookieFirst', 'ad-bricks-addons' ),
			'click'       => __( 'Solo quando il visitatore preme il pulsante', 'ad-bricks-addons' ),
		),
		'section' => $map,
		'desc'    => __( 'Senza consenso si vede un riquadro con l\'indirizzo e un pulsante per caricare la mappa.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'events_max_seats',
		'label'   => __( 'Posti per ogni prenotazione', 'ad-bricks-addons' ),
		'type'    => 'number',
		'default' => 5,
		'min'     => 1,
		'max'     => 100,
		'step'    => 1,
		'section' => $bookings,
	),
	array(
		'key'     => 'events_phone',
		'label'   => __( 'Chiedi il telefono', 'ad-bricks-addons' ),
		'type'    => 'checkbox',
		'default' => 0,
		'section' => $bookings,
	),
	array(
		'key'     => 'events_recaptcha',
		'label'   => __( 'Usa reCAPTCHA v3', 'ad-bricks-addons' ),
		'type'    => 'checkbox',
		'default' => 0,
		'section' => $bookings,
		'desc'    => __( 'Si carica solo quando qualcuno inizia a compilare il modulo.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'events_recaptcha_site',
		'label'   => __( 'Chiave del sito reCAPTCHA', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => '',
		'section' => $bookings,
		'desc'    => __( 'Con Bricks lascia vuoto: prende le due chiavi da Bricks > Impostazioni > Chiavi API.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'events_recaptcha_secret',
		'label'   => __( 'Chiave segreta reCAPTCHA', 'ad-bricks-addons' ),
		'type'    => 'secret',
		'default' => '',
		'section' => $bookings,
	),
	array(
		'key'     => 'events_keep_days',
		'label'   => __( 'Cancella i dati dopo (giorni)', 'ad-bricks-addons' ),
		'type'    => 'number',
		'default' => 0,
		'min'     => 0,
		'max'     => 3650,
		'step'    => 1,
		'section' => $bookings,
		'desc'    => __( 'Giorni dopo la fine dell\'evento in cui le prenotazioni vengono cancellate per sempre. Con 0 restano.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'events_notify',
		'label'   => __( 'Avvisa di ogni prenotazione', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => '',
		'section' => $emails,
		'desc'    => __( 'Indirizzo email che riceve gli avvisi e le risposte dei partecipanti. Vuoto = email di amministrazione del sito.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'events_mail_subject',
		'label'   => __( 'Oggetto della conferma', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => __( 'Prenotazione confermata: {evento}', 'ad-bricks-addons' ),
		'section' => $emails,
		'desc'    => __( 'I quattro testi di serie partono nella lingua scelta sopra. Se ne cambi uno, parte come lo scrivi.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'events_mail_text',
		'label'   => __( 'Testo della conferma', 'ad-bricks-addons' ),
		'type'    => 'textarea',
		'default' => __( "Ciao {nome},\nla tua prenotazione è confermata.\n\n{evento}\n{data}\n{luogo}\nPosti: {posti}\n{link_online}\n\nAggiungi al calendario: {calendario}\nSe non puoi venire, annulla qui: {annulla}", 'ad-bricks-addons' ),
		'section' => $emails,
		'desc'    => __( 'Parole che si riempiono da sole: {nome}, {evento}, {data}, {luogo}, {posti}, {link_online}, {calendario}, {annulla}, {sito}.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'events_reminder_subject',
		'label'   => __( 'Oggetto del promemoria', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => __( 'Ti aspettiamo: {evento}', 'ad-bricks-addons' ),
		'section' => $emails,
	),
	array(
		'key'     => 'events_reminder_text',
		'label'   => __( 'Testo del promemoria', 'ad-bricks-addons' ),
		'type'    => 'textarea',
		'default' => __( "Ciao {nome},\nti ricordiamo l'evento che hai prenotato.\n\n{evento}\n{data}\n{luogo}\nPosti: {posti}\n{link_online}\n\nSe non puoi venire, annulla qui: {annulla}", 'ad-bricks-addons' ),
		'section' => $emails,
	),
	array(
		'key'      => 'events_custom',
		'label'    => __( 'Campi in più degli eventi', 'ad-bricks-addons' ),
		'type'     => 'hidden',
		'default'  => '[]',
		'section'  => $general,
		'sanitize' => 'ad_events_sanitize_custom',
	),
);
