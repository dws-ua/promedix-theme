<?php
/**
 * "Купити в один клік": name + phone in a dialog, creates a WooCommerce order
 * (status on-hold, so the shop gets the usual "New order" email) with the chosen size.
 *
 * @package promedix
 */

defined( 'ABSPATH' ) || exit;

/* Button under "Додати в кошик". */
add_action( 'woocommerce_after_add_to_cart_button', function () {
	if ( ! is_product() ) {
		return;
	}
	echo '<button type="button" class="pmx-btn pmx-btn--secondary pmx-oneclick" data-pmx-oneclick>'
		. '<svg class="pmx-ico" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 2 4 14h7l-1 8 9-12h-7z"/></svg>'
		. esc_html__( 'Купити в один клік', 'promedix' ) . '</button>'
		. '<p class="pmx-oneclick__need" role="alert" hidden>' . esc_html__( 'Спершу оберіть розмір.', 'promedix' ) . '</p>';
} );

/* The dialog. */
add_action( 'wp_footer', function () {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}
	$c = promedix_contacts();
	echo '<dialog class="pmx-dialog pmx-dialog--oneclick" id="pmx-oneclick-dialog" aria-labelledby="pmx-oneclick-t">'
		. '<div class="pmx-dialog__head"><h2 id="pmx-oneclick-t">' . esc_html__( 'Купити в один клік', 'promedix' ) . '</h2><form method="dialog"><button class="pmx-icon-btn" aria-label="' . esc_attr__( 'Закрити', 'promedix' ) . '"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button></form></div>'
		. '<div class="pmx-dialog__in">'
		. '<form class="pmx-oneclick-form" data-pmx-oneclick-form action="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" method="post" novalidate>'
		. '<p class="pmx-oneclick-form__what" data-pmx-oneclick-what></p>'
		. '<p class="pmx-muted">' . esc_html__( 'Залиште ім’я і телефон: менеджер зателефонує, уточнить доставку й оплату.', 'promedix' ) . '</p>'
		. '<p class="pmx-field"><label for="pmx-oc-name">' . esc_html__( 'Ім’я', 'promedix' ) . '</label><input id="pmx-oc-name" name="name" type="text" autocomplete="name" maxlength="80"></p>'
		. '<p class="pmx-field"><label for="pmx-oc-phone">' . esc_html__( 'Телефон', 'promedix' ) . ' <span aria-hidden="true">*</span></label><input id="pmx-oc-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" required placeholder="+380 __ ___ __ __" maxlength="20"></p>'
		. '<div class="pmx-oc-hp" aria-hidden="true" hidden><input name="pmx_hp_x" type="text" tabindex="-1" autocomplete="new-password" value=""></div>'
		. '<input type="hidden" name="action" value="pmx_oneclick"><input type="hidden" name="nonce" value="' . esc_attr( wp_create_nonce( 'pmx_oneclick' ) ) . '">'
		. '<input type="hidden" name="product_id" value=""><input type="hidden" name="variation_id" value=""><input type="hidden" name="quantity" value="1">'
		. '<p class="pmx-oneclick-form__err" role="alert" hidden></p>'
		. '<button type="submit" class="pmx-btn pmx-oneclick-form__go">' . esc_html__( 'Замовити', 'promedix' ) . '</button>'
		. '<p class="pmx-oneclick-form__or">' . esc_html__( 'Або зателефонуйте:', 'promedix' ) . ' <a href="tel:' . esc_attr( $c['phone_retail_href'] ) . '">' . esc_html( $c['phone_retail'] ) . '</a></p>'
		. '</form>'
		. '<div class="pmx-oneclick-done" data-pmx-oneclick-done hidden role="status"></div>'
		. '</div></dialog>';
}, 20 );

/* AJAX: create the order. */
function promedix_oneclick_handle() {
	$fail = function ( $msg, $code = 400 ) {
		wp_send_json_error( array( 'message' => $msg ), $code );
	};
	if ( ! function_exists( 'wc_create_order' ) ) {
		$fail( __( 'Магазин тимчасово недоступний.', 'promedix' ), 500 );
	}
	if ( ! check_ajax_referer( 'pmx_oneclick', 'nonce', false ) ) {
		$fail( __( 'Сторінка застаріла. Оновіть її і спробуйте ще раз або зателефонуйте нам.', 'promedix' ), 403 );
	}
	if ( ! empty( $_POST['pmx_hp_x'] ) ) { // Honeypot (hidden, not autofilled).
		$fail( __( 'Не вдалося надіслати.', 'promedix' ) );
	}
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'pmx_oc_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= 5 ) {
		$fail( __( 'Забагато спроб. Зателефонуйте нам, будь ласка.', 'promedix' ), 429 );
	}
	set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );

	$name   = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$phone  = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
	$digits = preg_replace( '/\D+/', '', $phone );
	if ( strlen( $digits ) < 10 || strlen( $digits ) > 13 ) {
		$fail( __( 'Вкажіть номер телефону, наприклад +380 63 100 86 86.', 'promedix' ) );
	}
	$pid = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	$vid = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
	$qty = isset( $_POST['quantity'] ) ? max( 1, min( 50, absint( $_POST['quantity'] ) ) ) : 1;

	$product = wc_get_product( $vid ? $vid : $pid );
	if ( ! $product || ( $vid && $product->get_parent_id() !== $pid ) ) {
		$fail( __( 'Товар не знайдено.', 'promedix' ) );
	}
	if ( $product->is_type( 'variable' ) ) {
		$fail( __( 'Спершу оберіть розмір.', 'promedix' ) );
	}
	if ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		$fail( __( 'Цього розміру зараз немає в наявності.', 'promedix' ) );
	}

	try {
		$order = wc_create_order( array( 'created_via' => 'promedix-oneclick' ) );
		$order->add_product( $product, $qty );
		$order->set_billing_first_name( $name );
		$order->set_billing_phone( $phone );
		$order->set_billing_country( 'UA' );
		$order->set_customer_ip_address( $ip );
		$order->calculate_totals();
		$order->add_order_note( __( 'Замовлення «Купити в один клік»: зателефонувати клієнту, уточнити доставку й оплату.', 'promedix' ) );
		$order->set_status( 'on-hold' );
		$order->save();
	} catch ( Exception $e ) {
		$fail( __( 'Не вдалося оформити. Зателефонуйте нам, будь ласка.', 'promedix' ), 500 );
	}

	promedix_oneclick_send_to_crm( $order );
	promedix_keycrm_check_sent( $order->get_id() );

	wp_send_json_success( array(
		'message' => sprintf( __( 'Дякуємо! Замовлення №%s прийнято. Ми зателефонуємо вам найближчим часом.', 'promedix' ), $order->get_order_number() ),
	) );
}
add_action( 'wp_ajax_pmx_oneclick', 'promedix_oneclick_handle' );

