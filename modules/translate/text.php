<?php
/**
 * Trova i testi dentro un contenuto e li sostituisce senza toccare la struttura.
 *
 * Una sola funzione percorre il contenuto e chiama $put( percorso, testo, tipo ) per ogni testo:
 * per leggere si restituisce lo stesso testo, per tradurre quello nuovo. Tipi: html, text, url, post.
 * Nei testi html i tag dentro la frase diventano segni come <1>…</1>.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const AD_TR_INLINE = array( 'a', 'abbr', 'b', 'bdi', 'cite', 'code', 'del', 'em', 'i', 'ins', 'kbd', 'mark', 'q', 's', 'small', 'span', 'strong', 'sub', 'sup', 'time', 'u', 'br', 'wbr' );
const AD_TR_MARK   = '#(</?\d+/?>)#';

/** Pezzi da non tradurre mai: codici tra parentesi quadre e tag dinamici di Bricks. */
function ad_tr_protected() {
	return '#\[/?[a-z][\w-]*(?:\s[^\]]*)?/?\]|\{[a-z_][^{}\s]*\}|%(?:\d+\$)?[sd](?!\p{L})#iu';
}

/** Vero se c'è qualcosa da tradurre: non solo numeri, segni, codici o indirizzi. */
function ad_tr_has_text( $text ) {
	$plain = preg_replace( array( AD_TR_MARK, ad_tr_protected() ), ' ', $text );
	$plain = trim( html_entity_decode( $plain, ENT_QUOTES, 'UTF-8' ) );
	return preg_match( '/\p{L}/u', $plain ) && ! preg_match( '#^(https?://|www\.|/|\#)\S*$|^\S+@\S+\.\S+$|^var\(.*\)$#i', $plain );
}

/** Attributi da leggere e link da portare nell'altra lingua. */
function ad_tr_tag( $tag, $path, $put, &$n ) {
	if ( '</' === substr( $tag, 0, 2 ) || '<!' === substr( $tag, 0, 2 ) ) {
		return $tag;
	}
	return preg_replace_callback(
		'/(\s)(alt|title|aria-label|placeholder|href)=("([^"]*)"|\'([^\']*)\')/i',
		function ( $m ) use ( $path, $put, &$n ) {
			$value = html_entity_decode( $m[5] ?? $m[4], ENT_QUOTES, 'UTF-8' );
			if ( 'href' === strtolower( $m[2] ) ) {
				$new = $put( '', $value, 'url' );
			} else {
				$new = ad_tr_has_text( $value ) ? $put( $path . '#' . $n++, $value, 'text' ) : $value;
			}
			return $new === $value ? $m[0] : $m[1] . $m[2] . '="' . esc_attr( $new ) . '"';
		},
		$tag
	);
}

/** Un pezzo di frase con i suoi tag. */
function ad_tr_run( $tokens, $path, $put, &$n ) {
	$tags  = array();
	$open  = array();
	$parts = array();
	$id    = 0;
	foreach ( $tokens as $i => $token ) {
		if ( '<' !== $token[0] ) {
			$parts[ $i ] = $token;
			continue;
		}
		$token = ad_tr_tag( $token, $path, $put, $n );
		preg_match( '#^</?([a-z0-9]+)#i', $token, $m );
		$name = strtolower( $m[1] );
		if ( '/' === $token[1] ) {
			$last = end( $open );
			if ( $last && $last[1] === $name ) {
				array_pop( $open );
				$parts[ $last[2] ] = "<{$last[0]}>";
				$parts[ $i ]       = "</{$last[0]}>";
				// Prima era un tag senza chiusura, ora è una coppia.
				$tags[ $parts[ $last[2] ] ] = $tags[ "<{$last[0]}/>" ];
				$tags[ $parts[ $i ] ]       = $token;
				unset( $tags[ "<{$last[0]}/>" ] );
				continue;
			}
		}
		++$id;
		$parts[ $i ]      = "<$id/>";
		$tags[ "<$id/>" ] = $token;
		if ( '/' !== $token[1] && ! in_array( $name, array( 'br', 'wbr' ), true ) ) {
			$open[] = array( $id, $name, $i );
		}
	}
	$text = implode( '', $parts );
	$head = '';
	$tail = '';
	// Spazi e tag che racchiudono tutta la frase non servono a chi traduce.
	do {
		$before = $text;
		if ( preg_match( '#^(\s+|<\d+/>|&nbsp;)(.*)$#su', $text, $m ) ) {
			$head .= $m[1];
			$text  = $m[2];
		}
		if ( preg_match( '#^(.*?)(\s+|<\d+/>|&nbsp;)$#su', $text, $m ) ) {
			$tail = $m[2] . $tail;
			$text = $m[1];
		}
		if ( preg_match( '#^<(\d+)>(.*)</\1>$#s', $text, $m ) ) {
			$head .= "<{$m[1]}>";
			$tail  = "</{$m[1]}>" . $tail;
			$text  = $m[2];
		}
	} while ( $before !== $text );
	if ( ad_tr_has_text( $text ) ) {
		$new  = $put( $path . '#' . $n++, $text, 'html' );
		$text = ad_tr_same_marks( $text, $new ) ? $new : $text;
	}
	return strtr( $head . $text . $tail, $tags );
}

