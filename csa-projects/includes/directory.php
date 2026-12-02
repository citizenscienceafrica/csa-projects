<?php
/**
 * The directory: [csap_directory]
 *
 * Server-rendered with GET parameters, so it works without JavaScript and each filtered view
 * has its own URL that can be shared and cached.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Filter definitions: URL parameter => [ kind, vocabulary or key, label ].
 */
function csap_filters() {
	return array(
		'pcountry' => array( 'tax', 'country', __( 'Country', 'csa-projects' ) ),
		'ptopic'   => array( 'tax', 'topic', __( 'Topic', 'csa-projects' ) ),
		'pstatus'  => array( 'meta', 'status', __( 'Status', 'csa-projects' ) ),
		'ptask'    => array( 'tax', 'task', __( 'What volunteers do', 'csa-projects' ) ),
		'plang'    => array( 'tax', 'language', __( 'Language', 'csa-projects' ) ),
		'ptech'    => array( 'tax', 'tech', __( 'Technology', 'csa-projects' ) ),
		'pdiff'    => array( 'meta', 'difficulty', __( 'Difficulty', 'csa-projects' ) ),
		'pscale'   => array( 'tax', 'scale', __( 'Who can take part', 'csa-projects' ) ),
		'pled'     => array( 'meta', 'africa_led', __( 'Lead organisation', 'csa-projects' ) ),
	);
}

function csap_sorts() {
	return array(
		'active'  => __( 'Active first', 'csa-projects' ),
		'az'      => __( 'A to Z', 'csa-projects' ),
		'new'     => __( 'Newest on the platform', 'csa-projects' ),
		'updated' => __( 'Recently updated', 'csa-projects' ),
	);
}

function csap_status_rank( $status ) {
	$order = array( 'active' => 0, 'periodically_active' => 1, 'not_started' => 2, 'on_hold' => 3, 'completed' => 4, 'abandoned' => 5 );
	return isset( $order[ $status ] ) ? $order[ $status ] : 6;
}

/**
 * Keep the sort helper in step with the status field.
 */
function csap_sync_rank( $post_id ) {
	update_post_meta( $post_id, '_csap_status_rank', csap_status_rank( get_post_meta( $post_id, '_csap_status', true ) ) );
}

/**
 * Read and clean the current request's filter values.
 */
function csap_request() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$r = array(
		'pq'      => isset( $_GET['pq'] ) ? sanitize_text_field( wp_unslash( $_GET['pq'] ) ) : '',
		'psort'   => isset( $_GET['psort'] ) ? sanitize_key( wp_unslash( $_GET['psort'] ) ) : 'active',
		'pg'      => isset( $_GET['pg'] ) ? max( 1, (int) $_GET['pg'] ) : 1,
		'pglobal' => isset( $_GET['pglobal'] ) ? ( '1' === $_GET['pglobal'] ? '1' : '0' ) : '1',
	);
	foreach ( csap_filters() as $param => $def ) {
		$val = isset( $_GET[ $param ] ) ? sanitize_text_field( wp_unslash( $_GET[ $param ] ) ) : '';
		$r[ $param ] = ( '' !== $val && array_key_exists( $val, csap_filter_options( $def[1] ) ) ) ? $val : '';
	}
	// phpcs:enable
	if ( ! isset( csap_sorts()[ $r['psort'] ] ) ) {
		$r['psort'] = 'active';
	}
	return $r;
}

function csap_filter_options( $vocab ) {
	return call_user_func( 'csap_vocab_' . $vocab );
}

