<?php
/**
 * Lingua e traduzioni negli elenchi e nelle pagine di modifica di WordPress.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Riquadro nella pagina di modifica ---------- */

add_action(
	'add_meta_boxes',
	function ( $type ) {
		if ( ad_lang_is_type( $type ) ) {
			add_meta_box( 'ad-lingue', __( 'Lingua e traduzioni', 'ad-bricks-addons' ), 'ad_lang_box', $type, 'side', 'high' );
		}
	}
);

function ad_lang_select( $name, $value, $label ) {
	$out = '<label for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label> <select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '">';
	foreach ( ad_lang_list() as $slug => $lang ) {
		$out .= '<option value="' . esc_attr( $slug ) . '"' . selected( $value, $slug, false ) . '>' . esc_html( $lang['name'] ) . '</option>';
	}
	return $out . '</select>';
}

/** Indirizzo che crea una copia nell'altra lingua, da tradurre a mano. */
function ad_lang_new_url( $id, $lang, $kind = 'post' ) {
	return wp_nonce_url( admin_url( "admin-post.php?action=ad_lang_new&kind=$kind&id=$id&to=$lang" ), "ad_lang_new_{$id}_{$lang}" );
}

/** Contenuti o categorie che si possono collegare: stessa famiglia, altra lingua, ancora senza traduzione qui. */
function ad_lang_free( $kind, $type, $lang, $from, $keep ) {
	$out = array();
	if ( 'post' === $kind ) {
		$found = get_posts(
			array(
				'post_type'      => $type,
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page' => 300,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'lang'           => $lang,
			)
		);
		foreach ( $found as $post ) {
			$out[ $post->ID ] = get_the_title( $post );
		}
	} else {
		$found = get_terms(
			array(
				'taxonomy'   => $type,
				'hide_empty' => false,
				'number'     => 300,
				'lang'       => $lang,
			)
		);
		foreach ( is_wp_error( $found ) ? array() : $found as $term ) {
			$out[ $term->term_id ] = $term->name;
		}
	}
	foreach ( array_keys( $out ) as $id ) {
		if ( $id !== $keep && ( ad_lang_of( $id, $kind ) !== $lang || ad_lang_get( $id, $from, $kind ) ) ) {
			unset( $out[ $id ] );
		}
	}
	return $out;
}

/** Riga per ogni altra lingua: apri, crea o collega. */
function ad_lang_rows( $id, $kind, $type, $own ) {
	$links = $id ? ad_lang_links( $id, $kind ) : array();
	$out   = '';
	foreach ( ad_lang_list() as $slug => $lang ) {
		if ( $slug === $own ) {
			continue;
		}
		$to   = (int) ( $links[ $slug ] ?? 0 );
		$name = 'ad_lang_to_' . $slug;
		$out .= '<li style="margin:12px 0 0"><label for="' . esc_attr( $name ) . '">' . ad_lang_flag( $lang['flag'] ) . ' <strong>' . esc_html( $lang['name'] ) . '</strong></label> ';
		if ( $to ) {
			$edit = 'post' === $kind ? get_edit_post_link( $to ) : get_edit_term_link( $to, $type );
			$out .= $edit ? '<a href="' . esc_url( $edit ) . '">' . esc_html__( 'Modifica', 'ad-bricks-addons' ) . '</a>' : '';
		} elseif ( $id ) {
			$out .= '<a href="' . esc_url( ad_lang_new_url( $id, $slug, $kind ) ) . '">' . esc_html__( 'Crea', 'ad-bricks-addons' ) . '</a>';
		}
		$out .= '<br><select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" style="box-sizing:border-box;width:100%;max-width:25em;margin-top:4px"><option value="0">' . esc_html__( 'Nessuna traduzione', 'ad-bricks-addons' ) . '</option>';
		foreach ( ad_lang_free( $kind, $type, $slug, $own, $to ) as $other => $title ) {
			$out .= '<option value="' . (int) $other . '"' . selected( $to, $other, false ) . '>' . esc_html( '' !== $title ? $title : '#' . $other ) . '</option>';
		}
		$out .= '</select></li>';
	}
	return '<ul style="margin:0">' . $out . '</ul>';
}