/** Tutti i segni ci sono, una volta sola e chiusi nell'ordine giusto. */
function ad_tr_same_marks( $a, $b ) {
	preg_match_all( AD_TR_MARK, $a, $x );
	preg_match_all( AD_TR_MARK, $b, $y );
	$open = array();
	foreach ( $y[1] as $mark ) {
		if ( '/' === $mark[1] ) {
			if ( array_pop( $open ) !== trim( $mark, '</>' ) ) {
				return false;
			}
		} elseif ( '/>' !== substr( $mark, -2 ) ) {
			$open[] = trim( $mark, '</>' );
		}
	}
	sort( $x[1] );
	sort( $y[1] );
	return ! $open && $x[1] === $y[1];
}

function ad_tr_html( $html, $path, $put ) {
	if ( ! is_string( $html ) || '' === trim( $html ) ) {
		return $html;
	}
	$n    = 0;
	$out  = '';
	$run  = array();
	$skip = '';
	$end  = function () use ( &$run, &$out, &$n, $path, $put ) {
		if ( $run ) {
			$out .= ad_tr_run( $run, $path, $put, $n );
			$run  = array();
		}
	};
	foreach ( wp_html_split( $html ) as $token ) {
		if ( '' === $token ) {
			continue;
		}
		$is_tag = '<' === $token[0] && preg_match( '#^</?([a-z][a-z0-9-]*)#i', $token, $m );
		$name   = $is_tag ? strtolower( $m[1] ) : '';
		if ( $skip ) {
			$out .= $token;
			if ( $name === $skip && '/' === $token[1] ) {
				$skip = '';
			}
		} elseif ( $is_tag && in_array( $name, AD_TR_INLINE, true ) ) {
			$run[] = $token;
		} elseif ( '<' === $token[0] ) {
			$end();
			if ( in_array( $name, array( 'script', 'style', 'svg', 'pre', 'textarea', 'template' ), true ) && '/' !== $token[1] && '/>' !== substr( $token, -2 ) ) {
				$skip = $name;
			}
			$out .= ad_tr_tag( $token, $path, $put, $n );
		} else {
			// Una riga vuota separa due paragrafi anche senza tag.
			foreach ( preg_split( '/(\n\s*\n)/', $token, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY ) as $piece ) {
				if ( preg_match( '/^\n\s*\n$/', $piece ) ) {
					$end();
					$out .= $piece;
				} else {
					$run[] = $piece;
				}
			}
		}
	}
	$end();
	return $out;
}

/** Testo semplice, o html se contiene tag o entità. */
function ad_tr_value( $value, $path, $put ) {
	if ( ! is_string( $value ) || ! ad_tr_has_text( $value ) ) {
		return $value;
	}
	return preg_match( '/<[a-z!\/]|&[a-z#0-9]+;/i', $value ) ? ad_tr_html( $value, $path, $put ) : $put( $path, $value, 'text' );
}

/* ---------- Bricks ---------- */

