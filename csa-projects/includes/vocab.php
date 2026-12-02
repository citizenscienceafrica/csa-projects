<?php
/**
 * Controlled vocabularies. Keys are stored; labels are translated at display time.
 */

defined( 'ABSPATH' ) || exit;

function csap_vocab_status() {
	return array(
		'active'              => __( 'Active', 'csa-projects' ),
		'periodically_active' => __( 'Periodically active', 'csa-projects' ),
		'not_started'         => __( 'Not yet started', 'csa-projects' ),
		'on_hold'             => __( 'On hold', 'csa-projects' ),
		'completed'           => __( 'Completed', 'csa-projects' ),
		'abandoned'           => __( 'Abandoned', 'csa-projects' ),
	);
}

function csap_vocab_scale() {
	return array(
		'global'         => __( 'Global (anyone can take part)', 'csa-projects' ),
		'continental'    => __( 'Continental or multi-country', 'csa-projects' ),
		'national'       => __( 'National', 'csa-projects' ),
		'regional'       => __( 'Regional or provincial', 'csa-projects' ),
		'city'           => __( 'City or town', 'csa-projects' ),
		'local'          => __( 'Local (neighbourhood, village, site)', 'csa-projects' ),
	);
}

function csap_vocab_difficulty() {
	return array(
		'easy'   => __( 'Easy', 'csa-projects' ),
		'medium' => __( 'Medium', 'csa-projects' ),
		'hard'   => __( 'Hard', 'csa-projects' ),
	);
}

function csap_vocab_topic() {
	return array(
		'water'                => __( 'Water', 'csa-projects' ),
		'biodiversity'         => __( 'Biodiversity and wildlife', 'csa-projects' ),
		'ecology_environment'  => __( 'Ecology and environment', 'csa-projects' ),
		'agriculture_food'     => __( 'Agriculture and food', 'csa-projects' ),
		'air_quality'          => __( 'Air quality', 'csa-projects' ),
		'climate_weather'      => __( 'Climate and weather', 'csa-projects' ),
		'waste_pollution'      => __( 'Waste and pollution', 'csa-projects' ),
		'marine_coastal'       => __( 'Oceans and coasts', 'csa-projects' ),
		'health'               => __( 'Health', 'csa-projects' ),
		'geography_mapping'    => __( 'Geography and mapping', 'csa-projects' ),
		'urban'                => __( 'Cities and transport', 'csa-projects' ),
		'energy'               => __( 'Energy', 'csa-projects' ),
		'astronomy_space'      => __( 'Astronomy and space', 'csa-projects' ),
		'culture_history'      => __( 'Culture, history and language', 'csa-projects' ),
		'social_sciences'      => __( 'Society and economy', 'csa-projects' ),
		'technology'           => __( 'Technology and computing', 'csa-projects' ),
		'education'            => __( 'Education', 'csa-projects' ),
		'other'                => __( 'Other', 'csa-projects' ),
	);
}

function csap_vocab_task() {
	return array(
		'observation'      => __( 'Observing and recording', 'csa-projects' ),
		'measurement'      => __( 'Measuring', 'csa-projects' ),
		'sample_collection'=> __( 'Collecting samples', 'csa-projects' ),
		'sample_analysis'  => __( 'Analysing samples', 'csa-projects' ),
		'photos'           => __( 'Taking photos or recordings', 'csa-projects' ),
		'classification'   => __( 'Classifying or identifying', 'csa-projects' ),
		'transcription'    => __( 'Transcribing or annotating', 'csa-projects' ),
		'data_analysis'    => __( 'Analysing data', 'csa-projects' ),
		'mapping'          => __( 'Mapping', 'csa-projects' ),
		'surveys'          => __( 'Surveys and interviews', 'csa-projects' ),
		'design'           => __( 'Designing the project or solutions', 'csa-projects' ),
		'outreach'         => __( 'Outreach and sharing results', 'csa-projects' ),
		'other'            => __( 'Other', 'csa-projects' ),
	);
}

function csap_vocab_tech() {
	return array(
		'none'        => __( 'No phone or computer needed', 'csa-projects' ),
		'basic_phone' => __( 'Basic phone (SMS, USSD or calls)', 'csa-projects' ),
		'smartphone'  => __( 'Smartphone', 'csa-projects' ),
		'computer'    => __( 'Computer', 'csa-projects' ),
		'offline'     => __( 'Works offline', 'csa-projects' ),
	);
}

