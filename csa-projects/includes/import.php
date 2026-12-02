<?php
/**
 * One-off seed import from the European Citizen Science Platform (citizenscience.eu).
 *
 * Step 1 fetches https://citizenscience.eu/api/projects/ (or reads an uploaded copy of it),
 * picks the projects relevant to Africa and global projects, and shows them for review.
 * Step 2 imports the ticked projects in small batches, so it fits within hosting time limits.
 * Running it again skips projects already imported.
 */

defined( 'ABSPATH' ) || exit;

define( 'CSAP_EU_API', 'https://citizenscience.eu/api/projects/' );
define( 'CSAP_EU_PROJECT_URL', 'https://citizenscience.eu/project/' );

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=' . CSAP_PT, __( 'Import from citizenscience.eu', 'csa-projects' ), __( 'Import', 'csa-projects' ), 'manage_options', 'csap-import', 'csap_import_page' );
	}
);

/* ---------- Classification ---------- */

/**
 * Simplified outline of mainland Africa (longitude, latitude), plus boxes for islands.
 */
function csap_africa_polygon() {
	return array(
		array( -5.9, 35.8 ), array( -2.0, 35.1 ), array( 3.0, 36.9 ), array( 10.3, 37.3 ), array( 11.1, 36.9 ), array( 10.1, 33.8 ),
		array( 11.5, 33.1 ), array( 15.3, 32.3 ), array( 19.9, 30.9 ), array( 20.1, 32.2 ), array( 23.0, 32.6 ), array( 25.2, 31.6 ),
		array( 29.0, 30.9 ), array( 32.3, 31.3 ), array( 34.2, 31.3 ), array( 34.9, 29.5 ), array( 35.6, 23.1 ), array( 37.2, 19.0 ),
		array( 38.6, 18.0 ), array( 39.7, 15.1 ), array( 41.7, 13.4 ), array( 43.3, 12.5 ), array( 44.0, 10.5 ), array( 51.3, 11.8 ),
		array( 51.1, 10.4 ), array( 49.0, 6.0 ), array( 48.0, 4.5 ), array( 42.0, -1.0 ), array( 40.0, -3.5 ), array( 39.2, -6.5 ),
		array( 40.5, -10.5 ), array( 40.6, -15.5 ), array( 35.5, -21.0 ), array( 35.5, -24.0 ), array( 32.9, -26.0 ), array( 32.4, -28.6 ),
		array( 30.0, -31.3 ), array( 25.6, -34.0 ), array( 20.0, -34.9 ), array( 18.4, -34.2 ), array( 17.9, -32.5 ), array( 15.0, -27.0 ),
		array( 14.5, -22.5 ), array( 11.8, -17.2 ), array( 13.8, -11.0 ), array( 12.2, -6.0 ), array( 9.0, -1.0 ), array( 9.5, 2.0 ),
		array( 9.8, 4.0 ), array( 8.5, 4.5 ), array( 6.0, 4.3 ), array( 4.5, 6.3 ), array( 1.0, 6.0 ), array( -2.0, 4.8 ),
		array( -7.5, 4.4 ), array( -11.5, 6.9 ), array( -13.3, 8.5 ), array( -15.0, 10.8 ), array( -17.0, 12.5 ), array( -17.5, 14.7 ),
		array( -16.5, 19.5 ), array( -17.1, 21.0 ), array( -15.0, 24.5 ), array( -13.0, 27.5 ), array( -9.8, 29.9 ), array( -9.5, 32.5 ),
		array( -6.8, 34.0 ),
	);
}

function csap_africa_islands() {
	// min lon, min lat, max lon, max lat.
	return array(
		array( 43.0, -26.0, 51.0, -11.8 ),  // Madagascar.
		array( -25.5, 14.7, -22.6, 17.3 ),  // Cabo Verde.
		array( 57.2, -20.6, 63.6, -19.6 ),  // Mauritius and Rodrigues.
		array( 46.0, -10.5, 56.5, -3.5 ),   // Seychelles.
		array( 43.0, -12.6, 44.6, -11.3 ),  // Comoros.
		array( 6.4, -0.1, 7.5, 1.8 ),       // São Tomé and Príncipe.
		array( 8.4, 3.2, 9.0, 3.9 ),        // Bioko.
	);
}