/** Nomi delle impostazioni di Bricks che contengono testo da leggere. */
function ad_tr_is_text_key( $key ) {
	$is = preg_match( '/(^|[a-z_])(text|title|subtitle|heading|content|label|description|placeholder|caption|captionCustom|message|subject|prefix|suffix|meta|features|options|info|alt)$|^adText(Phrases|Words)$/i', $key );
	return (bool) apply_filters( 'ad_translate_bricks_key', (bool) $is, $key );
}

function ad_tr_bricks_settings( $settings, $path, $put ) {
	foreach ( $settings as $key => $value ) {
		$here = $path . ':' . ( is_int( $key ) && ! empty( $value['id'] ) && is_string( $value['id'] ) ? $value['id'] : $key );
		if ( is_string( $value ) ) {
			// La didascalia può essere anche una scelta da menu.
			if ( is_string( $key ) && '_' !== $key[0] && ad_tr_is_text_key( $key ) && ! ( 'caption' === $key && in_array( $value, array( 'none', 'attachment', 'custom' ), true ) ) ) {
				$settings[ $key ] = ad_tr_value( $value, $here, $put );
			}
		} elseif ( is_array( $value ) ) {
			if ( '_attributes' === $key ) {
				foreach ( $value as $i => $attr ) {
					if ( in_array( $attr['name'] ?? '', array( 'aria-label', 'title', 'alt', 'placeholder' ), true ) && isset( $attr['value'] ) ) {
						$settings[ $key ][ $i ]['value'] = ad_tr_value( $attr['value'], $here . ':' . $i, $put );
					}
				}
			} elseif ( is_int( $key ) || ( '_' !== $key[0] && 'query' !== $key ) ) {
				if ( 'internal' === ( $value['type'] ?? '' ) && ! empty( $value['postId'] ) ) {
					$value['postId'] = $put( '', $value['postId'], 'post' );
				} elseif ( isset( $value['url'], $value['type'] ) && is_string( $value['url'] ) ) {
					$value['url'] = $put( '', $value['url'], 'url' );
				}
				$settings[ $key ] = ad_tr_bricks_settings( $value, $here, $put );
			}
		}
	}
	return $settings;
}

function ad_tr_bricks( $elements, $path, $put ) {
	foreach ( $elements as $i => $element ) {
		if ( ! empty( $element['settings'] ) && is_array( $element['settings'] ) && ! in_array( $element['name'] ?? '', array( 'code', 'svg' ), true ) ) {
			$elements[ $i ]['settings'] = ad_tr_bricks_settings( $element['settings'], $path . ':' . ( $element['id'] ?? $i ), $put );
		}
	}
	return $elements;
}

/* ---------- Tutto il contenuto ---------- */

/** Nomi dei campi con testo semplice o html. */
function ad_tr_meta_keys( $post ) {
	$keys = array_filter( array_map( 'trim', explode( "\n", (string) ad_addons_get( 'translate_meta' ) ) ) );
	foreach ( array( 'title', 'desc', 'keyword', 'related', 'og_title', 'og_desc' ) as $key ) {
		$keys[] = '_ad_seo_' . $key;
	}
	if ( 'ad_event' === $post->post_type && function_exists( 'ad_events_custom_fields' ) ) {
		$keys[] = 'ad_event_place';
		$keys[] = 'ad_event_price';
		foreach ( ad_events_custom_fields() as $field ) {
			if ( 'url' !== $field['type'] ) {
				$keys[] = 'ad_event_x_' . $field['key'];
			}
		}
	}
	return $keys;
}

/** Immagini usate nel contenuto e in evidenza. */
function ad_tr_images( $post, $meta ) {
	$ids = array( (int) ( $meta['_thumbnail_id'][0] ?? 0 ) );
	preg_match_all( '/wp-image-(\d+)/', $post->post_content, $m );
	$ids = array_merge( $ids, $m[1] );
	foreach ( $meta as $key => $values ) {
		if ( 0 === strpos( $key, '_bricks_page_' ) && is_array( $values[0] ) ) {
			$find = function ( $data ) use ( &$find, &$ids ) {
				foreach ( $data as $value ) {
					if ( is_array( $value ) ) {
						if ( isset( $value['id'], $value['url'] ) && is_numeric( $value['id'] ) ) {
							$ids[] = $value['id'];
						}
						$find( $value );
					}
				}
			};
			$find( $values[0] );
		}
	}
	return array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
}