function csap_vocab_africa_led() {
	return array(
		'yes'     => __( 'Led from Africa', 'csa-projects' ),
		'no'      => __( 'Led from outside Africa', 'csa-projects' ),
		'unknown' => __( 'Not known', 'csa-projects' ),
	);
}

/**
 * Participation languages, shown by their own names (endonyms), so they need no translation.
 */
function csap_vocab_language() {
	return array(
		'en'  => 'English',
		'fr'  => 'Français',
		'pt'  => 'Português',
		'ar'  => 'العربية (Arabic)',
		'sw'  => 'Kiswahili',
		'rn'  => 'Ikirundi',
		'rw'  => 'Ikinyarwanda',
		'am'  => 'አማርኛ (Amharic)',
		'om'  => 'Afaan Oromoo',
		'ti'  => 'ትግርኛ (Tigrinya)',
		'so'  => 'Soomaali',
		'ha'  => 'Hausa',
		'yo'  => 'Yorùbá',
		'ig'  => 'Igbo',
		'ff'  => 'Fulfulde',
		'wo'  => 'Wolof',
		'bm'  => 'Bamanankan',
		'ak'  => 'Akan (Twi)',
		'ee'  => 'Eʋegbe (Ewe)',
		'ln'  => 'Lingála',
		'kg'  => 'Kikongo',
		'lu'  => 'Tshiluba',
		'sg'  => 'Sängö',
		'lg'  => 'Luganda',
		'luo' => 'Dholuo',
		'ki'  => 'Gĩkũyũ',
		'ny'  => 'Chichewa',
		'sn'  => 'chiShona',
		'bem' => 'Ichibemba',
		'mg'  => 'Malagasy',
		'zu'  => 'isiZulu',
		'xh'  => 'isiXhosa',
		'af'  => 'Afrikaans',
		'st'  => 'Sesotho',
		'tn'  => 'Setswana',
		'zgh' => 'ⵜⴰⵎⴰⵣⵉⵖⵜ (Tamazight)',
		'sgn' => __( 'Sign language', 'csa-projects' ),
	);
}

/**
 * The 54 African countries, with names in the four interface languages.
 */