function csap_point_in_africa( $lon, $lat ) {
	foreach ( csap_africa_islands() as $b ) {
		if ( $lon >= $b[0] && $lon <= $b[2] && $lat >= $b[1] && $lat <= $b[3] ) {
			return true;
		}
	}
	$poly   = csap_africa_polygon();
	$inside = false;
	$n      = count( $poly );
	for ( $i = 0, $j = $n - 1; $i < $n; $j = $i++ ) {
		$xi = $poly[ $i ][0];
		$yi = $poly[ $i ][1];
		$xj = $poly[ $j ][0];
		$yj = $poly[ $j ][1];
		if ( ( ( $yi > $lat ) !== ( $yj > $lat ) ) && ( $lon < ( $xj - $xi ) * ( $lat - $yi ) / ( ( $yj - $yi ) ?: 1e-9 ) + $xi ) ) {
			$inside = ! $inside;
		}
	}
	return $inside;
}

/**
 * True when most of the points in a WKT geometry fall in Africa.
 */
function csap_wkt_in_africa( $wkt ) {
	if ( ! is_string( $wkt ) || '' === $wkt ) {
		return false;
	}
	$wkt = preg_replace( '/^SRID=\d+;/i', '', $wkt );
	if ( ! preg_match_all( '/(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)/', $wkt, $m, PREG_SET_ORDER ) ) {
		return false;
	}
	$in  = 0;
	$all = 0;
	foreach ( $m as $pt ) {
		$lon = (float) $pt[1];
		$lat = (float) $pt[2];
		if ( abs( $lat ) > 90 || abs( $lon ) > 180 ) {
			continue;
		}
		$all++;
		if ( csap_point_in_africa( $lon, $lat ) ) {
			$in++;
		}
	}
	return $all > 0 && $in / $all > 0.5;
}

/**
 * Regular expression matching "Africa" and African country names in English and French.
 */
function csap_africa_text_regex() {
	static $re = null;
	if ( null !== $re ) {
		return $re;
	}
	$names = array( 'Africa', 'African', 'Afrique', 'Africain', 'Africaine', 'Sahel', 'Lake Victoria', 'Lake Tanganyika', 'Lac Tanganyika', 'Congo Basin', 'Kampala', 'Nairobi', 'Lagos', 'Accra', 'Dakar', 'Addis Ababa', 'Dar es Salaam', 'Bujumbura', 'Kigali', 'Kinshasa', 'Johannesburg', 'Cape Town', 'Cairo', 'Casablanca' );
	foreach ( csap_african_countries_raw() as $code => $n ) {
		$names[] = $n['en'];
		$names[] = $n['fr'];
	}
	$names[] = 'Ivory Coast';
	$names[] = 'Congo';
	$names[] = 'Tanzania';
	$names   = array_unique( array_filter( $names, function ( $n ) {
		return ! in_array( $n, array( 'Guinea', 'Guinée', 'Chad', 'Niger', 'Maurice', 'Mali', 'Gabon' ), true ); // Ambiguous words, checked below.
	} ) );
	$quoted = array_map(
		function ( $n ) {
			return preg_quote( $n, '/' );
		},
		$names
	);
	$re = '/(?<![\p{L}])(?:' . implode( '|', $quoted ) . '|(?<!New )Guinea|Guinée|Niger(?![\p{L}])|Republic of Mali|in Mali|au Mali|Tchad|Chad\b(?= basin| Republic|,)|Gabon(?=[ ,.]))(?![\p{L}])/u';
	return $re;
}

/**
 * Decide whether a European record belongs in the seed, and why.
 *
 * @return string|false country | organisation | location | global | text
 */
function csap_classify_eu( $rec ) {
	foreach ( (array) ( isset( $rec['countries'] ) ? $rec['countries'] : array() ) as $c ) {
		if ( csap_is_african( $c ) ) {
			return 'country';
		}
	}
	$orgs = array();
	if ( ! empty( $rec['mainOrganisation'] ) && is_array( $rec['mainOrganisation'] ) ) {
		$orgs[] = $rec['mainOrganisation'];
	}
	if ( ! empty( $rec['organisation'] ) && is_array( $rec['organisation'] ) ) {
		$orgs = array_merge( $orgs, $rec['organisation'] );
	}
	foreach ( $orgs as $o ) {
		if ( is_array( $o ) && ! empty( $o['country'] ) && csap_is_african( $o['country'] ) ) {
			return 'organisation';
		}
	}
	if ( ! empty( $rec['projectGeographicLocation'] ) && csap_wkt_in_africa( $rec['projectGeographicLocation'] ) ) {
		return 'location';
	}
	foreach ( (array) ( isset( $rec['geographicextend'] ) ? $rec['geographicextend'] : array() ) as $g ) {
		$label = is_array( $g ) ? ( isset( $g['geographicextend'] ) ? $g['geographicextend'] : '' ) : (string) $g;
		if ( 'global' === strtolower( trim( $label ) ) ) {
			return 'global';
		}
	}
	$text = implode(
		' ',
		array_filter(
			array(
				csap_eu_text( $rec, 'name' ),
				csap_eu_text( $rec, 'projectlocality' ),
				wp_strip_all_tags( csap_eu_text( $rec, 'aim' ) ),
				wp_strip_all_tags( csap_eu_text( $rec, 'description' ) ),
				implode( ' ', wp_list_pluck( (array) ( isset( $rec['keywords'] ) ? $rec['keywords'] : array() ), 'keyword' ) ),
			)
		)
	);
	if ( '' !== $text && preg_match( csap_africa_text_regex(), $text ) ) {
		return 'text';
	}
	return false;
}