/** Contenuto pronto da percorrere: campi del post, campi personalizzati, testi alternativi. */
function ad_tr_load( $post, $lang = '' ) {
	$meta = array();
	foreach ( get_post_meta( $post->ID ) as $key => $values ) {
		$meta[ $key ] = array_map( 'maybe_unserialize', $values );
	}
	$alts = array();
	foreach ( ad_tr_images( $post, $meta ) as $id ) {
		if ( $lang ) {
			$saved       = get_post_meta( $id, '_ad_tr_alt', true );
			$alts[ $id ] = is_array( $saved ) ? (string) ( $saved[ $lang ] ?? '' ) : '';
		} else {
			$alts[ $id ] = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		}
	}
	return array(
		'title'   => $post->post_title,
		'excerpt' => $post->post_excerpt,
		'content' => $post->post_content,
		'meta'    => $meta,
		'alts'    => $alts,
	);
}

function ad_tr_walk( $post, $data, $put ) {
	$data['title']   = ad_tr_value( $data['title'], 'title', $put );
	$data['excerpt'] = ad_tr_value( $data['excerpt'], 'excerpt', $put );
	$data['content'] = ad_tr_html( $data['content'], 'content', $put );
	foreach ( $data['meta'] as $key => $values ) {
		if ( preg_match( '/^_bricks_page_(content|header|footer)_2$/', $key ) && is_array( $values[0] ) ) {
			$data['meta'][ $key ][0] = ad_tr_bricks( $values[0], 'bricks', $put );
		}
	}
	foreach ( array( 'documentTitle', 'metaDescription', 'sharingTitle', 'sharingDescription' ) as $key ) {
		if ( isset( $data['meta']['_bricks_page_settings'][0][ $key ] ) ) {
			$data['meta']['_bricks_page_settings'][0][ $key ] = ad_tr_value( $data['meta']['_bricks_page_settings'][0][ $key ], 'page:' . $key, $put );
		}
	}
	foreach ( ad_tr_meta_keys( $post ) as $key ) {
		foreach ( $data['meta'][ $key ] ?? array() as $i => $value ) {
			$data['meta'][ $key ][ $i ] = ad_tr_value( $value, 'meta:' . $key . ( $i ? ':' . $i : '' ), $put );
		}
	}
	$schema = json_decode( $data['meta']['_ad_seo_schema'][0] ?? '', true );
	if ( is_array( $schema ) ) {
		foreach ( array( 'name', 'area' ) as $key ) {
			if ( isset( $schema[ $key ] ) ) {
				$schema[ $key ] = ad_tr_value( $schema[ $key ], 'schema:' . $key, $put );
			}
		}
		foreach ( $schema['faq'] ?? array() as $i => $pair ) {
			$schema['faq'][ $i ] = array( ad_tr_value( $pair[0], "schema:$i:q", $put ), ad_tr_value( $pair[1], "schema:$i:a", $put ) );
		}
		$data['meta']['_ad_seo_schema'][0] = wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	}
	foreach ( $data['alts'] as $id => $alt ) {
		$data['alts'][ $id ] = ad_tr_has_text( $alt ) ? $put( 'alt:' . $id, $alt, 'text' ) : '';
	}
	return $data;
}

/** Tutti i testi: percorso => array( testo, tipo ). */
function ad_tr_read( $post, $lang = '' ) {
	$found = array();
	ad_tr_walk(
		$post,
		ad_tr_load( $post, $lang ),
		function ( $path, $text, $kind ) use ( &$found ) {
			if ( $path ) {
				$found[ $path ] = array( $text, $kind );
			}
			return $text;
		}
	);
	return $found;
}

/** Impronte dei testi: dicono cosa è cambiato dall'ultima traduzione. */
function ad_tr_hashes( $texts ) {
	return array_map(
		function ( $t ) {
			return md5( $t[0] );
		},
		$texts
	);
}
