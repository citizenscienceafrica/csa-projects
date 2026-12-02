<?php
/**
 * Interface language: English, French, Kiswahili, Ikirundi.
 *
 * The choice travels in the URL (?csap_lang=fr), so a page cache keeps one copy per language.
 * It changes the plugin's own text only; page titles, menus and the rest of the site follow the site language.
 */

defined( 'ABSPATH' ) || exit;

function csap_languages() {
	return array(
		'en' => array( 'label' => 'English', 'locale' => 'en_GB' ),
		'fr' => array( 'label' => 'Français', 'locale' => 'fr_FR' ),
		'sw' => array( 'label' => 'Kiswahili', 'locale' => 'sw' ),
		'rn' => array( 'label' => 'Ikirundi', 'locale' => 'rn_BI' ),
	);
}

/**
 * Two-letter code of the current interface language.
 */
function csap_current_lang() {
	static $lang = null;
	if ( null !== $lang ) {
		return $lang;
	}
	$langs = csap_languages();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['csap_lang'] ) ) {
		$q = sanitize_key( wp_unslash( $_GET['csap_lang'] ) );
		if ( isset( $langs[ $q ] ) ) {
			$lang = $q;
			return $lang;
		}
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( isset( $_POST['csap_lang'] ) ) {
		$q = sanitize_key( wp_unslash( $_POST['csap_lang'] ) );
		if ( isset( $langs[ $q ] ) ) {
			$lang = $q;
			return $lang;
		}
	}
	$locale = ( is_admin() && function_exists( 'get_user_locale' ) ) ? get_user_locale() : get_locale();
	$lang   = csap_lang_from_locale( $locale );
	return $lang;
}

function csap_lang_from_locale( $locale ) {
	$locale = strtolower( (string) $locale );
	if ( 0 === strpos( $locale, 'fr' ) ) {
		return 'fr';
	}
	if ( 0 === strpos( $locale, 'sw' ) ) {
		return 'sw';
	}
	if ( 0 === strpos( $locale, 'rn' ) || 0 === strpos( $locale, 'run' ) ) {
		return 'rn';
	}
	return 'en';
}

/**
 * Load the plugin's translation for the chosen language.
 */
function csap_load_textdomain() {
	$langs = csap_languages();
	$lang  = csap_current_lang();
	unload_textdomain( 'csa-projects' );
	if ( 'en' === $lang ) {
		return;
	}
	$mo = CSAP_DIR . 'languages/csa-projects-' . $langs[ $lang ]['locale'] . '.mo';
	if ( is_readable( $mo ) ) {
		load_textdomain( 'csa-projects', $mo );
	}
}
add_action( 'init', 'csap_load_textdomain', 1 );

/**
 * Add the language parameter to a URL when a language was chosen explicitly.
 */
function csap_lang_url( $url ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['csap_lang'] ) || isset( $_POST['csap_lang'] ) ) {
		return add_query_arg( 'csap_lang', csap_current_lang(), $url );
	}
	return $url;
}

/**
 * Language switcher. Printed once per page, above the first plugin block, or where [csap_language] is placed.
 */
function csap_language_switcher( $force = false ) {
	static $printed = false;
	if ( $printed && ! $force ) {
		return '';
	}
	$printed = true;
	csap_enqueue_front();
	$current = csap_current_lang();
	$base    = remove_query_arg( array( 'csap_lang', 'pg' ) );
	$out     = '<nav class="csap-lang" aria-label="' . esc_attr__( 'Language', 'csa-projects' ) . '">';
	foreach ( csap_languages() as $code => $info ) {
		$url = add_query_arg( 'csap_lang', $code, $base );
		if ( $code === $current ) {
			$out .= '<span class="csap-lang__item is-current" lang="' . esc_attr( $code ) . '" aria-current="true">' . esc_html( $info['label'] ) . '</span>';
		} else {
			$out .= '<a class="csap-lang__item" lang="' . esc_attr( $code ) . '" hreflang="' . esc_attr( $code ) . '" data-csap-lang="' . esc_attr( $code ) . '" href="' . esc_url( $url ) . '">' . esc_html( $info['label'] ) . '</a>';
		}
	}
	$out .= '</nav>';
	return $out;
}

add_shortcode(
	'csap_language',
	function () {
		return csap_language_switcher( true );
	}
);