/**
 * English text of a field: the _en version, else the base field.
 */
function csap_eu_text( $rec, $field ) {
	foreach ( array( $field . '_en', $field ) as $k ) {
		if ( isset( $rec[ $k ] ) && is_string( $rec[ $k ] ) && '' !== trim( $rec[ $k ] ) ) {
			return $rec[ $k ];
		}
	}
	return '';
}

/**
 * Clean HTML from the source: drop scripts and styles with their content, then keep only safe post markup.
 */
function csap_clean_html( $html ) {
	$html = preg_replace( '#<(script|style|iframe|object|embed)\b[^>]*>.*?</\1>#is', '', (string) $html );
	return wp_kses_post( $html );
}

/**
 * African countries named in a piece of text (English or French names).
 */
function csap_countries_in_text( $text ) {
	$found = array();
	foreach ( csap_african_countries_raw() as $code => $n ) {
		foreach ( array_unique( array( $n['en'], $n['fr'] ) ) as $name ) {
			if ( in_array( $name, array( 'Niger', 'Guinea', 'Guinée', 'Chad', 'Mali', 'Maurice', 'Gabon' ), true ) ) {
				continue; // Ambiguous on their own.
			}
			if ( preg_match( '/(?<![\p{L}])' . preg_quote( $name, '/' ) . '(?![\p{L}])/u', $text ) ) {
				$found[] = $code;
				break;
			}
		}
	}
	return $found;
}

/* ---------- Mapping to this directory's vocabularies ---------- */

function csap_map_by_keywords( $label, $table, $fallback = 'other' ) {
	$l = strtolower( (string) $label );
	foreach ( $table as $key => $words ) {
		foreach ( $words as $w ) {
			if ( false !== strpos( $l, $w ) ) {
				return $key;
			}
		}
	}
	return $fallback;
}

function csap_map_topic( $label ) {
	return csap_map_by_keywords(
		$label,
		array(
			'water'               => array( 'water', 'river', 'lake', 'freshwater', 'hydro' ),
			'marine_coastal'      => array( 'ocean', 'marine', 'coast', 'sea' ),
			'air_quality'         => array( 'air' ),
			'climate_weather'     => array( 'climate', 'weather', 'meteo' ),
			'waste_pollution'     => array( 'waste', 'pollut', 'noise', 'plastic', 'odour', 'litter' ),
			'agriculture_food'    => array( 'agric', 'food', 'farm', 'soil' ),
			'biodiversity'        => array( 'biolog', 'biodiv', 'animal', 'bird', 'insect', 'plant', 'nature', 'wildlife', 'zoolog', 'botan', 'species', 'fish', 'lemur', 'butterfl', 'mammal', 'tree' ),
			'ecology_environment' => array( 'ecolog', 'environment' ),
			'astronomy_space'     => array( 'astro', 'space' ),
			'health'              => array( 'health', 'medic' ),
			'geography_mapping'   => array( 'geograph', 'geolog', 'map' ),
			'urban'               => array( 'urban', 'city', 'transport', 'mobility' ),
			'energy'              => array( 'energ' ),
			'culture_history'     => array( 'cultur', 'histor', 'archae', 'archeo', 'art', 'humanit', 'language', 'linguist' ),
			'social_sciences'     => array( 'social', 'psycholog', 'econom', 'politic', 'sociolog', 'governance' ),
			'technology'          => array( 'computer', 'technolog', 'engineer', 'digital', 'math', 'physic', 'chemist' ),
			'education'           => array( 'educat', 'school', 'learning' ),
		)
	);
}

function csap_map_task( $label ) {
	return csap_map_by_keywords(
		$label,
		array(
			'sample_analysis'   => array( 'sample analysis', 'analysing sample', 'analyzing sample', 'laboratory' ),
			'sample_collection' => array( 'sample' ),
			'observation'       => array( 'observ', 'monitor', 'record' ),
			'measurement'       => array( 'measur', 'sensor' ),
			'photos'            => array( 'photo', 'picture', 'image', 'video', 'audio', 'sound', 'camera' ),
			'classification'    => array( 'classif', 'identif', 'categor' ),
			'transcription'     => array( 'transcri', 'annotat' ),
			'data_analysis'     => array( 'analys', 'analyz', 'interpret' ),
			'mapping'           => array( 'map' ),
			'surveys'           => array( 'survey', 'interview', 'questionnaire' ),
			'design'            => array( 'design', 'problem', 'solution', 'co-creat', 'idea' ),
			'outreach'          => array( 'dissemin', 'outreach', 'communic', 'shar' ),
			'observation '      => array( 'data collection', 'collect' ),
		)
	);
}

