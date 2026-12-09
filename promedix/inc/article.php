<?php
/**
 * Blog article (single post) layout: header band with breadcrumbs, H1, meta and cover,
 * sticky table of contents, styled prose (lead, tables, FAQ accordion), products named
 * in the article, B2B band and related articles. Template: templates/single.html.
 *
 * Facts used in copy: leather Italian clogs, anatomic insole, several models and sizes in
 * one order, price for institutions on request (no wholesale prices), Nova Poshta, 14-day exchange.
 *
 * @package promedix
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reading time in minutes (≈180 words a minute for Ukrainian text).
 */
function promedix_reading_minutes( $html ) {
	$words = count( preg_split( '/\s+/u', trim( wp_strip_all_tags( $html ) ), -1, PREG_SPLIT_NO_EMPTY ) );
	return max( 1, (int) round( $words / 180 ) );
}

/**
 * Transliterated id for a heading.
 */
function promedix_heading_id( $text, &$used ) {
	$id = sanitize_title( remove_accents( $text ) );
	if ( '' === $id || is_numeric( $id[0] ) ) {
		$id = 's-' . $id;
	}
	$base = $id;
	$n    = 2;
	while ( isset( $used[ $id ] ) ) {
		$id = $base . '-' . $n++;
	}
	$used[ $id ] = true;
	return $id;
}

/**
 * Rework rendered article HTML: ids on H2 (for the contents list), lead paragraph,
 * scrollable tables, and the "Часті запитання" section as an accordion.
 *
 * @return array { html, toc: [ [id, text] ], faq: [ [q, a_html] ], products: int[] }
 */
function promedix_article_prepare( $html ) {
	$out = array( 'html' => $html, 'toc' => array(), 'faq' => array(), 'products' => array() );
	if ( '' === trim( $html ) || ! class_exists( 'DOMDocument' ) ) {
		return $out;
	}

	$doc  = new DOMDocument();
	$prev = libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="utf-8"?><div id="pmx-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );
	$root = $doc->getElementById( 'pmx-root' );
	if ( ! $root ) {
		return $out;
	}

	$used     = array();
	$first_p  = true;
	$children = array();
	foreach ( $root->childNodes as $n ) {
		$children[] = $n;
	}

	// Lead paragraph: the first <p> before any heading.
	foreach ( $children as $n ) {
		if ( XML_ELEMENT_NODE !== $n->nodeType ) {
			continue;
		}
		if ( 'p' === $n->nodeName && $first_p ) {
			$n->setAttribute( 'class', trim( $n->getAttribute( 'class' ) . ' pmx-article__lead' ) );
		}
		$first_p = false;
		if ( 'p' === $n->nodeName ) {
			break;
		}
	}

	// H2 ids + contents; FAQ section.
	$faq_h2 = null;
	foreach ( $children as $n ) {
		if ( XML_ELEMENT_NODE === $n->nodeType && 'h2' === $n->nodeName ) {
			$text = trim( $n->textContent );
			$id   = $n->getAttribute( 'id' );
			if ( '' === $id ) {
				$id = promedix_heading_id( $text, $used );
				$n->setAttribute( 'id', $id );
			}
			$out['toc'][] = array( $id, $text );
			if ( preg_match( '/^(Часті запитання|Частые вопросы|FAQ)/iu', $text ) ) {
				$faq_h2 = $n;
			}
		}
	}

	if ( $faq_h2 ) {
		$wrap = $doc->createElement( 'div' );
		$wrap->setAttribute( 'class', 'pmx-faq' );
		$node    = $faq_h2->nextSibling;
		$current = null;
		while ( $node && ! ( XML_ELEMENT_NODE === $node->nodeType && 'h2' === $node->nodeName ) ) {
			$next = $node->nextSibling;
			if ( XML_ELEMENT_NODE === $node->nodeType && 'h3' === $node->nodeName ) {
				$current = $doc->createElement( 'details' );
				$current->setAttribute( 'class', 'pmx-faq__item' );
				$sum = $doc->createElement( 'summary' );
				while ( $node->firstChild ) {
					$sum->appendChild( $node->firstChild );
				}
				$current->appendChild( $sum );
				$body = $doc->createElement( 'div' );
				$body->setAttribute( 'class', 'pmx-faq__a' );
				$current->appendChild( $body );
				$wrap->appendChild( $current );
				$node->parentNode->removeChild( $node );
			} elseif ( $current ) {
				$current->lastChild->appendChild( $node );
			}
			$node = $next;
		}
		if ( $wrap->hasChildNodes() ) {
			$faq_h2->parentNode->insertBefore( $wrap, $faq_h2->nextSibling );
			foreach ( $wrap->childNodes as $d ) {
				$q = trim( $d->firstChild->textContent );
				$a = '';
				foreach ( $d->lastChild->childNodes as $c ) {
					$a .= $doc->saveHTML( $c );
				}
				$out['faq'][] = array( $q, trim( $a ) );
			}
		}
	}

	// Tables scroll sideways on phones.
	foreach ( iterator_to_array( $root->getElementsByTagName( 'table' ) ) as $t ) {
		if ( $t->parentNode && 'pmx-table' === $t->parentNode->getAttribute( 'class' ) ) {
			continue;
		}
		$w = $doc->createElement( 'div' );
		$w->setAttribute( 'class', 'pmx-table' );
		$t->parentNode->replaceChild( $w, $t );
		$w->appendChild( $t );
	}

	// Products linked from the text, in order of first mention.
	foreach ( $root->getElementsByTagName( 'a' ) as $a ) {
		$href = $a->getAttribute( 'href' );
		if ( false !== strpos( $href, '/product/' ) ) {
			$pid = url_to_postid( $href );
			if ( $pid && 'product' === get_post_type( $pid ) && ! in_array( $pid, $out['products'], true ) ) {
				$out['products'][] = $pid;
			}
		}
	}

	$html = '';
	foreach ( $root->childNodes as $n ) {
		$html .= $doc->saveHTML( $n );
	}
	$out['html'] = $html;
	return $out;
}

