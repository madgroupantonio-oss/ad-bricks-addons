<?php
/**
 * Home delle altre lingue nella sitemap di WordPress.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Lang_Sitemap extends WP_Sitemaps_Provider {
	public function __construct() {
		$this->name        = 'lingue';
		$this->object_type = 'home';
	}

	public function get_url_list( $page_num, $object_subtype = '' ) {
		$out = array();
		foreach ( array_keys( ad_lang_list() ) as $lang ) {
			if ( ad_lang_default() !== $lang ) {
				$out[] = array( 'loc' => ad_lang_home( $lang ) );
			}
		}
		return $out;
	}

	public function get_max_num_pages( $object_subtype = '' ) {
		return count( ad_lang_list() ) > 1 ? 1 : 0;
	}
}