function csap_map_scale( $label ) {
	$l = strtolower( (string) $label );
	if ( false !== strpos( $l, 'global' ) ) {
		return 'global';
	}
	if ( false !== strpos( $l, 'macro' ) || false !== strpos( $l, 'continent' ) || false !== strpos( $l, 'international' ) ) {
		return 'continental';
	}
	if ( false !== strpos( $l, 'sub-national' ) || false !== strpos( $l, 'subnational' ) || false !== strpos( $l, 'regional' ) ) {
		return 'regional';
	}
	if ( false !== strpos( $l, 'national' ) ) {
		return 'national';
	}
	if ( false !== strpos( $l, 'city' ) ) {
		return 'city';
	}
	if ( false !== strpos( $l, 'neighbo' ) || false !== strpos( $l, 'local' ) ) {
		return 'local';
	}
	return '';
}

/**
 * Turn a European record into this directory's values.
 */
function csap_eu_to_values( $rec ) {
	$v = array(
		'aim'         => wp_strip_all_tags( csap_eu_text( $rec, 'aim' ) ),
		'how'         => csap_eu_text( $rec, 'howToParticipate' ),
		'equipment'   => csap_eu_text( $rec, 'equipment' ),
		'website'     => isset( $rec['url'] ) ? esc_url_raw( (string) $rec['url'] ) : '',
		'locality'    => isset( $rec['projectlocality'] ) ? sanitize_text_field( (string) $rec['projectlocality'] ) : '',
		'start_date'  => ! empty( $rec['start_date'] ) ? substr( (string) $rec['start_date'], 0, 10 ) : '',
		'end_date'    => ! empty( $rec['end_date'] ) ? substr( (string) $rec['end_date'], 0, 10 ) : '',
		'difficulty'  => isset( $rec['difficulty'] ) && in_array( $rec['difficulty'], array( 'easy', 'medium', 'hard' ), true ) ? $rec['difficulty'] : '',
		'status'      => '',
		'topic'       => array(),
		'task'        => array(),
		'scale'       => array(),
		'country'     => array(),
		'org_name'    => '',
		'org_country' => '',
		'africa_led'  => 'unknown',
	);
	if ( ! empty( $rec['status']['status_code'] ) && array_key_exists( $rec['status']['status_code'], csap_vocab_status() ) ) {
		$v['status'] = $rec['status']['status_code'];
	} elseif ( ! empty( $rec['status']['status'] ) ) {
		$v['status'] = str_replace( ' ', '_', strtolower( (string) $rec['status']['status'] ) );
		if ( ! array_key_exists( $v['status'], csap_vocab_status() ) ) {
			$v['status'] = '';
		}
	}
	foreach ( (array) ( isset( $rec['topic'] ) ? $rec['topic'] : array() ) as $t ) {
		$v['topic'][] = csap_map_topic( is_array( $t ) ? ( isset( $t['topic'] ) ? $t['topic'] : '' ) : $t );
	}
	foreach ( (array) ( isset( $rec['participationTask'] ) ? $rec['participationTask'] : array() ) as $t ) {
		$v['task'][] = trim( csap_map_task( is_array( $t ) ? ( isset( $t['participationTask'] ) ? $t['participationTask'] : '' ) : $t ) );
	}
	foreach ( (array) ( isset( $rec['geographicextend'] ) ? $rec['geographicextend'] : array() ) as $g ) {
		$s = csap_map_scale( is_array( $g ) ? ( isset( $g['geographicextend'] ) ? $g['geographicextend'] : '' ) : $g );
		if ( $s ) {
			$v['scale'][] = $s;
		}
	}
	foreach ( (array) ( isset( $rec['countries'] ) ? $rec['countries'] : array() ) as $c ) {
		if ( is_string( $c ) && preg_match( '/^[A-Za-z]{2}$/', $c ) ) {
			$v['country'][] = strtoupper( $c );
		}
	}
	$main = ! empty( $rec['mainOrganisation'] ) && is_array( $rec['mainOrganisation'] ) ? $rec['mainOrganisation'] : null;
	if ( $main ) {
		$v['org_name'] = sanitize_text_field( isset( $main['name'] ) ? $main['name'] : '' );
		$oc            = strtoupper( isset( $main['country'] ) ? (string) $main['country'] : '' );
		if ( $oc ) {
			$v['org_country'] = csap_is_african( $oc ) ? $oc : 'other';
			$v['africa_led']  = csap_is_african( $oc ) ? 'yes' : 'no';
		}
		if ( ! $v['website'] && ! empty( $main['url'] ) ) {
			$v['website'] = esc_url_raw( $main['url'] );
		}
	} elseif ( ! empty( $rec['author'] ) ) {
		$v['org_name'] = sanitize_text_field( $rec['author'] );
	}
	// Add African partner-organisation countries when the project itself names no African country.
	$has_african = (bool) array_filter( $v['country'], 'csap_is_african' );
	if ( ! $has_african ) {
		$orgs = array_merge( $main ? array( $main ) : array(), ! empty( $rec['organisation'] ) && is_array( $rec['organisation'] ) ? $rec['organisation'] : array() );
		foreach ( $orgs as $o ) {
			if ( is_array( $o ) && ! empty( $o['country'] ) && csap_is_african( $o['country'] ) ) {
				$v['country'][] = strtoupper( $o['country'] );
			}
		}
	}
	// No topic from the source: guess one from the title and aim, so the card gets a fitting illustration.
	if ( ! $v['topic'] ) {
		$guess = csap_map_topic( ( isset( $rec['name'] ) ? $rec['name'] : '' ) . ' ' . $v['aim'] );
		if ( 'other' !== $guess ) {
			$v['topic'][] = $guess;
		}
	}
	// Still none: use African countries named in the title, place or text.
	if ( ! array_filter( $v['country'], 'csap_is_african' ) ) {
		$text = implode( ' ', array( (string) ( isset( $rec['name'] ) ? $rec['name'] : '' ), $v['locality'], $v['aim'], wp_strip_all_tags( csap_eu_text( $rec, 'description' ) ) ) );
		$v['country'] = array_merge( $v['country'], csap_countries_in_text( $text ) );
	}
	foreach ( array( 'topic', 'task', 'scale', 'country' ) as $k ) {
		$v[ $k ] = array_values( array_unique( array_filter( $v[ $k ] ) ) );
	}
	return $v;
}