function ad_lang_box( $post ) {
	$own = ad_lang_of( $post->ID );
	$own = $own ? $own : ad_lang_default();
	wp_nonce_field( 'ad_lang_box', 'ad_lang_nonce' );
	echo '<p>' . ad_lang_select( 'ad_lang', $own, __( 'Lingua', 'ad-bricks-addons' ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo ad_lang_rows( 'auto-draft' === $post->post_status ? 0 : $post->ID, 'post', $post->post_type, $own ); // phpcs:ignore WordPress.Security.EscapeOutput
	if ( 'auto-draft' === $post->post_status ) {
		echo '<p style="margin-top:14px">' . esc_html__( 'Per creare le traduzioni, salva e ricarica la pagina.', 'ad-bricks-addons' ) . '</p>';
	} elseif ( current_user_can( 'edit_others_posts' ) && ad_lang_default() === $own && isset( ad_tr_post_types()[ $post->post_type ] ) ) {
		echo '<p style="margin-top:14px"><a href="' . esc_url( admin_url( 'admin.php?page=ad-translate' ) ) . '">' . esc_html__( 'Traduci da solo nel pannello', 'ad-bricks-addons' ) . '</a></p>';
	}
}

/** Legge dal modulo lingua e collegamenti. */
function ad_lang_save_box( $id, $kind ) {
	$list = ad_lang_list();
	$lang = isset( $_POST['ad_lang'] ) ? sanitize_key( wp_unslash( $_POST['ad_lang'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- controllato da chi chiama.
	if ( ! isset( $list[ $lang ] ) ) {
		return;
	}
	$before = ad_lang_of( $id, $kind );
	if ( $before !== $lang ) {
		ad_lang_set( $id, $lang, $kind );
		if ( $before ) {
			// Le scelte sotto erano per la lingua di prima.
			return;
		}
	}
	$map = array( $lang => $id );
	foreach ( array_keys( $list ) as $slug ) {
		$to = isset( $_POST[ 'ad_lang_to_' . $slug ] ) ? absint( $_POST[ 'ad_lang_to_' . $slug ] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $to || $slug === $lang || ad_lang_of( $to, $kind ) !== $slug ) {
			continue;
		}
		$allowed = 'post' === $kind ? get_post_type( $to ) === get_post_type( $id ) && current_user_can( 'edit_post', $to ) : get_term( $to )->taxonomy === get_term( $id )->taxonomy;
		if ( $allowed || ad_lang_get( $id, $slug, $kind ) === $to ) {
			$map[ $slug ] = $to;
		}
	}
	$now = ad_lang_links( $id, $kind );
	ksort( $now );
	ksort( $map );
	if ( $now !== $map ) {
		if ( count( $map ) < 2 ) {
			ad_lang_leave( $id, $kind );
		} else {
			ad_lang_link( $map, $kind );
		}
	}
}

add_action(
	'save_post',
	function ( $id, $post ) {
		if ( ! isset( $_POST['ad_lang_nonce'], $_POST['post_ID'] ) || (int) $_POST['post_ID'] !== (int) $id || ! wp_verify_nonce( sanitize_key( $_POST['ad_lang_nonce'] ), 'ad_lang_box' ) || ! current_user_can( 'edit_post', $id ) || ! ad_lang_is_type( $post->post_type ) ) {
			return;
		}
		ad_lang_save_box( $id, 'post' );
	},
	2,
	2
);

/** Crea la copia: contenuto uguale all'originale, in bozza. */
add_action(
	'admin_post_ad_lang_new',
	function () {
		$id   = absint( $_GET['id'] ?? 0 );
		$lang = sanitize_key( $_GET['to'] ?? '' );
		$kind = 'term' === ( $_GET['kind'] ?? '' ) ? 'term' : 'post';
		check_admin_referer( "ad_lang_new_{$id}_{$lang}" );
		if ( ! isset( ad_lang_list()[ $lang ] ) ) {
			wp_die( esc_html__( 'Questa lingua non c\'è più.', 'ad-bricks-addons' ) );
		}
		$to = ad_lang_get( $id, $lang, $kind );
		if ( 'term' === $kind ) {
			$term = get_term( $id );
			if ( ! $term instanceof WP_Term || ! ad_lang_is_tax( $term->taxonomy ) || ! current_user_can( 'edit_term', $id ) ) {
				wp_die( esc_html__( 'Non puoi farlo.', 'ad-bricks-addons' ), 403 );
			}
			if ( ! $to ) {
				$new = ad_lang_insert_term(
					wp_slash( $term->name ),
					$term->taxonomy,
					$lang,
					array(
						'description' => wp_slash( $term->description ),
						'parent'      => $term->parent ? ad_lang_get( $term->parent, $lang, 'term' ) : 0,
					),
					ad_lang_links( $id, 'term' )
				);
				if ( is_wp_error( $new ) ) {
					wp_die( esc_html( $new->get_error_message() ) );
				}
				$to = $new['term_id'];
				foreach ( get_term_meta( $id ) as $key => $values ) {
					foreach ( $values as $value ) {
						add_term_meta( $to, $key, wp_slash( maybe_unserialize( $value ) ) );
					}
				}
			}
			wp_safe_redirect( get_edit_term_link( $to, $term->taxonomy, '' ) );
			exit;
		}
		$post = get_post( $id );
		$type = $post ? get_post_type_object( $post->post_type ) : null;
		if ( ! $type || ! ad_lang_is_type( $post->post_type ) || ! current_user_can( 'edit_post', $id ) || ! current_user_can( $type->cap->create_posts ) ) {
			wp_die( esc_html__( 'Non puoi farlo.', 'ad-bricks-addons' ), 403 );
		}
		if ( ! $to ) {
			require_once dirname( __DIR__ ) . '/rest.php';
			$to = ad_tr_write( $post, null, $lang, array(), 'draft' );
			if ( is_wp_error( $to ) ) {
				wp_die( esc_html( $to->get_error_message() ) );
			}
			// È una copia da tradurre a mano: la traduzione automatica non la tocca.
			delete_post_meta( $to, '_ad_tr' );
		}
		wp_safe_redirect( get_edit_post_link( $to, 'raw' ) );
		exit;
	}
);

/* ---------- Elenchi ---------- */

/** Cella con lingua e traduzioni. */
function ad_lang_cell( $id, $kind, $tax = '' ) {
	$own   = ad_lang_of( $id, $kind );
	$links = ad_lang_links( $id, $kind );
	if ( ! $own ) {
		return '<em>' . esc_html__( 'Senza lingua', 'ad-bricks-addons' ) . '</em>';
	}
	$out = '<strong>' . esc_html( strtoupper( $own ) ) . '</strong>';
	foreach ( ad_lang_list() as $slug => $lang ) {
		if ( $slug === $own ) {
			continue;
		}
		$to   = $links[ $slug ] ?? 0;
		$code = esc_html( strtoupper( $slug ) );
		$can  = 'post' === $kind ? current_user_can( 'edit_post', $id ) : current_user_can( 'edit_term', $id );
		if ( $to ) {
			$edit = 'post' === $kind ? get_edit_post_link( $to ) : get_edit_term_link( $to, $tax );
			/* translators: %s: nome della lingua */
			$out .= ' · <a href="' . esc_url( (string) $edit ) . '" aria-label="' . esc_attr( sprintf( __( 'Modifica la versione in %s', 'ad-bricks-addons' ), $lang['name'] ) ) . '">' . $code . '</a>';
		} elseif ( $can ) {
			/* translators: %s: nome della lingua */
			$out .= ' · <a href="' . esc_url( ad_lang_new_url( $id, $slug, $kind ) ) . '" style="opacity:.75" aria-label="' . esc_attr( sprintf( __( 'Crea la versione in %s', 'ad-bricks-addons' ), $lang['name'] ) ) . '">+' . $code . '</a>';
		}
	}
	return $out;
}

add_action(
	'admin_init',
	function () {
		$add = function ( $columns ) {
			return $columns + array( 'ad_lang' => __( 'Lingue', 'ad-bricks-addons' ) );
		};
		foreach ( ad_lang_types() as $type ) {
			add_filter( "manage_{$type}_posts_columns", $add );
			add_action(
				"manage_{$type}_posts_custom_column",
				function ( $column, $id ) {
					if ( 'ad_lang' === $column ) {
						echo ad_lang_cell( $id, 'post' ); // phpcs:ignore WordPress.Security.EscapeOutput
					}
				},
				10,
				2
			);
			add_filter(
				"bulk_actions-edit-$type",
				function ( $actions ) {
					foreach ( ad_lang_list() as $slug => $lang ) {
						/* translators: %s: nome della lingua */
						$actions[ 'ad_lang_' . $slug ] = sprintf( __( 'Imposta lingua: %s', 'ad-bricks-addons' ), $lang['name'] );
					}
					return $actions;
				}
			);
			add_filter(
				"handle_bulk_actions-edit-$type",
				function ( $back, $action, $ids ) {
					$lang = 0 === strpos( $action, 'ad_lang_' ) ? substr( $action, 8 ) : '';
					foreach ( isset( ad_lang_list()[ $lang ] ) ? $ids : array() as $id ) {
						if ( current_user_can( 'edit_post', $id ) ) {
							ad_lang_set( $id, $lang );
							ad_lang_after_save( $id, get_post( $id ) );
						}
					}
					return $back;
				},
				10,
				3
			);
		}
		foreach ( ad_lang_taxonomies() as $tax ) {
			add_filter( "manage_edit-{$tax}_columns", $add );
			add_filter(
				"manage_{$tax}_custom_column",
				function ( $out, $column, $id ) use ( $tax ) {
					return 'ad_lang' === $column ? ad_lang_cell( $id, 'term', $tax ) : $out;
				},
				10,
				3
			);
			add_action(
				"{$tax}_add_form_fields",
				function () {
					$now = ad_lang_admin_filter();
					echo '<div class="form-field">' . ad_lang_select( 'ad_lang', $now ? $now : ad_lang_default(), __( 'Lingua', 'ad-bricks-addons' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
			);
			add_action(
				"{$tax}_edit_form_fields",
				function ( $term ) use ( $tax ) {
					$own = ad_lang_of( $term->term_id, 'term' );
					$own = $own ? $own : ad_lang_default();
					echo '<tr class="form-field"><th scope="row">' . esc_html__( 'Lingua e traduzioni', 'ad-bricks-addons' ) . '</th><td>' . ad_lang_select( 'ad_lang', $own, __( 'Lingua', 'ad-bricks-addons' ) ) . ad_lang_rows( $term->term_id, 'term', $tax, $own ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
			);
		}
	}
);

add_action(
	'edited_term',
	function ( $id, $tt, $tax ) {
		// Solo dal modulo di modifica: la modifica rapida non ha i collegamenti. Il nonce lo controlla WordPress.
		if ( ad_lang_is_tax( $tax ) && isset( $_POST['ad_lang'], $_POST['tag_ID'], $_POST['action'] ) && 'editedtag' === $_POST['action'] && (int) $_POST['tag_ID'] === (int) $id && check_admin_referer( 'update-tag_' . $id ) ) { // phpcs:ignore WordPress.Security
			ad_lang_save_box( $id, 'term' );
		}
	},
	10,
	3
);

/** Filtro per lingua sopra gli elenchi. */
add_action(
	'restrict_manage_posts',
	function ( $type ) {
		if ( ! ad_lang_is_type( $type ) ) {
			return;
		}
		$now = ad_lang_admin_filter();
		echo '<label class="screen-reader-text" for="ad-lang-filter">' . esc_html__( 'Filtra per lingua', 'ad-bricks-addons' ) . '</label><select id="ad-lang-filter" name="ad_lang"><option value="">' . esc_html__( 'Tutte le lingue', 'ad-bricks-addons' ) . '</option>';
		foreach ( ad_lang_list() as $slug => $lang ) {
			echo '<option value="' . esc_attr( $slug ) . '"' . selected( $now, $slug, false ) . '>' . esc_html( $lang['name'] ) . '</option>';
		}
		echo '</select>';
	}
);

/** Per le categorie il filtro è una fila di link. */
add_action(
	'load-edit-tags.php',
	function () {
		$screen = get_current_screen();
		if ( ! $screen || ! ad_lang_is_tax( $screen->taxonomy ) ) {
			return;
		}
		add_filter(
			'views_' . $screen->id,
			function ( $views ) {
				$now  = ad_lang_admin_filter();
				$base = remove_query_arg( array( 'ad_lang', 'paged', 'message', 'deleted' ) );
				$one  = fn( $slug, $name ) => '<a href="' . esc_url( $slug ? add_query_arg( 'ad_lang', $slug, $base ) : $base ) . '"' . ( $now === $slug ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $name ) . '</a>';
				$views['ad_all'] = $one( '', __( 'Tutte le lingue', 'ad-bricks-addons' ) );
				foreach ( ad_lang_list() as $slug => $lang ) {
					$views[ 'ad_' . $slug ] = $one( $slug, $lang['name'] );
				}
				return $views;
			}
		);
	}
);

add_filter(
	'display_post_states',
	function ( $states, $post ) {
		// Anche le home e le pagine degli articoli tradotte si riconoscono nell'elenco.
		foreach ( 'page' === $post->post_type && 'page' === get_option( 'show_on_front' ) ? array(
			'page_on_front'  => __( 'Home', 'ad-bricks-addons' ),
			'page_for_posts' => __( 'Pagina articoli', 'ad-bricks-addons' ),
		) : array() as $option => $label ) {
			$main = (int) get_option( $option );
			if ( $main && $main !== $post->ID && in_array( $post->ID, ad_lang_links( $main ), true ) ) {
				$states[ 'ad_' . $option ] = $label . ' (' . strtoupper( ad_lang_of( $post->ID ) ) . ')';
			}
		}
		return $states;
	},
	10,
	2
);

/* ---------- Media e profilo ---------- */

add_filter(
	'attachment_fields_to_edit',
	function ( $fields, $post ) {
		foreach ( ad_lang_list() as $slug => $lang ) {
			if ( ad_lang_default() === $slug ) {
				continue;
			}
			foreach ( array(
				/* translators: %s: codice della lingua */
				'_ad_tr_alt'     => __( 'Testo alternativo (%s)', 'ad-bricks-addons' ),
				/* translators: %s: codice della lingua */
				'_ad_tr_caption' => __( 'Didascalia (%s)', 'ad-bricks-addons' ),
			) as $key => $label ) {
				$saved = get_post_meta( $post->ID, $key, true );
				$fields[ $key . '-' . $slug ] = array(
					'label' => sprintf( $label, strtoupper( $slug ) ),
					'value' => is_array( $saved ) ? ( $saved[ $slug ] ?? '' ) : '',
					'input' => 'text',
				);
			}
		}
		return $fields;
	},
	10,
	2
);
add_filter(
	'attachment_fields_to_save',
	function ( $post, $sent ) {
		foreach ( array( '_ad_tr_alt', '_ad_tr_caption' ) as $key ) {
			$saved = get_post_meta( $post['ID'], $key, true );
			$saved = is_array( $saved ) ? $saved : array();
			$new   = $saved;
			foreach ( array_keys( ad_lang_list() ) as $slug ) {
				if ( isset( $sent[ $key . '-' . $slug ] ) ) {
					// Valori già con gli slash di WordPress.
					$new[ $slug ] = sanitize_text_field( wp_unslash( $sent[ $key . '-' . $slug ] ) );
				}
			}
			$new = array_filter( $new, 'strlen' );
			if ( $new !== $saved ) {
				$new ? update_post_meta( $post['ID'], $key, wp_slash( $new ) ) : delete_post_meta( $post['ID'], $key );
			}
		}
		return $post;
	},
	10,
	2
);

foreach ( array( 'show_user_profile', 'edit_user_profile' ) as $hook ) {
	add_action(
		$hook,
		function ( $user ) {
			echo '<h2>' . esc_html__( 'Biografia nelle altre lingue', 'ad-bricks-addons' ) . '</h2><table class="form-table" role="presentation">';
			foreach ( ad_lang_list() as $slug => $lang ) {
				if ( ad_lang_default() !== $slug ) {
					echo '<tr><th><label for="ad-bio-' . esc_attr( $slug ) . '">' . esc_html( $lang['name'] ) . '</label></th><td><textarea id="ad-bio-' . esc_attr( $slug ) . '" name="ad_bio[' . esc_attr( $slug ) . ']" rows="4" cols="30">' . esc_textarea( (string) get_user_meta( $user->ID, 'description_' . $slug, true ) ) . '</textarea></td></tr>';
				}
			}
			echo '</table>';
		}
	);
}
foreach ( array( 'personal_options_update', 'edit_user_profile_update' ) as $hook ) {
	add_action(
		$hook,
		function ( $id ) {
			// Il nonce del profilo l'ha già controllato WordPress.
			if ( ! current_user_can( 'edit_user', $id ) || ! isset( $_POST['ad_bio'] ) || ! is_array( $_POST['ad_bio'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				return;
			}
			foreach ( array_keys( ad_lang_list() ) as $slug ) {
				if ( isset( $_POST['ad_bio'][ $slug ] ) && is_string( $_POST['ad_bio'][ $slug ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
					update_user_meta( $id, 'description_' . $slug, wp_kses_post( $_POST['ad_bio'][ $slug ] ) ); // phpcs:ignore WordPress.Security
				}
			}
		}
	);
}
