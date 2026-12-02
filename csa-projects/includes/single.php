<?php
/**
 * Project pages. The theme's single template is used; this adds the project details around the description.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Text field in the interface language when an imported translation exists, otherwise the stored text.
 *
 * @param string $field aim | description | how | equipment.
 */
function csap_localised( $post_id, $field ) {
	$lang = csap_current_lang();
	$i18n = get_post_meta( $post_id, '_csap_i18n', true );
	if ( 'en' !== $lang && is_array( $i18n ) && ! empty( $i18n[ $lang ][ $field ] ) ) {
		return $i18n[ $lang ][ $field ];
	}
	if ( 'description' === $field ) {
		return get_post_field( 'post_content', $post_id );
	}
	return (string) get_post_meta( $post_id, '_csap_' . $field, true );
}

/**
 * Format stored text: imported HTML is filtered; plain text gets paragraphs.
 */
function csap_format_text( $text ) {
	$text = (string) $text;
	if ( '' === trim( $text ) ) {
		return '';
	}
	if ( $text === wp_strip_all_tags( $text ) ) {
		return wpautop( esc_html( $text ) );
	}
	return wp_kses_post( wpautop( $text ) );
}

function csap_single_content( $content ) {
	if ( ! is_singular( CSAP_PT ) || ! in_the_loop() || ! is_main_query() || get_the_ID() !== get_queried_object_id() ) {
		return $content;
	}
	csap_enqueue_front();
	$id     = get_the_ID();
	$v      = csap_get_values( $id );
	$s      = csap_settings();
	$taxes  = csap_taxonomies();
	$lang   = csap_current_lang();
	$i18n   = get_post_meta( $id, '_csap_i18n', true );

	// Imported entries may have a French text from the source platform.
	if ( 'en' !== $lang && is_array( $i18n ) && ! empty( $i18n[ $lang ]['description'] ) ) {
		$content = csap_format_text( $i18n[ $lang ]['description'] );
	}

	/*
	 * Page header and margins. The site's block theme shows neither a title nor a featured image
	 * on project pages, so the plugin supplies them with the theme's own heading and section styles.
	 * Return false from the csap_page_header filter on a theme that shows them itself.
	 */
	$header = (bool) apply_filters( 'csap_page_header', true );
	$out    = '';
	if ( $header ) {
		$out .= '<section class="wp-block-group csa-interior-hero"><div class="wp-block-group csa-interior-hero__body">';
		$out .= '<p class="csa-eyebrow csa-eyebrow--blue">' . esc_html__( 'Project', 'csa-projects' ) . '</p>';
		$out .= '<h1 class="wp-block-heading csa-interior-hero__h1">' . esc_html( get_the_title( $id ) ) . '</h1>';
		$out .= '</div></section>';
		$out .= '<section class="wp-block-group csa-section"><div class="wp-block-group csa-wide">';
	}
	$out .= csap_language_switcher();
	$out .= '<div class="csap csap-single">';

	$out .= '<p class="csap-badges">';
	if ( $v['status'] ) {
		$out .= '<span class="csap-badge csap-badge--' . esc_attr( $v['status'] ) . '">' . esc_html( csap_label( 'status', $v['status'] ) ) . '</span>';
	}
	if ( 'imported' === $v['source'] ) {
		$out .= '<span class="csap-badge csap-badge--imported">' . esc_html__( 'Imported', 'csa-projects' ) . '</span>';
	}
	if ( 'yes' === $v['africa_led'] ) {
		$out .= '<span class="csap-badge csap-badge--africa">' . esc_html__( 'Led from Africa', 'csa-projects' ) . '</span>';
	}
	$out .= '</p>';

	$aim = csap_localised( $id, 'aim' );
	if ( $aim ) {
		$out .= '<p class="csap-aim">' . esc_html( wp_strip_all_tags( $aim ) ) . '</p>';
	}

	if ( ( $s['image_in_content'] || $header ) && has_post_thumbnail( $id ) ) {
		$out .= '<figure class="csap-figure">' . get_the_post_thumbnail( $id, 'large' );
		$credit = get_post_field( 'post_excerpt', get_post_thumbnail_id( $id ) );
		if ( $credit ) {
			$out .= '<figcaption>' . esc_html( $credit ) . '</figcaption>';
		}
		$out .= '</figure>';
	}

	// Actions.
	$actions = '';
	if ( $v['website'] ) {
		$actions .= '<a class="csap-button" href="' . esc_url( $v['website'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Visit the project website', 'csa-projects' ) . '</a>';
	}
	if ( $v['contact_email'] ) {
		$actions .= '<a class="csap-button csap-button--secondary" href="' . esc_url( 'mailto:' . antispambot( $v['contact_email'] ) ) . '">' . esc_html__( 'Email the project', 'csa-projects' ) . '</a>';
	} elseif ( $v['contact_url'] ) {
		$actions .= '<a class="csap-button csap-button--secondary" href="' . esc_url( $v['contact_url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Contact the project', 'csa-projects' ) . '</a>';
	}
	if ( $actions ) {
		$out .= '<p class="csap-actions">' . $actions . '</p>';
	}

	$out .= '<h2>' . esc_html__( 'About the project', 'csa-projects' ) . '</h2>' . $content;

	$how = csap_localised( $id, 'how' );
	if ( $how ) {
		$out .= '<h2>' . esc_html__( 'How to take part', 'csa-projects' ) . '</h2>' . csap_format_text( $how );
	}
	$equipment = csap_localised( $id, 'equipment' );
	if ( $equipment ) {
		$out .= '<h2>' . esc_html__( 'Equipment needed', 'csa-projects' ) . '</h2>' . csap_format_text( $equipment );
	}

	// Details.
	$rows = array();
	if ( $v['org_name'] ) {
		$org = esc_html( $v['org_name'] );
		if ( $v['org_country'] && 'other' !== $v['org_country'] ) {
			$org .= ' (' . esc_html( csap_country_name( $v['org_country'] ) ) . ')';
		}
		$rows[ __( 'Lead organisation', 'csa-projects' ) ] = $org;
	}
	$where = array();
	$scales = wp_get_object_terms( $id, $taxes['scale'], array( 'fields' => 'names' ) );
	if ( ! is_wp_error( $scales ) ) {
		foreach ( $scales as $sc ) {
			$where[] = esc_html( csap_label( 'scale', $sc ) );
		}
	}
	if ( $v['country'] ) {
		$names = array_map( 'csap_country_name', (array) $v['country'] );
		sort( $names );
		$where[] = esc_html( implode( ', ', $names ) );
	}
	if ( $v['locality'] ) {
		$where[] = esc_html( $v['locality'] );
	}
	if ( $where ) {
		$rows[ __( 'Where', 'csa-projects' ) ] = implode( '<br>', $where );
	}
	$lists = array(
		'topic'    => __( 'Topics', 'csa-projects' ),
		'task'     => __( 'What volunteers do', 'csa-projects' ),
		'language' => __( 'Languages', 'csa-projects' ),
		'tech'     => __( 'Technology needed', 'csa-projects' ),
	);
	foreach ( $lists as $key => $label ) {
		$items = array_map(
			function ( $k ) use ( $key ) {
				return csap_label( $key, $k );
			},
			(array) $v[ $key ]
		);
		if ( 'language' === $key && $v['lang_other'] ) {
			$items[] = $v['lang_other'];
		}
		if ( $items ) {
			$rows[ $label ] = esc_html( implode( ', ', $items ) );
		}
	}
	if ( $v['difficulty'] ) {
		$rows[ __( 'Difficulty', 'csa-projects' ) ] = esc_html( csap_label( 'difficulty', $v['difficulty'] ) );
	}
	$dates = array();
	if ( $v['start_date'] ) {
		/* translators: %s: date */
		$dates[] = sprintf( __( 'Started %s', 'csa-projects' ), date_i18n( get_option( 'date_format' ), strtotime( $v['start_date'] ) ) );
	}
	if ( $v['end_date'] ) {
		/* translators: %s: date */
		$dates[] = sprintf( __( 'Ended %s', 'csa-projects' ), date_i18n( get_option( 'date_format' ), strtotime( $v['end_date'] ) ) );
	}
	if ( $dates ) {
		$rows[ __( 'Dates', 'csa-projects' ) ] = esc_html( implode( ' · ', $dates ) );
	}
	if ( $rows ) {
		$out .= '<h2>' . esc_html__( 'Details', 'csa-projects' ) . '</h2><dl class="csap-details">';
		foreach ( $rows as $dt => $dd ) {
			$out .= '<div><dt>' . esc_html( $dt ) . '</dt><dd>' . $dd . '</dd></div>';
		}
		$out .= '</dl>';
	}

	// Provenance.
	$out .= '<footer class="csap-source">';
	if ( 'imported' === $v['source'] ) {
		$src = get_post_meta( $id, '_csap_eu_url', true );
		$out .= '<p>' . sprintf(
			/* translators: %s: linked name of the source platform */
			esc_html__( 'This entry was imported from the %s. Details may have changed since.', 'csa-projects' ),
			$src ? '<a href="' . esc_url( $src ) . '" target="_blank" rel="noopener">' . esc_html__( 'European Citizen Science Platform', 'csa-projects' ) . '</a>' : esc_html__( 'European Citizen Science Platform', 'csa-projects' )
		) . '</p>';
	} else {
		$lic = get_post_meta( $id, '_csap_licence', true );
		if ( $lic ) {
			/* translators: %s: licence name */
			$out .= '<p>' . esc_html( sprintf( __( 'Listing text published under %s.', 'csa-projects' ), $lic ) ) . '</p>';
		}
	}
	/* translators: %s: date */
	$out .= '<p>' . esc_html( sprintf( __( 'Last updated %s', 'csa-projects' ), get_the_modified_date( '', $id ) ) ) . '</p>';
	if ( $s['directory_url'] ) {
		$out .= '<p><a href="' . esc_url( csap_lang_url( $s['directory_url'] ) ) . '">' . esc_html__( 'Back to all projects', 'csa-projects' ) . '</a></p>';
	}
	$out .= '</footer></div>';
	if ( $header ) {
		$out .= '</div></section>';
	}
	return $out;
}
add_filter( 'the_content', 'csap_single_content', 20 );

/**
 * On project pages, show the lead organisation where the theme shows a post's author.
 */
function csap_author_name( $name ) {
	$post = get_post();
	if ( $post && CSAP_PT === $post->post_type && ! is_admin() ) {
		$org = get_post_meta( $post->ID, '_csap_org_name', true );
		if ( $org ) {
			return $org;
		}
	}
	return $name;
}
add_filter( 'the_author', 'csap_author_name' );
add_filter( 'get_the_author_display_name', 'csap_author_name' );