/* ---------- Candidate storage ---------- */

function csap_import_dir() {
	$u   = wp_upload_dir();
	$dir = trailingslashit( $u['basedir'] ) . 'csa-projects-import';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
		file_put_contents( $dir . '/index.php', "<?php\n// Silence.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	return $dir;
}

function csap_candidates_path() {
	$token = get_option( 'csap_import_token' );
	if ( ! $token ) {
		$token = wp_generate_password( 20, false );
		update_option( 'csap_import_token', $token, false );
	}
	return csap_import_dir() . '/candidates-' . $token . '.json';
}

function csap_load_candidates() {
	$path = csap_candidates_path();
	if ( ! is_readable( $path ) ) {
		return array();
	}
	$data = json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	return is_array( $data ) ? $data : array();
}

/**
 * Parse the API response, keep the relevant records, save them for step 2.
 *
 * @return array|WP_Error Summary.
 */
function csap_prepare_candidates( $json ) {
	$data = json_decode( $json, true );
	if ( ! is_array( $data ) ) {
		return new WP_Error( 'bad_json', __( 'The data could not be read as JSON.', 'csa-projects' ) );
	}
	if ( isset( $data['results'] ) && is_array( $data['results'] ) ) {
		$data = $data['results'];
	}
	$keep  = array();
	$total = 0;
	foreach ( $data as $rec ) {
		if ( ! is_array( $rec ) || empty( $rec['id'] ) ) {
			continue;
		}
		$total++;
		$reason = csap_classify_eu( $rec );
		if ( ! $reason ) {
			continue;
		}
		$rec['_csap_reason']          = $reason;
		$keep[ (string) $rec['id'] ] = $rec;
	}
	file_put_contents( csap_candidates_path(), wp_json_encode( $keep ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	update_option( 'csap_import_prepared', array( 'time' => time(), 'total' => $total, 'kept' => count( $keep ) ), false );
	return array( 'total' => $total, 'kept' => count( $keep ) );
}

function csap_existing_eu_ids() {
	global $wpdb;
	$ids = $wpdb->get_col( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_csap_eu_id'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return array_flip( array_map( 'strval', $ids ) );
}

/* ---------- Admin page ---------- */

function csap_import_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$notice = '';
	if ( isset( $_POST['csap_import_fetch'] ) && check_admin_referer( 'csap_import_fetch' ) ) {
		$json = '';
		if ( ! empty( $_FILES['csap_import_file']['tmp_name'] ) && is_uploaded_file( $_FILES['csap_import_file']['tmp_name'] ) ) { // phpcs:ignore
			$json = (string) file_get_contents( $_FILES['csap_import_file']['tmp_name'] ); // phpcs:ignore
		} else {
			$resp = wp_remote_get( CSAP_EU_API, array( 'timeout' => 120, 'headers' => array( 'Accept' => 'application/json' ) ) );
			if ( is_wp_error( $resp ) ) {
				/* translators: %s: error message */
				$notice = '<div class="notice notice-error"><p>' . esc_html( sprintf( __( 'Could not reach the European platform: %s', 'csa-projects' ), $resp->get_error_message() ) ) . '</p></div>';
			} elseif ( 200 !== (int) wp_remote_retrieve_response_code( $resp ) ) {
				/* translators: %d: HTTP status code */
				$notice = '<div class="notice notice-error"><p>' . esc_html( sprintf( __( 'The European platform answered with status %d.', 'csa-projects' ), (int) wp_remote_retrieve_response_code( $resp ) ) ) . '</p></div>';
			} else {
				$json = wp_remote_retrieve_body( $resp );
			}
		}
		if ( '' !== $json ) {
			$res = csap_prepare_candidates( $json );
			if ( is_wp_error( $res ) ) {
				$notice = '<div class="notice notice-error"><p>' . esc_html( $res->get_error_message() ) . '</p></div>';
			} else {
				/* translators: 1: number kept, 2: number read */
				$notice = '<div class="notice notice-success"><p>' . esc_html( sprintf( __( '%1$d of %2$d projects are relevant. Review them below, then import.', 'csa-projects' ), $res['kept'], $res['total'] ) ) . '</p></div>';
			}
		}
	}

	echo '<div class="wrap csap-import"><h1>' . esc_html__( 'Import from citizenscience.eu', 'csa-projects' ) . '</h1>';
	echo $notice; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<p>' . esc_html__( 'This copies projects from the European Citizen Science Platform into the platform: projects that list an African country, have an organisation based in Africa, are mapped in Africa, or are open to anyone in the world. Projects whose text mentions Africa or an African country are also offered, for you to check. Imported projects are labelled "Imported" and link back to their original entry. Running the import again skips projects already imported.', 'csa-projects' ) . '</p>';

	echo '<h2>' . esc_html__( 'Step 1: get the projects', 'csa-projects' ) . '</h2>';
	echo '<form method="post" enctype="multipart/form-data">';
	wp_nonce_field( 'csap_import_fetch' );
	echo '<p><button class="button button-primary" name="csap_import_fetch" value="1">' . esc_html__( 'Fetch from citizenscience.eu', 'csa-projects' ) . '</button></p>';
	echo '<p>' . esc_html__( 'If the site cannot reach the European platform, open the address below in a browser, save the page as a .json file, and upload it here instead:', 'csa-projects' ) . '<br><code>' . esc_html( CSAP_EU_API ) . '</code></p>';
	echo '<p><input type="file" name="csap_import_file" accept=".json,application/json"> <button class="button" name="csap_import_fetch" value="file">' . esc_html__( 'Upload and read', 'csa-projects' ) . '</button></p>';
	echo '</form>';

	$cands = csap_load_candidates();
	if ( ! $cands ) {
		echo '</div>';
		return;
	}
	$existing = csap_existing_eu_ids();
	$counts   = array();
	foreach ( $cands as $c ) {
		$counts[ $c['_csap_reason'] ] = isset( $counts[ $c['_csap_reason'] ] ) ? $counts[ $c['_csap_reason'] ] + 1 : 1;
	}
	$prep = get_option( 'csap_import_prepared' );

	echo '<h2>' . esc_html__( 'Step 2: review and import', 'csa-projects' ) . '</h2>';
	if ( $prep ) {
		/* translators: %s: date and time */
		echo '<p>' . esc_html( sprintf( __( 'Data read on %s.', 'csa-projects' ), wp_date( 'j F Y, H:i', $prep['time'] ) ) ) . '</p>';
	}
	echo '<ul class="ul-disc">';
	foreach ( array( 'country', 'organisation', 'location', 'global', 'text' ) as $r ) {
		if ( ! empty( $counts[ $r ] ) ) {
			echo '<li>' . esc_html( ucfirst( csap_import_reason_label( $r ) ) ) . ': ' . (int) $counts[ $r ] . '</li>';
		}
	}
	echo '</ul>';

	echo '<form id="csap-import-form">';
	echo '<p><label><input type="checkbox" id="csap-import-images" checked> ' . esc_html__( 'Copy each project image into the media library', 'csa-projects' ) . '</label><br>';
	echo '<label><input type="checkbox" id="csap-import-textpending" checked> ' . esc_html__( 'Save projects that matched only by their text as pending, for review (recommended: these include false matches)', 'csa-projects' ) . '</label></p>';
	echo '<p><button type="button" class="button" data-csap-select="all">' . esc_html__( 'Tick all', 'csa-projects' ) . '</button> <button type="button" class="button" data-csap-select="none">' . esc_html__( 'Untick all', 'csa-projects' ) . '</button></p>';
	echo '<table class="widefat striped"><thead><tr><th class="check-column"></th><th>' . esc_html__( 'Project', 'csa-projects' ) . '</th><th>' . esc_html__( 'Matched because', 'csa-projects' ) . '</th><th>' . esc_html__( 'Countries', 'csa-projects' ) . '</th><th>' . esc_html__( 'Lead organisation', 'csa-projects' ) . '</th></tr></thead><tbody>';
	$order = array( 'country' => 0, 'organisation' => 1, 'location' => 2, 'global' => 3, 'text' => 4 );
	uasort(
		$cands,
		function ( $a, $b ) use ( $order ) {
			$d = $order[ $a['_csap_reason'] ] - $order[ $b['_csap_reason'] ];
			return $d ? $d : strcasecmp( (string) $a['name'], (string) $b['name'] );
		}
	);
	foreach ( $cands as $id => $c ) {
		$done  = isset( $existing[ (string) $id ] );
		$org   = ! empty( $c['mainOrganisation']['name'] ) ? $c['mainOrganisation']['name'] . ( ! empty( $c['mainOrganisation']['country'] ) ? ' (' . $c['mainOrganisation']['country'] . ')' : '' ) : '';
		echo '<tr><th class="check-column"><input type="checkbox" class="csap-import-id" value="' . esc_attr( $id ) . '"' . ( $done ? ' disabled' : ' checked' ) . '></th>';
		echo '<td><a href="' . esc_url( CSAP_EU_PROJECT_URL . rawurlencode( (string) $id ) ) . '" target="_blank" rel="noopener">' . esc_html( (string) $c['name'] ) . '</a>' . ( $done ? ' <em>' . esc_html__( '(already imported)', 'csa-projects' ) . '</em>' : '' ) . '</td>';
		echo '<td>' . esc_html( csap_import_reason_label( $c['_csap_reason'] ) ) . '</td>';
		echo '<td>' . esc_html( implode( ', ', (array) $c['countries'] ) ) . '</td>';
		echo '<td>' . esc_html( $org ) . '</td></tr>';
	}
	echo '</tbody></table>';
	echo '<p><button type="button" class="button button-primary" id="csap-import-start">' . esc_html__( 'Import the ticked projects', 'csa-projects' ) . '</button></p>';
	echo '<div id="csap-import-progress" hidden><progress max="100" value="0"></progress> <span></span></div><ol id="csap-import-log"></ol>';
	echo '</form></div>';

	wp_enqueue_script( 'csap-import', CSAP_URL . 'assets/admin-import.js', array(), CSAP_VERSION, true );
	wp_localize_script(
		'csap-import',
		'csapImport',
		array(
			'ajax'  => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'csap_import_batch' ),
			'list'  => admin_url( 'edit.php?post_type=' . CSAP_PT . '&csap_source=imported' ),
			'i18n'  => array(
				'none'    => __( 'Tick at least one project.', 'csa-projects' ),
				'working' => __( 'Importing…', 'csa-projects' ),
				/* translators: 1: created, 2: skipped, 3: failed */
				'done'    => __( 'Finished: %1$s created, %2$s skipped, %3$s failed.', 'csa-projects' ),
				'view'    => __( 'View imported projects', 'csa-projects' ),
				'error'   => __( 'A batch failed. You can press the button again: projects already imported are skipped.', 'csa-projects' ),
			),
		)
	);
}

/* ---------- Batch import ---------- */

add_action(
	'wp_ajax_csap_import_batch',
	function () {
		check_ajax_referer( 'csap_import_batch', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'forbidden', 403 );
		}
		$ids         = isset( $_POST['ids'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['ids'] ) ) : array();
		$images      = ! empty( $_POST['images'] );
		$textpending = ! empty( $_POST['textpending'] );
		$cands       = csap_load_candidates();
		$existing    = csap_existing_eu_ids();
		$results     = array();
		foreach ( array_slice( $ids, 0, 10 ) as $id ) {
			if ( ! isset( $cands[ $id ] ) ) {
				$results[] = array( 'id' => $id, 'result' => 'error', 'message' => 'not in prepared data' );
				continue;
			}
			if ( isset( $existing[ $id ] ) ) {
				$results[] = array( 'id' => $id, 'result' => 'skipped', 'name' => $cands[ $id ]['name'] );
				continue;
			}
			$r         = csap_import_one( $cands[ $id ], $images, $textpending );
			$results[] = is_wp_error( $r )
				? array( 'id' => $id, 'result' => 'error', 'name' => $cands[ $id ]['name'], 'message' => $r->get_error_message() )
				: array( 'id' => $id, 'result' => 'created', 'name' => $cands[ $id ]['name'], 'edit' => get_edit_post_link( $r, 'raw' ), 'status' => get_post_status( $r ) );
		}
		wp_send_json_success( $results );
	}
);

/**
 * Create one directory entry from a European record.
 *
 * @return int|WP_Error Post ID.
 */
function csap_import_one( $rec, $images = true, $textpending = true ) {
	$reason = $rec['_csap_reason'];
	$values = csap_eu_to_values( $rec );
	if ( 'global' === $reason && ! in_array( 'global', $values['scale'], true ) ) {
		$values['scale'][] = 'global';
	}
	$desc = csap_eu_text( $rec, 'description' );
	$csa  = csap_eu_text( $rec, 'citizen_science_aspects_description' );
	if ( $csa && false === strpos( wp_strip_all_tags( $desc ), wp_strip_all_tags( $csa ) ) ) {
		$desc .= "\n\n<h3>" . 'Citizen-science aspects' . "</h3>\n" . $csa;
	}

	$post_id = wp_insert_post(
		array(
			'post_type'    => CSAP_PT,
			'post_status'  => ( 'text' === $reason && $textpending ) ? 'pending' : 'publish',
			'post_title'   => sanitize_text_field( (string) $rec['name'] ),
			'post_content' => csap_clean_html( $desc ),
			'post_author'  => get_current_user_id(),
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}

	$taxes = csap_taxonomies();
	foreach ( array( 'aim', 'how', 'equipment', 'website', 'locality', 'start_date', 'end_date', 'difficulty', 'status', 'org_name', 'org_country' ) as $k ) {
		if ( '' !== $values[ $k ] ) {
			update_post_meta( $post_id, '_csap_' . $k, 'how' === $k || 'equipment' === $k ? csap_clean_html( $values[ $k ] ) : $values[ $k ] );
		}
	}
	foreach ( array( 'topic', 'task', 'scale', 'country' ) as $k ) {
		wp_set_object_terms( $post_id, $values[ $k ], $taxes[ $k ], false );
	}
	update_post_meta( $post_id, '_csap_africa_led', $values['africa_led'] );
	update_post_meta( $post_id, '_csap_source', 'imported' );
	update_post_meta( $post_id, '_csap_eu_id', (string) $rec['id'] );
	update_post_meta( $post_id, '_csap_eu_url', CSAP_EU_PROJECT_URL . rawurlencode( (string) $rec['id'] ) );
	update_post_meta( $post_id, '_csap_import_reason', $reason );
	update_post_meta( $post_id, '_csap_imported_at', current_time( 'mysql' ) );
	csap_sync_rank( $post_id );

	// French text, where the source has it.
	$fr = array();
	foreach ( array( 'description' => 'description', 'aim' => 'aim', 'how' => 'howToParticipate', 'equipment' => 'equipment' ) as $mine => $theirs ) {
		if ( ! empty( $rec[ $theirs . '_fr' ] ) && is_string( $rec[ $theirs . '_fr' ] ) ) {
			$fr[ $mine ] = 'aim' === $mine ? wp_strip_all_tags( $rec[ $theirs . '_fr' ] ) : csap_clean_html( $rec[ $theirs . '_fr' ] );
		}
	}
	if ( $fr ) {
		update_post_meta( $post_id, '_csap_i18n', array( 'fr' => $fr ) );
	}

	if ( $images ) {
		foreach ( array( 'card_image', 'banner', 'logo' ) as $field ) {
			if ( empty( $rec[ $field ] ) || ! is_string( $rec[ $field ] ) ) {
				continue;
			}
			$src = $rec[ $field ];
			if ( 0 === strpos( $src, '/' ) ) {
				$src = 'https://citizenscience.eu' . $src;
			}
			require_once ABSPATH . 'wp-admin/includes/file.php';
			$tmp = download_url( esc_url_raw( $src ), 30 );
			if ( ! is_wp_error( $tmp ) ) {
				$credit = ! empty( $rec[ $field . '_credit' ] ) ? (string) $rec[ $field . '_credit' ] : '';
				csap_store_image( $tmp, $post_id, (string) $rec['name'], $credit );
				wp_delete_file( $tmp );
			}
			break;
		}
	}
	return $post_id;
}