function csap_query_args( $r, $per_page ) {
	$taxes = csap_taxonomies();
	$args  = array(
		'post_type'      => CSAP_PT,
		'post_status'    => 'publish',
		'posts_per_page' => $per_page,
		'paged'          => $r['pg'],
		'tax_query'      => array( 'relation' => 'AND' ), // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_query'     => array( 'relation' => 'AND' ), // phpcs:ignore WordPress.DB.SlowDBQuery
		'no_found_rows'  => false,
	);
	if ( '' !== $r['pq'] ) {
		$args['s'] = $r['pq'];
	}
	foreach ( csap_filters() as $param => $def ) {
		if ( '' === $r[ $param ] ) {
			continue;
		}
		if ( 'tax' === $def[0] ) {
			$clause = array( 'taxonomy' => $taxes[ $def[1] ], 'field' => 'name', 'terms' => $r[ $param ] );
			if ( 'pcountry' === $param && '1' === $r['pglobal'] ) {
				$clause = array(
					'relation' => 'OR',
					$clause,
					array( 'taxonomy' => $taxes['scale'], 'field' => 'name', 'terms' => 'global' ),
				);
			}
			$args['tax_query'][] = $clause;
		} else {
			$args['meta_query'][] = array( 'key' => '_csap_' . $def[1], 'value' => $r[ $param ] );
		}
	}
	switch ( $r['psort'] ) {
		case 'az':
			$args['orderby'] = 'title';
			$args['order']   = 'ASC';
			break;
		case 'new':
			$args['orderby'] = 'date';
			$args['order']   = 'DESC';
			break;
		case 'updated':
			$args['orderby'] = 'modified';
			$args['order']   = 'DESC';
			break;
		default:
			$args['meta_query']['rank'] = array( 'key' => '_csap_status_rank', 'type' => 'NUMERIC' );
			$args['orderby']            = array( 'rank' => 'ASC', 'title' => 'ASC' );
	}
	return $args;
}

/**
 * The directory shortcode.
 */