/*
 * KeyCRM: the "WooCommerce Keycrm.app" plugin sends orders on
 * woocommerce_checkout_order_processed, which only the checkout fires.
 * Call the plugin's own handler for one-click orders. The whole action is not
 * fired, so other listeners (analytics) don't see a fake checkout.
 * A CRM failure never breaks the customer's response: the order is already saved.
 */
function promedix_oneclick_send_to_crm( $order ) {
	global $wp_filter;
	if ( ! class_exists( 'WC_Keycrm_Base' ) || empty( $wp_filter['woocommerce_checkout_order_processed'] ) ) {
		return;
	}
	foreach ( $wp_filter['woocommerce_checkout_order_processed']->callbacks as $callbacks ) {
		foreach ( $callbacks as $cb ) {
			$f = $cb['function'];
			if ( is_array( $f ) && $f[0] instanceof WC_Keycrm_Base && method_exists( $f[0], 'keycrm_process_order' ) ) {
				ob_start(); // The plugin emits PHP notices for empty address fields.
				try {
					$f[0]->keycrm_process_order( $order->get_id() );
				} catch ( Throwable $e ) {
					$order->add_order_note( 'KeyCRM: ' . $e->getMessage() );
				}
				ob_end_clean();
				return;
			}
		}
	}
}
add_action( 'wp_ajax_nopriv_pmx_oneclick', 'promedix_oneclick_handle' );

/*
 * Alert when an order did not reach KeyCRM (e.g. KeyCRM stopped accepting the
 * API key). The plugin marks a sent order with _keycrm_order_id; if that is
 * missing right after the send, add an order note and email the shop once.
 * Runs after the plugin (priority 10) for checkout orders, and directly after
 * promedix_oneclick_send_to_crm() for one-click orders.
 */
function promedix_keycrm_check_sent( $order_id ) {
	if ( ! class_exists( 'WC_Keycrm_Base' ) || ! function_exists( 'wc_get_order' ) ) {
		return;
	}
	$order = wc_get_order( $order_id );
	if ( ! $order || $order->get_meta( '_keycrm_order_id' ) || $order->get_meta( '_pmx_keycrm_alerted' ) ) {
		return;
	}
	$order->update_meta_data( '_pmx_keycrm_alerted', time() );
	$order->add_order_note( __( 'Замовлення не передано в KeyCRM. Перевірте API-ключ у WooCommerce → Налаштування → Інтеграція → KeyCRM, потім там само в полі вивантаження замовлень вкажіть цей номер, щоб надіслати його повторно.', 'promedix' ) );
	$order->save();

	$settings = get_option( 'woocommerce_new_order_settings' );
	$to       = ( is_array( $settings ) && ! empty( $settings['recipient'] ) ) ? $settings['recipient'] : get_option( 'admin_email' );
	$subject  = sprintf( __( '[%1$s] Замовлення №%2$s не потрапило в KeyCRM', 'promedix' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $order->get_order_number() );
	$body     = sprintf(
		/* translators: 1: order number, 2: order admin URL */
		__( "Замовлення №%1\$s створено на сайті, але KeyCRM його не прийняв.\n\nНайчастіша причина: KeyCRM не приймає API-ключ. Скопіюйте ключ у KeyCRM (Налаштування → Загальні → API-ключ) і вставте у WooCommerce → Налаштування → Інтеграція → KeyCRM.\n\nПодробиці: WooCommerce → Стан → Журнали, файл keycrm-….\n\nЗамовлення: %2\$s", 'promedix' ),
		$order->get_order_number(),
		$order->get_edit_order_url()
	);
	wp_mail( $to, $subject, $body );
}
add_action( 'woocommerce_checkout_order_processed', function ( $order_id ) {
	promedix_keycrm_check_sent( $order_id );
}, 20, 1 );