/**
 * Up to $limit other posts: same category first, then the newest.
 */
function promedix_related_posts( $post_id, $limit = 3 ) {
	$cats = wp_get_post_categories( $post_id );
	$ids  = get_posts( array(
		'post_type'      => 'post',
		'posts_per_page' => $limit,
		'post__not_in'   => array( $post_id ),
		'category__in'   => $cats,
		'fields'         => 'ids',
	) );
	if ( count( $ids ) < $limit ) {
		$ids = array_merge( $ids, get_posts( array(
			'post_type'      => 'post',
			'posts_per_page' => $limit - count( $ids ),
			'post__not_in'   => array_merge( array( $post_id ), $ids ),
			'fields'         => 'ids',
		) ) );
	}
	return $ids;
}

/**
 * Small post card (used for related articles and the blog index).
 */
function promedix_post_card( $id ) {
	$cat   = get_the_category( $id );
	$label = $cat ? $cat[0]->name : __( 'Блог', 'promedix' );
	$img   = get_the_post_thumbnail( $id, 'medium_large', array( 'loading' => 'lazy', 'alt' => '' ) );
	$mins  = promedix_reading_minutes( get_post_field( 'post_content', $id ) );
	return '<article class="pmx-pcard">'
		. '<a class="pmx-pcard__img" href="' . esc_url( get_permalink( $id ) ) . '" tabindex="-1" aria-hidden="true">' . $img . '</a>'
		. '<div class="pmx-pcard__body"><p class="pmx-eyebrow">' . esc_html( $label ) . '</p>'
		. '<h3 class="pmx-pcard__t"><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a></h3>'
		/* translators: %d: minutes */
		. '<p class="pmx-pcard__meta">' . esc_html( sprintf( __( '%d хв читання', 'promedix' ), $mins ) ) . '</p></div></article>';
}