function csap_directory_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'per_page' => 0 ), $atts, 'csap_directory' );
	csap_enqueue_front();
	$s        = csap_settings();
	$per_page = (int) $atts['per_page'] ? (int) $atts['per_page'] : (int) $s['per_page'];
	$r        = csap_request();
	$q        = new WP_Query( csap_query_args( $r, $per_page ) );
	$base     = remove_query_arg( array_merge( array_keys( csap_filters() ), array( 'pq', 'psort', 'pg', 'pglobal' ) ) );

	$out  = csap_language_switcher();
	$out .= '<div class="csap csap-directory">';

	// Search and filters.
	$out .= '<form class="csap-filters" method="get" action="' . esc_url( $base ) . '" role="search">';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['csap_lang'] ) ) {
		$out .= '<input type="hidden" name="csap_lang" value="' . esc_attr( csap_current_lang() ) . '">';
	}
	// Keep a plain-permalink page ID if there is one.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['page_id'] ) ) {
		$out .= '<input type="hidden" name="page_id" value="' . (int) $_GET['page_id'] . '">';
	}
	$out .= '<div class="csap-search"><label for="csap-q" class="screen-reader-text">' . esc_html__( 'Search projects', 'csa-projects' ) . '</label>';
	$out .= '<input type="search" id="csap-q" name="pq" value="' . esc_attr( $r['pq'] ) . '" placeholder="' . esc_attr__( 'Search projects', 'csa-projects' ) . '">';
	$out .= '<button type="submit" class="csap-button">' . esc_html__( 'Search', 'csa-projects' ) . '</button></div>';

	$active_count = 0;
	foreach ( csap_filters() as $param => $def ) {
		if ( '' !== $r[ $param ] ) {
			$active_count++;
		}
	}
	$out .= '<details class="csap-filterbox"' . ( $active_count ? ' open' : '' ) . '><summary>' . esc_html__( 'Filters', 'csa-projects' ) . ( $active_count ? ' (' . (int) $active_count . ')' : '' ) . '</summary><div class="csap-filtergrid">';
	foreach ( csap_filters() as $param => $def ) {
		$opts = csap_filter_options( $def[1] );
		$out .= '<div class="csap-filter"><label for="csap-f-' . esc_attr( $param ) . '">' . esc_html( $def[2] ) . '</label>';
		$out .= '<select id="csap-f-' . esc_attr( $param ) . '" name="' . esc_attr( $param ) . '" data-csap-autosubmit><option value="">' . esc_html__( 'Any', 'csa-projects' ) . '</option>';
		foreach ( $opts as $k => $label ) {
			$out .= '<option value="' . esc_attr( $k ) . '"' . selected( $r[ $param ], (string) $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		$out .= '</select>';
		if ( 'pcountry' === $param ) {
			$out .= '<input type="hidden" name="pglobal" value="0"><label class="csap-option csap-option--small"><input type="checkbox" name="pglobal" value="1"' . checked( $r['pglobal'], '1', false ) . ' data-csap-autosubmit> ' . esc_html__( 'Include projects open to anyone in the world', 'csa-projects' ) . '</label>';
		}
		$out .= '</div>';
	}
	$out .= '<div class="csap-filter"><label for="csap-f-sort">' . esc_html__( 'Sort by', 'csa-projects' ) . '</label><select id="csap-f-sort" name="psort" data-csap-autosubmit>';
	foreach ( csap_sorts() as $k => $label ) {
		$out .= '<option value="' . esc_attr( $k ) . '"' . selected( $r['psort'], $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	$out .= '</select></div>';
	$out .= '</div><p class="csap-filteractions"><button type="submit" class="csap-button">' . esc_html__( 'Apply filters', 'csa-projects' ) . '</button>';
	if ( $active_count || '' !== $r['pq'] ) {
		$out .= ' <a class="csap-link" href="' . esc_url( csap_lang_url( $base ) ) . '">' . esc_html__( 'Clear all', 'csa-projects' ) . '</a>';
	}
	$out .= '</p></details></form>';

	// Result count and the submit link.
	$total = (int) $q->found_posts;
	$out  .= '<div class="csap-resultbar"><p class="csap-count" role="status">'
		/* translators: %s: number of projects */
		. esc_html( sprintf( _n( '%s project', '%s projects', $total, 'csa-projects' ), number_format_i18n( $total ) ) ) . '</p>';
	if ( $s['submit_page_url'] ) {
		$out .= '<a class="csap-button csap-button--secondary" href="' . esc_url( csap_lang_url( $s['submit_page_url'] ) ) . '">' . esc_html__( 'Add your project', 'csa-projects' ) . '</a>';
	}
	$out .= '</div>';

	if ( $q->have_posts() ) {
		$out .= '<ul class="csap-cards">';
		while ( $q->have_posts() ) {
			$q->the_post();
			$out .= csap_card( get_the_ID() );
		}
		$out .= '</ul>';
		wp_reset_postdata();
		$out .= csap_pagination( $r['pg'], (int) $q->max_num_pages );
	} else {
		$out .= '<p class="csap-empty">' . esc_html__( 'No projects match these filters. Try removing one, or search for a different word.', 'csa-projects' ) . '</p>';
	}

	$out .= '</div>';
	return $out;
}
add_shortcode( 'csap_directory', 'csap_directory_shortcode' );

/**
 * One project card.
 */
function csap_card( $post_id ) {
	$taxes     = csap_taxonomies();
	$status    = get_post_meta( $post_id, '_csap_status', true );
	$org       = get_post_meta( $post_id, '_csap_org_name', true );
	$countries = wp_get_object_terms( $post_id, $taxes['country'], array( 'fields' => 'names' ) );
	$scales    = wp_get_object_terms( $post_id, $taxes['scale'], array( 'fields' => 'names' ) );
	$topics    = wp_get_object_terms( $post_id, $taxes['topic'], array( 'fields' => 'names' ) );
	$imported  = 'imported' === get_post_meta( $post_id, '_csap_source', true );
	$aim       = csap_localised( $post_id, 'aim' );
	$url       = csap_lang_url( get_permalink( $post_id ) );
	$title     = get_the_title( $post_id );

	$out = '<li class="csap-card">';
	if ( has_post_thumbnail( $post_id ) ) {
		$out .= '<div class="csap-card__img">' . get_the_post_thumbnail( $post_id, 'medium_large', array( 'alt' => '', 'loading' => 'lazy' ) ) . '</div>';
	} else {
		$out .= '<div class="csap-card__img csap-card__img--topic"><img src="' . esc_url( csap_topic_image_url( is_wp_error( $topics ) ? array() : $topics ) ) . '" alt="" loading="lazy" width="320" height="180"></div>';
	}
	$out .= '<div class="csap-card__body">';
	$out .= '<p class="csap-badges">';
	if ( $status ) {
		$out .= '<span class="csap-badge csap-badge--' . esc_attr( $status ) . '">' . esc_html( csap_label( 'status', $status ) ) . '</span>';
	}
	if ( $imported ) {
		$out .= '<span class="csap-badge csap-badge--imported">' . esc_html__( 'Imported', 'csa-projects' ) . '</span>';
	}
	$out .= '</p>';
	$out .= '<h3 class="csap-card__title"><a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a></h3>';
	if ( $org ) {
		$out .= '<p class="csap-card__org">' . esc_html( $org ) . '</p>';
	}
	if ( $aim ) {
		$out .= '<p class="csap-card__aim">' . esc_html( wp_trim_words( wp_strip_all_tags( $aim ), 24 ) ) . '</p>';
	}
	$where = array();
	if ( ! is_wp_error( $scales ) && in_array( 'global', $scales, true ) ) {
		$where[] = __( 'Anywhere in the world', 'csa-projects' );
	}
	if ( ! is_wp_error( $countries ) && $countries ) {
		$names = array_map( 'csap_country_name', $countries );
		sort( $names );
		$shown = array_slice( $names, 0, 3 );
		$more  = count( $names ) - count( $shown );
		$where[] = implode( ', ', $shown ) . ( $more > 0 ? ' ' . sprintf( /* translators: %d: number of further countries */ __( 'and %d more', 'csa-projects' ), $more ) : '' );
	}
	if ( $where ) {
		$out .= '<p class="csap-card__where"><span class="screen-reader-text">' . esc_html__( 'Where:', 'csa-projects' ) . ' </span>' . esc_html( implode( ' · ', $where ) ) . '</p>';
	}
	if ( ! is_wp_error( $topics ) && $topics ) {
		$out .= '<p class="csap-chips">';
		foreach ( array_slice( $topics, 0, 3 ) as $t ) {
			$out .= '<span class="csap-chip">' . esc_html( csap_label( 'topic', $t ) ) . '</span>';
		}
		$out .= '</p>';
	}
	$out .= '</div></li>';
	return $out;
}

function csap_pagination( $current, $max ) {
	if ( $max < 2 ) {
		return '';
	}
	$out = '<nav class="csap-pages" aria-label="' . esc_attr__( 'Pages', 'csa-projects' ) . '"><ul>';
	$window = array_unique( array_filter( array( 1, $current - 2, $current - 1, $current, $current + 1, $current + 2, $max ), function ( $n ) use ( $max ) {
		return $n >= 1 && $n <= $max;
	} ) );
	sort( $window );
	$prev = 0;
	if ( $current > 1 ) {
		$out .= '<li><a href="' . esc_url( add_query_arg( 'pg', $current - 1 ) ) . '" rel="prev">' . esc_html__( 'Previous', 'csa-projects' ) . '</a></li>';
	}
	foreach ( $window as $n ) {
		if ( $prev && $n > $prev + 1 ) {
			$out .= '<li class="csap-pages__gap" aria-hidden="true">…</li>';
		}
		if ( $n === $current ) {
			$out .= '<li><span aria-current="page">' . (int) $n . '</span></li>';
		} else {
			$out .= '<li><a href="' . esc_url( 1 === $n ? remove_query_arg( 'pg' ) : add_query_arg( 'pg', $n ) ) . '">' . (int) $n . '</a></li>';
		}
		$prev = $n;
	}
	if ( $current < $max ) {
		$out .= '<li><a href="' . esc_url( add_query_arg( 'pg', $current + 1 ) ) . '" rel="next">' . esc_html__( 'Next', 'csa-projects' ) . '</a></li>';
	}
	$out .= '</ul></nav>';
	return $out;
}

/**
 * Illustration shown when a project has no image of its own: the one for its first topic,
 * in the order of the topic list, or a general one.
 *
 * @param string[] $topics Topic keys of the project.
 */
function csap_topic_image_url( $topics ) {
	$key = 'other';
	foreach ( array_keys( csap_vocab_topic() ) as $t ) {
		if ( in_array( $t, (array) $topics, true ) ) {
			$key = $t;
			break;
		}
	}
	if ( ! is_readable( CSAP_DIR . 'assets/topics/' . $key . '.svg' ) ) {
		$key = 'other';
	}
	return CSAP_URL . 'assets/topics/' . $key . '.svg?ver=' . CSAP_VERSION;
}