function csap_african_countries_raw() {
		return array(
			'DZ' => array( 'en' => 'Algeria', 'fr' => 'Algérie', 'sw' => 'Aljeria', 'rn' => 'Alijeriya' ),
			'AO' => array( 'en' => 'Angola', 'fr' => 'Angola', 'sw' => 'Angola', 'rn' => 'Angola' ),
			'BJ' => array( 'en' => 'Benin', 'fr' => 'Bénin', 'sw' => 'Benin', 'rn' => 'Bene' ),
			'BW' => array( 'en' => 'Botswana', 'fr' => 'Botswana', 'sw' => 'Botswana', 'rn' => 'Botswana' ),
			'BF' => array( 'en' => 'Burkina Faso', 'fr' => 'Burkina Faso', 'sw' => 'Bukinafaso', 'rn' => 'Burukina Faso' ),
			'BI' => array( 'en' => 'Burundi', 'fr' => 'Burundi', 'sw' => 'Burundi', 'rn' => 'Uburundi' ),
			'CV' => array( 'en' => 'Cabo Verde', 'fr' => 'Cap-Vert', 'sw' => 'Cape Verde', 'rn' => 'Ibirwa bya Kapuveri' ),
			'CM' => array( 'en' => 'Cameroon', 'fr' => 'Cameroun', 'sw' => 'Kameruni', 'rn' => 'Kameruni' ),
			'CF' => array( 'en' => 'Central African Republic', 'fr' => 'République centrafricaine', 'sw' => 'Jamhuri ya Afrika ya Kati', 'rn' => 'Repubulika ya Santarafurika' ),
			'TD' => array( 'en' => 'Chad', 'fr' => 'Tchad', 'sw' => 'Chad', 'rn' => 'Cadi' ),
			'KM' => array( 'en' => 'Comoros', 'fr' => 'Comores', 'sw' => 'Komoro', 'rn' => 'Izinga rya Komore' ),
			'CG' => array( 'en' => 'Republic of the Congo', 'fr' => 'Congo-Brazzaville', 'sw' => 'Kongo - Brazzaville', 'rn' => 'Kongo-Brazzaville' ),
			'CD' => array( 'en' => 'DR Congo', 'fr' => 'Congo-Kinshasa', 'sw' => 'Jamhuri ya Kidemokrasia ya Kongo', 'rn' => 'Repubulika Iharanira Demokarasi ya Kongo' ),
			'CI' => array( 'en' => 'Côte d’Ivoire', 'fr' => 'Côte d’Ivoire', 'sw' => 'Cote d’Ivoire', 'rn' => 'Kotedivuware' ),
			'DJ' => array( 'en' => 'Djibouti', 'fr' => 'Djibouti', 'sw' => 'Jibuti', 'rn' => 'Jibuti' ),
			'EG' => array( 'en' => 'Egypt', 'fr' => 'Égypte', 'sw' => 'Misri', 'rn' => 'Misiri' ),
			'GQ' => array( 'en' => 'Equatorial Guinea', 'fr' => 'Guinée équatoriale', 'sw' => 'Guinea ya Ikweta', 'rn' => 'Gineya Ekwatoriyali' ),
			'ER' => array( 'en' => 'Eritrea', 'fr' => 'Érythrée', 'sw' => 'Eritrea', 'rn' => 'Elitereya' ),
			'SZ' => array( 'en' => 'Eswatini', 'fr' => 'Eswatini', 'sw' => 'Eswatini', 'rn' => 'Suwazilandi' ),
			'ET' => array( 'en' => 'Ethiopia', 'fr' => 'Éthiopie', 'sw' => 'Ethiopia', 'rn' => 'Etiyopiya' ),
			'GA' => array( 'en' => 'Gabon', 'fr' => 'Gabon', 'sw' => 'Gabon', 'rn' => 'Gabo' ),
			'GM' => array( 'en' => 'Gambia', 'fr' => 'Gambie', 'sw' => 'Gambia', 'rn' => 'Gambiya' ),
			'GH' => array( 'en' => 'Ghana', 'fr' => 'Ghana', 'sw' => 'Ghana', 'rn' => 'Gana' ),
			'GN' => array( 'en' => 'Guinea', 'fr' => 'Guinée', 'sw' => 'Gine', 'rn' => 'Guneya' ),
			'GW' => array( 'en' => 'Guinea-Bissau', 'fr' => 'Guinée-Bissau', 'sw' => 'Ginebisau', 'rn' => 'Gineya Bisawu' ),
			'KE' => array( 'en' => 'Kenya', 'fr' => 'Kenya', 'sw' => 'Kenya', 'rn' => 'Kenya' ),
			'LS' => array( 'en' => 'Lesotho', 'fr' => 'Lesotho', 'sw' => 'Lesoto', 'rn' => 'Lesoto' ),
			'LR' => array( 'en' => 'Liberia', 'fr' => 'Liberia', 'sw' => 'Liberia', 'rn' => 'Liberiya' ),
			'LY' => array( 'en' => 'Libya', 'fr' => 'Libye', 'sw' => 'Libya', 'rn' => 'Libiya' ),
			'MG' => array( 'en' => 'Madagascar', 'fr' => 'Madagascar', 'sw' => 'Madagaska', 'rn' => 'Madagasikari' ),
			'MW' => array( 'en' => 'Malawi', 'fr' => 'Malawi', 'sw' => 'Malawi', 'rn' => 'Malawi' ),
			'ML' => array( 'en' => 'Mali', 'fr' => 'Mali', 'sw' => 'Mali', 'rn' => 'Mali' ),
			'MR' => array( 'en' => 'Mauritania', 'fr' => 'Mauritanie', 'sw' => 'Moritania', 'rn' => 'Moritaniya' ),
			'MU' => array( 'en' => 'Mauritius', 'fr' => 'Maurice', 'sw' => 'Morisi', 'rn' => 'Izinga rya Morise' ),
			'MA' => array( 'en' => 'Morocco', 'fr' => 'Maroc', 'sw' => 'Morocco', 'rn' => 'Maroke' ),
			'MZ' => array( 'en' => 'Mozambique', 'fr' => 'Mozambique', 'sw' => 'Msumbiji', 'rn' => 'Mozambiki' ),
			'NA' => array( 'en' => 'Namibia', 'fr' => 'Namibie', 'sw' => 'Namibia', 'rn' => 'Namibiya' ),
			'NE' => array( 'en' => 'Niger', 'fr' => 'Niger', 'sw' => 'Niger', 'rn' => 'Nijeri' ),
			'NG' => array( 'en' => 'Nigeria', 'fr' => 'Nigeria', 'sw' => 'Nigeria', 'rn' => 'Nijeriya' ),
			'RW' => array( 'en' => 'Rwanda', 'fr' => 'Rwanda', 'sw' => 'Rwanda', 'rn' => 'Rwanda' ),
			'ST' => array( 'en' => 'São Tomé and Príncipe', 'fr' => 'Sao Tomé-et-Principe', 'sw' => 'Sao Tome na Principe', 'rn' => 'Sawotome na Perensipe' ),
			'SN' => array( 'en' => 'Senegal', 'fr' => 'Sénégal', 'sw' => 'Senegali', 'rn' => 'Senegali' ),
			'SC' => array( 'en' => 'Seychelles', 'fr' => 'Seychelles', 'sw' => 'Ushelisheli', 'rn' => 'Amazinga ya Seyisheli' ),
			'SL' => array( 'en' => 'Sierra Leone', 'fr' => 'Sierra Leone', 'sw' => 'Siera Leoni', 'rn' => 'Siyeralewone' ),
			'SO' => array( 'en' => 'Somalia', 'fr' => 'Somalie', 'sw' => 'Somalia', 'rn' => 'Somaliya' ),
			'ZA' => array( 'en' => 'South Africa', 'fr' => 'Afrique du Sud', 'sw' => 'Afrika Kusini', 'rn' => 'Afurika y’Epfo' ),
			'SS' => array( 'en' => 'South Sudan', 'fr' => 'Soudan du Sud', 'sw' => 'Sudan Kusini', 'rn' => 'Sudani y’Epfo' ),
			'SD' => array( 'en' => 'Sudan', 'fr' => 'Soudan', 'sw' => 'Sudan', 'rn' => 'Sudani' ),
			'TZ' => array( 'en' => 'Tanzania', 'fr' => 'Tanzanie', 'sw' => 'Tanzania', 'rn' => 'Tanzaniya' ),
			'TG' => array( 'en' => 'Togo', 'fr' => 'Togo', 'sw' => 'Togo', 'rn' => 'Togo' ),
			'TN' => array( 'en' => 'Tunisia', 'fr' => 'Tunisie', 'sw' => 'Tunisia', 'rn' => 'Tuniziya' ),
			'UG' => array( 'en' => 'Uganda', 'fr' => 'Ouganda', 'sw' => 'Uganda', 'rn' => 'Ubugande' ),
			'ZM' => array( 'en' => 'Zambia', 'fr' => 'Zambie', 'sw' => 'Zambia', 'rn' => 'Zambiya' ),
			'ZW' => array( 'en' => 'Zimbabwe', 'fr' => 'Zimbabwe', 'sw' => 'Zimbabwe', 'rn' => 'Zimbabwe' ),
		);
}

