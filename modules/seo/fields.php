<?php
/**
 * Campi del modulo "SEO".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$general  = __( 'Titoli e condivisione', 'ad-bricks-addons' );
$index    = __( 'Cosa mostrare ai motori di ricerca', 'ad-bricks-addons' );
$moved    = __( 'Indirizzi cambiati e pagine non trovate', 'ad-bricks-addons' );
$business = __( 'Dati dell\'attività', 'ad-bricks-addons' );
$files    = __( 'robots.txt e llms.txt', 'ad-bricks-addons' );

return array(
	array(
		'key'     => 'seo_title_template',
		'label'   => __( 'Titolo quando non lo scrivi tu', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => '%titolo% %sep% %sito%',
		'section' => $general,
		'desc'    => __( 'Puoi usare %titolo%, %sep% e %sito%.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'seo_separator',
		'label'   => __( 'Separatore', 'ad-bricks-addons' ),
		'type'    => 'select',
		'default' => '–',
		'options' => array(
			'–' => '–',
			'|' => '|',
			'·' => '·',
			'-' => '-',
		),
		'section' => $general,
	),
	array(
		'key'     => 'seo_og_image',
		'label'   => __( 'Immagine di condivisione di riserva', 'ad-bricks-addons' ),
		'type'    => 'image',
		'default' => '',
		'section' => $general,
		'desc'    => __( 'Usata quando la pagina non ha una sua immagine. Ideale 1200 × 630 px.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'seo_twitter',
		'label'   => __( 'Profilo X (Twitter)', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => '',
		'section' => $general,
		'desc'    => __( 'Con la chiocciola. Facoltativo.', 'ad-bricks-addons' ),
	),

	array(
		'key'     => 'seo_noindex_authors',
		'label'   => __( 'Nascondi gli archivi degli autori', 'ad-bricks-addons' ),
		'type'    => 'checkbox',
		'default' => 1,
		'section' => $index,
	),
	array(
		'key'     => 'seo_noindex_dates',
		'label'   => __( 'Nascondi gli archivi per data', 'ad-bricks-addons' ),
		'type'    => 'checkbox',
		'default' => 1,
		'section' => $index,
	),
	array(
		'key'     => 'seo_noindex_tags',
		'label'   => __( 'Nascondi le pagine dei tag', 'ad-bricks-addons' ),
		'type'    => 'checkbox',
		'default' => 0,
		'section' => $index,
	),
	array(
		'key'     => 'seo_sitemap',
		'label'   => __( 'Sitemap XML', 'ad-bricks-addons' ),
		'type'    => 'checkbox',
		'default' => 1,
		'section' => $index,
		'desc'    => __( 'Si trova in /wp-sitemap.xml e lascia fuori le pagine nascoste.', 'ad-bricks-addons' ),
	),

	array(
		'key'     => 'seo_auto_redirect',
		'label'   => __( 'Redirect automatico', 'ad-bricks-addons' ),
		'type'    => 'checkbox',
		'default' => 1,
		'section' => $moved,
		'desc'    => __( 'Quando cambi l\'indirizzo di una pagina pubblicata, il vecchio porta al nuovo.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'seo_log_404',
		'label'   => __( 'Annota le pagine non trovate', 'ad-bricks-addons' ),
		'type'    => 'checkbox',
		'default' => 1,
		'section' => $moved,
		'desc'    => __( 'Salva l\'indirizzo richiesto e quante volte. Niente IP o altri dati dei visitatori. Le voci si cancellano dopo 60 giorni.', 'ad-bricks-addons' ),
	),

	array(
		'key'     => 'seo_business_type',
		'label'   => __( 'Tipo', 'ad-bricks-addons' ),
		'type'    => 'select',
		'default' => 'Organization',
		'options' => array(
			'Organization'        => __( 'Azienda o associazione', 'ad-bricks-addons' ),
			'Person'              => __( 'Persona o libero professionista', 'ad-bricks-addons' ),
			'LocalBusiness'       => __( 'Attività con una sede aperta al pubblico', 'ad-bricks-addons' ),
			'ProfessionalService' => __( 'Studio professionale', 'ad-bricks-addons' ),
			'Store'               => __( 'Negozio', 'ad-bricks-addons' ),
			'Restaurant'          => __( 'Ristorante', 'ad-bricks-addons' ),
			'LodgingBusiness'     => __( 'Struttura ricettiva', 'ad-bricks-addons' ),
			'MedicalBusiness'     => __( 'Attività sanitaria', 'ad-bricks-addons' ),
		),
		'section' => $business,
		'desc'    => __( 'Compila solo i dati reali: quelli vuoti non vengono pubblicati.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'seo_business_name',
		'label'   => __( 'Nome', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => '',
		'section' => $business,
		'desc'    => __( 'Vuoto = nome del sito.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'seo_business_logo',
		'label'   => __( 'Logo', 'ad-bricks-addons' ),
		'type'    => 'image',
		'default' => '',
		'section' => $business,
	),
	array(
		'key'     => 'seo_business_street',
		'label'   => __( 'Via e numero', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => '',
		'section' => $business,
	),
	array(
		'key'     => 'seo_business_zip',
		'label'   => __( 'CAP', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => '',
		'section' => $business,
	),
	array(
		'key'     => 'seo_business_city',
		'label'   => __( 'Città', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => '',
		'section' => $business,
	),
	array(
		'key'     => 'seo_business_region',
		'label'   => __( 'Provincia', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => '',
		'section' => $business,
	),
	array(
		'key'     => 'seo_business_country',
		'label'   => __( 'Paese (sigla)', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => 'IT',
		'section' => $business,
	),
	array(
		'key'     => 'seo_business_phone',
		'label'   => __( 'Telefono', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => '',
		'section' => $business,
	),
	array(
		'key'     => 'seo_business_email',
		'label'   => __( 'Email', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => '',
		'section' => $business,
	),
	array(
		'key'     => 'seo_business_vat',
		'label'   => __( 'Partita IVA', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => '',
		'section' => $business,
	),
	array(
		'key'     => 'seo_business_hours',
		'label'   => __( 'Orari', 'ad-bricks-addons' ),
		'type'    => 'textarea',
		'default' => '',
		'section' => $business,
		'desc'    => __( 'Una riga per fascia, con i giorni abbreviati. Forma: giorno-giorno, spazio, ora-ora. Per esempio lun-ven 09:00-13:00.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'seo_business_social',
		'label'   => __( 'Profili social', 'ad-bricks-addons' ),
		'type'    => 'textarea',
		'default' => '',
		'section' => $business,
		'desc'    => __( 'Un indirizzo per riga.', 'ad-bricks-addons' ),
	),

	array(
		'key'     => 'seo_robots',
		'label'   => __( 'Righe da aggiungere a robots.txt', 'ad-bricks-addons' ),
		'type'    => 'textarea',
		'default' => '',
		'section' => $files,
		'desc'    => __( 'Si aggiungono a quelle di WordPress. Se nella cartella del sito c\'è un file robots.txt vero, vince quello.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'seo_llms',
		'label'   => __( 'Pubblica llms.txt', 'ad-bricks-addons' ),
		'type'    => 'checkbox',
		'default' => 0,
		'section' => $files,
		'desc'    => __( 'Un elenco delle pagine pensato per gli assistenti AI, in /llms.txt.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'seo_llms_intro',
		'label'   => __( 'Presentazione in llms.txt', 'ad-bricks-addons' ),
		'type'    => 'textarea',
		'default' => '',
		'section' => $files,
		'desc'    => __( 'Vuoto = motto del sito.', 'ad-bricks-addons' ),
	),
);
