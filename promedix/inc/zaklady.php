<?php
/**
 * "Медичне взуття для закладів" page (/dlia-zakladiv/, template page-dlia-zakladiv).
 * Wholesale/B2B landing for clinics, pharmacies, labs and salons: segments, benefits,
 * steps, models, request form and FAQ (with FAQPage schema). Wholesale prices are never shown.
 * Facts only: leather Italian clogs (not the crocs), anatomic insole, shock-absorbing sole,
 * women's sizes up to 41, men's 501/601 41–46, Nova Poshta, 14-day exchange.
 *
 * @package promedix
 */

defined( 'ABSPATH' ) || exit;

function promedix_zaklady_faq() {
	return array(
		array( 'Як отримати оптову ціну для закладу?', 'Залиште заявку на цій сторінці або телефонуйте +38 066 008 79 47. Ми уточнимо кількість працівників і моделі та назвемо ціну для вашої команди. Гуртові ціни повідомляємо лише за запитом.' ),
		array( 'Чи можна замовити різні моделі та розміри в одному замовленні?', 'Так. Ми збираємо одне замовлення з різних моделей, кольорів і розмірів, щоб кожен працівник отримав свою пару.' ),
		array( 'Як зібрати розміри всього персоналу?', 'Надішліть список працівників із розмірами або довжиною стопи. Ми звіримо його з розмірною сіткою кожної моделі та підкажемо, де краще взяти розмір більше.' ),
		array( 'Які моделі підходять для операційних і лабораторій?', 'Для приміщень з посиленими вимогами до гігієни радимо ProMedix 601 з гладкої шкіри без перфорації: її легко протирати й дезінфікувати. Для відділень, де важлива вентиляція, підійдуть перфоровані ProMedix 707, 708 і 804.' ),
		array( 'Чи є чоловічі моделі?', 'Так, чоловічі сабо ProMedix 501 і 601 у розмірах від 41 до 46.' ),
		array( 'Що робити, якщо розмір не підійшов?', 'Пару можна обміняти протягом 14 днів відповідно до умов обміну та повернення.' ),
		array( 'Як відбувається доставка?', 'Відправляємо Новою поштою по всій Україні. Замовлення для закладу можна отримати однією відправкою.' ),
	);
}