add_shortcode( 'promedix_article', function () {
	$post = get_post();
	if ( ! $post || 'post' !== $post->post_type ) {
		return '';
	}
	$id      = $post->ID;
	$content = apply_filters( 'the_content', $post->post_content );
	$a       = promedix_article_prepare( $content );
	$mins    = promedix_reading_minutes( $content );
	$cat     = get_the_category( $id );
	$cat     = $cat ? $cat[0] : null;
	$blog_id = (int) get_option( 'page_for_posts' );
	$blog    = $blog_id ? get_permalink( promedix_wpml_id( $blog_id, 'page' ) ) : home_url( '/blog/' );
	$b2b     = function_exists( 'promedix_b2b_url' ) ? promedix_b2b_url() : home_url( '/dlia-zakladiv/' );
	$c       = promedix_contacts();
	$date    = get_the_date( 'j F Y', $id );
	$upd     = get_the_modified_date( 'U', $id ) - get_the_date( 'U', $id ) > DAY_IN_SECONDS ? get_the_modified_date( 'j F Y', $id ) : '';

	// Header band.
	$h  = '<header class="pmx-ahead"><div class="pmx-container pmx-ahead__in"><div class="pmx-ahead__text">';
	$h .= '<nav class="pmx-crumbs" aria-label="' . esc_attr__( 'Хлібні крихти', 'promedix' ) . '"><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Головна', 'promedix' ) . '</a><span aria-hidden="true">/</span><a href="' . esc_url( $blog ) . '">' . esc_html__( 'Блог', 'promedix' ) . '</a>';
	if ( $cat ) {
		$h .= '<span aria-hidden="true">/</span><a href="' . esc_url( get_category_link( $cat ) ) . '">' . esc_html( $cat->name ) . '</a>';
	}
	$h .= '</nav>';
	$h .= '<p class="pmx-eyebrow">' . esc_html__( 'Експертні матеріали ProMedix', 'promedix' ) . '</p>';
	$h .= '<h1 class="pmx-ahead__title">' . esc_html( get_the_title( $id ) ) . '</h1>';
	$h .= '<ul class="pmx-ahead__meta">'
		. '<li>' . promedix_ui_icon( 'user', 18 ) . esc_html__( 'Редакція ProMedix', 'promedix' ) . '</li>'
		. '<li><time datetime="' . esc_attr( get_the_date( 'c', $id ) ) . '">' . esc_html( $date ) . '</time></li>'
		/* translators: %d: minutes */
		. '<li>' . esc_html( sprintf( __( '%d хв читання', 'promedix' ), $mins ) ) . '</li>'
		. ( $upd ? '<li>' . esc_html__( 'Оновлено', 'promedix' ) . ' ' . esc_html( $upd ) . '</li>' : '' )
		. '</ul></div>';
	if ( has_post_thumbnail( $id ) ) {
		$h .= '<figure class="pmx-ahead__img">' . get_the_post_thumbnail( $id, 'large', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'alt' => esc_attr( get_the_title( $id ) ) ) ) . '</figure>';
	}
	$h .= '</div></header>';

	// Body: contents + B2B card | article.
	$h .= '<div class="pmx-container pmx-abody">';
	$h .= '<aside class="pmx-aside"><div class="pmx-aside__in">';
	if ( count( $a['toc'] ) > 2 ) {
		$h .= '<details class="pmx-toc" open><summary>' . esc_html__( 'Зміст статті', 'promedix' ) . '</summary><ol>';
		foreach ( $a['toc'] as $t ) {
			$h .= '<li><a href="#' . esc_attr( $t[0] ) . '">' . esc_html( $t[1] ) . '</a></li>';
		}
		$h .= '</ol></details>';
	}
	$h .= '<div class="pmx-aside__b2b"><p class="pmx-eyebrow">' . esc_html__( 'Для закладів', 'promedix' ) . '</p>'
		. '<p class="pmx-aside__t">' . esc_html__( 'Взуття для всієї команди за ціною для закладу', 'promedix' ) . '</p>'
		. '<a class="pmx-btn" href="' . esc_url( $b2b ) . '#pmx-form">' . esc_html__( 'Отримати пропозицію', 'promedix' ) . '</a>'
		. '<a class="pmx-aside__tel" href="tel:' . esc_attr( $c['phone_wholesale_href'] ) . '">' . promedix_ui_icon( 'phone', 18 ) . esc_html( $c['phone_wholesale'] ) . '</a></div>';
	$h .= '</div></aside>';
	$h .= '<article class="pmx-article pmx-prose">' . $a['html'] . '</article>';
	$h .= '</div>';

	// Models from the article.
	if ( $a['products'] && function_exists( 'wc_get_product' ) ) {
		$ids = array_slice( $a['products'], 0, 4 );
		$h  .= '<section class="pmx-container pmx-ablock" aria-labelledby="pmx-a-models"><div class="pmx-ablock__head"><h2 id="pmx-a-models">' . esc_html__( 'Моделі зі статті', 'promedix' ) . '</h2>'
			. '<a class="pmx-link-arrow" href="' . esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' ) ) . '">' . esc_html__( 'Весь каталог', 'promedix' ) . '</a></div>'
			. do_shortcode( '[products ids="' . esc_attr( implode( ',', $ids ) ) . '" columns="4" orderby="post__in"]' ) . '</section>';
	}

	// B2B band.
	$h .= '<section class="pmx-container pmx-ablock"><div class="pmx-acta"><div class="pmx-acta__text">'
		. '<p class="pmx-eyebrow">' . esc_html__( 'Клініки, аптеки, лабораторії, салони', 'promedix' ) . '</p>'
		. '<h2>' . esc_html__( 'Оснастимо вашу команду професійним взуттям', 'promedix' ) . '</h2>'
		. '<p>' . esc_html__( 'Підберемо моделі під кожну посаду, зберемо розміри персоналу й назвемо ціну для вашого закладу.', 'promedix' ) . '</p>'
		. '<div class="pmx-acta__btns"><a class="pmx-btn pmx-btn--light" href="' . esc_url( $b2b ) . '#pmx-form">' . esc_html__( 'Отримати пропозицію', 'promedix' ) . '</a>'
		. '<a class="pmx-acta__tel" href="tel:' . esc_attr( $c['phone_wholesale_href'] ) . '">' . promedix_ui_icon( 'phone', 18 ) . esc_html( $c['phone_wholesale'] ) . '</a></div></div>'
		. '<ul class="pmx-acta__list">'
		. '<li>' . promedix_ui_icon( 'check', 20 ) . esc_html__( 'Шкіряні сабо виробництва Італії', 'promedix' ) . '</li>'
		. '<li>' . promedix_ui_icon( 'check', 20 ) . esc_html__( 'Різні моделі й розміри в одному замовленні', 'promedix' ) . '</li>'
		. '<li>' . promedix_ui_icon( 'check', 20 ) . esc_html__( 'Ціна для закладу за запитом', 'promedix' ) . '</li>'
		. '<li>' . promedix_ui_icon( 'check', 20 ) . esc_html__( 'Доставка Новою поштою по Україні', 'promedix' ) . '</li>'
		. '<li>' . promedix_ui_icon( 'check', 20 ) . esc_html__( 'Обмін розміру протягом 14 днів', 'promedix' ) . '</li>'
		. '</ul></div></section>';

	// Related articles.
	$rel = promedix_related_posts( $id, 3 );
	if ( $rel ) {
		$h .= '<section class="pmx-container pmx-ablock" aria-labelledby="pmx-a-rel"><div class="pmx-ablock__head"><h2 id="pmx-a-rel">' . esc_html__( 'Читайте також', 'promedix' ) . '</h2>'
			. '<a class="pmx-link-arrow" href="' . esc_url( $blog ) . '">' . esc_html__( 'Усі статті', 'promedix' ) . '</a></div><div class="pmx-pgrid">';
		foreach ( $rel as $r ) {
			$h .= promedix_post_card( $r );
		}
		$h .= '</div></section>';
	}

	// FAQPage schema from the accordion.
	if ( $a['faq'] ) {
		$items = array();
		foreach ( $a['faq'] as $f ) {
			$items[] = array(
				'@type'          => 'Question',
				'name'           => $f[0],
				'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $f[1] ) ),
			);
		}
		$h .= '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $items ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>';
	}

	return $h;
} );

