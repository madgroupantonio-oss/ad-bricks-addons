<?php
/**
 * Modulo "Modalità manutenzione": risponde 503 ai visitatori.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'template_redirect', 'ad_maintenance_page', 0 );

function ad_maintenance_page() {
	if ( current_user_can( 'manage_options' ) || ad_maintenance_is_editor() ) {
		return;
	}

	nocache_headers();
	status_header( 503 );
	header( 'Retry-After: ' . (int) round( (float) ad_addons_get( 'maintenance_hours' ) * HOUR_IN_SECONDS ) );
	header( 'Content-Type: text/html; charset=utf-8' );

	$title = (string) ad_addons_get( 'maintenance_title' );
	$logo  = (string) ad_addons_get( 'maintenance_logo' );
	?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo esc_html( $title . ' – ' . get_bloginfo( 'name' ) ); ?></title>
<style>
body{margin:0;min-height:100vh;display:grid;place-items:center;background:#fff;color:#12171A;font:18px/1.6 system-ui,sans-serif}
main{padding:32px 24px;max-width:36rem;box-sizing:border-box}
img{max-width:220px;max-height:120px;margin-bottom:40px;display:block}
h1{font-size:clamp(32px,6vw,52px);line-height:1.1;margin:0 0 16px;text-wrap:balance}
p{margin:0}
</style>
</head>
<body><main>
	<?php if ( $logo ) : ?>
<img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
	<?php endif; ?>
<h1><?php echo esc_html( $title ); ?></h1>
<?php echo wpautop( esc_html( ad_addons_get( 'maintenance_text' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</main></body></html>
	<?php
	exit;
}

/** Chi può usare l'editor di Bricks continua a lavorare anche durante la manutenzione. */
function ad_maintenance_is_editor() {
	return ad_addons_is_builder() && current_user_can( 'edit_posts' );
}

add_action(
	'admin_bar_menu',
	function ( $bar ) {
		if ( current_user_can( 'manage_options' ) ) {
			$bar->add_node(
				array(
					'id'    => 'ad-maintenance',
					'title' => esc_html__( 'Manutenzione attiva', 'ad-bricks-addons' ),
					'href'  => ad_addons_page_url(),
				)
			);
		}
	},
	90
);