add_shortcode( 'promedix_zaklady', function () {
	$u      = function ( $path ) {
		return esc_url( home_url( $path ) );
	};
	$segs   = array(
		array( 'cross', 'Лікарні та медичні центри', 'Взуття для лікарів, медсестер і молодшого персоналу, які проводять на ногах усю зміну.' ),
		array( 'sparkle', 'Стоматології та приватні клініки', 'Охайний вигляд команди перед пацієнтами і комфорт на прийомах без перерви.' ),
		array( 'box', 'Аптеки та лабораторії', 'Білі шкіряні сабо під дрес-код, які легко доглядати після зміни.' ),
		array( 'scissors', 'Салони краси, SPA та барбершопи', 'Зручне взуття для майстрів, які працюють стоячи, у стилі вашого салону.' ),
	);
	$why    = array(
		array( 'check', 'Натуральна шкіра, Італія', 'Сабо ProMedix виготовлені з натуральної шкіри, верх дихає і довго служить.' ),
		array( 'check', 'Анатомічна устілка', 'Підтримує склепіння стопи й зменшує втому ніг наприкінці зміни.' ),
		array( 'check', 'Протиударна підошва', 'Легкий поліуретан амортизує кожен крок упродовж зміни.' ),
		array( 'users', 'Підбір для всієї команди', 'Різні моделі, кольори й розміри в одному замовленні, жіночі та чоловічі.' ),
		array( 'swap', 'Обмін розміру', 'Якщо розмір не підійшов, пару можна обміняти протягом 14 днів.' ),
		array( 'truck', 'Доставка по Україні', 'Відправляємо замовлення Новою поштою в будь-яке місто.' ),
	);
	$steps  = array(
		array( 'Заявка', 'Розкажіть, скільки людей у команді та де вони працюють.' ),
		array( 'Підбір моделей і розмірів', 'Запропонуємо моделі під ваші умови й допоможемо зібрати розміри кожного працівника.' ),
		array( 'Ціна для закладу', 'Назвемо оптову ціну для вашої кількості та погодимо деталі.' ),
		array( 'Доставка', 'Відправимо замовлення Новою поштою по всій Україні.' ),
	);

	$h = '<div class="pmx-container pmx-teams pmx-zaklady">';

	$h .= '<section class="pmx-block" aria-labelledby="pmx-zk-seg"><h2 id="pmx-zk-seg">Для кого ми працюємо</h2><ul class="pmx-teams__cards">';
	foreach ( $segs as $s ) {
		$h .= '<li class="pmx-card-soft">' . promedix_ui_icon( $s[0], 28 ) . '<h3 class="pmx-h3">' . esc_html( $s[1] ) . '</h3><p>' . esc_html( $s[2] ) . '</p></li>';
	}
	$h .= '</ul></section>';

	$h .= '<section class="pmx-block" aria-labelledby="pmx-zk-why"><h2 id="pmx-zk-why">Чому заклади обирають ProMedix</h2><ul class="pmx-teams__cards pmx-zaklady__why">';
	foreach ( $why as $s ) {
		$h .= '<li class="pmx-card-soft">' . promedix_ui_icon( $s[0], 24 ) . '<h3 class="pmx-h3">' . esc_html( $s[1] ) . '</h3><p>' . esc_html( $s[2] ) . '</p></li>';
	}
	$h .= '</ul></section>';

	$h .= '<section class="pmx-block" aria-labelledby="pmx-zk-steps"><h2 id="pmx-zk-steps">Як замовити взуття для персоналу</h2><ol class="pmx-steps">';
	foreach ( $steps as $i => $s ) {
		$h .= '<li><b class="pmx-steps__n" aria-hidden="true">' . ( $i + 1 ) . '</b><div><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></div></li>';
	}
	$h .= '</ol></section>';

	$h .= '<section class="pmx-block pmx-card-form" id="pmx-form" aria-labelledby="pmx-zk-form"><h2 id="pmx-zk-form">Отримати оптову пропозицію</h2>'
		. '<p>Залиште контакти, і менеджер зв’яжеться з вами. Або телефонуйте <a href="tel:' . esc_attr( promedix_contact( 'phone_wholesale_href' ) ) . '">' . esc_html( promedix_contact( 'phone_wholesale' ) ) . '</a>, пишіть на <a href="mailto:' . esc_attr( promedix_contact( 'email_wholesale' ) ) . '">' . esc_html( promedix_contact( 'email_wholesale' ) ) . '</a>.</p>'
		. do_shortcode( '[promedix_form type="team" cf7="Гуртова заявка ProMedix"]' ) . '</section>';

	if ( function_exists( 'promedix_sabo_cats' ) ) {
		$h .= '<section class="pmx-block" id="pmx-pick" aria-labelledby="pmx-zk-models"><h2 id="pmx-zk-models">Моделі, які найчастіше замовляють заклади</h2>'
			. do_shortcode( '[products limit="8" columns="4" category="' . esc_attr( promedix_sabo_cats() ) . '" orderby="popularity" visibility="visible"]' )
			. '<p class="pmx-more pmx-pick__all"><a class="pmx-btn pmx-btn--secondary" href="' . $u( '/shop/' ) . '">Переглянути весь каталог</a></p></section>';
	}

	$h .= '<section class="pmx-block" aria-labelledby="pmx-zk-faq"><h2 id="pmx-zk-faq">Питання та відповіді</h2><div class="pmx-acc">';
	foreach ( promedix_zaklady_faq() as $f ) {
		$h .= '<details class="pmx-acc__item"><summary><span>' . esc_html( $f[0] ) . '</span></summary><div class="pmx-acc__body"><p>' . esc_html( $f[1] ) . '</p></div></details>';
	}
	$h .= '</div></section></div>';
	return $h;
} );

/* FAQPage structured data for the FAQ above. */
add_action( 'wp_head', function () {
	if ( ! is_page() || 'dlia-zakladiv' !== get_post_field( 'post_name', get_queried_object_id() ) ) {
		return;
	}
	$items = array();
	foreach ( promedix_zaklady_faq() as $f ) {
		$items[] = array(
			'@type'          => 'Question',
			'name'           => $f[0],
			'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $f[1] ),
		);
	}
	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $items ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n"; // phpcs:ignore
}, 20 );