/**
 * Blog index and category archives: the same cards as "Читайте також".
 */
add_shortcode( 'promedix_blog', function () {
	global $wp_query;
	$h = '';
	if ( have_posts() ) {
		$h .= '<div class="pmx-pgrid pmx-pgrid--index">';
		while ( have_posts() ) {
			the_post();
			$h .= promedix_post_card( get_the_ID() );
		}
		$h .= '</div>';
		wp_reset_postdata();
		$h .= '<nav class="pmx-pagination">' . paginate_links( array( 'total' => $wp_query->max_num_pages, 'prev_text' => '←', 'next_text' => '→' ) ) . '</nav>';
	} else {
		$h .= '<p>' . esc_html__( 'Статей поки немає.', 'promedix' ) . '</p>';
	}
	return $h;
} );

/**
 * Home page: three latest articles.
 */
add_shortcode( 'promedix_blog_latest', function () {
	$ids = get_posts( array( 'post_type' => 'post', 'posts_per_page' => 3, 'fields' => 'ids' ) );
	if ( ! $ids ) {
		return '';
	}
	$blog_id = (int) get_option( 'page_for_posts' );
	$blog    = $blog_id ? get_permalink( promedix_wpml_id( $blog_id, 'page' ) ) : home_url( '/blog/' );
	$h       = '<section class="pmx-section pmx-blog-latest" aria-labelledby="pmx-bl-t"><div class="pmx-container"><div class="pmx-ablock__head"><div><p class="pmx-eyebrow">' . esc_html__( 'Блог ProMedix', 'promedix' ) . '</p><h2 id="pmx-bl-t">' . esc_html__( 'Корисні статті', 'promedix' ) . '</h2></div>'
		. '<a href="' . esc_url( $blog ) . '">' . esc_html__( 'Усі статті', 'promedix' ) . '</a></div><div class="pmx-pgrid">';
	foreach ( $ids as $id ) {
		$h .= promedix_post_card( $id );
	}
	return $h . '</div></div></section>';
} );