/**
 * African countries as code => name in the current interface language, sorted by name.
 */
function csap_vocab_country() {
	static $cache = array();
	$lang = csap_current_lang();
	if ( isset( $cache[ $lang ] ) ) {
		return $cache[ $lang ];
	}
	$out = array();
	foreach ( csap_african_countries_raw() as $code => $names ) {
		$out[ $code ] = isset( $names[ $lang ] ) ? $names[ $lang ] : $names['en'];
	}
	if ( function_exists( 'collator_create' ) ) {
		$coll = collator_create( $lang );
		uasort( $out, function ( $a, $b ) use ( $coll ) {
			return collator_compare( $coll, $a, $b );
		} );
	} else {
		uasort( $out, function ( $a, $b ) {
			return strcmp( remove_accents( $a ), remove_accents( $b ) );
		} );
	}
	$cache[ $lang ] = $out;
	return $out;
}

function csap_is_african( $code ) {
	$raw = csap_african_countries_raw();
	return isset( $raw[ strtoupper( (string) $code ) ] );
}

/**
 * Name for any ISO country code: African list first, then PHP intl, then the code itself.
 */
function csap_country_name( $code ) {
	$code = strtoupper( (string) $code );
	$list = csap_vocab_country();
	if ( isset( $list[ $code ] ) ) {
		return $list[ $code ];
	}
	if ( class_exists( 'Locale' ) ) {
		$name = Locale::getDisplayRegion( '-' . $code, csap_current_lang() );
		if ( $name && $name !== $code ) {
			return $name;
		}
	}
	return $code;
}

/**
 * Label for a vocabulary key, or the key itself when unknown.
 */
function csap_label( $vocab, $key ) {
	if ( 'country' === $vocab ) {
		return csap_country_name( $key );
	}
	$fn = 'csap_vocab_' . $vocab;
	if ( ! function_exists( $fn ) ) {
		return $key;
	}
	$list = call_user_func( $fn );
	return isset( $list[ $key ] ) ? $list[ $key ] : $key;
}
