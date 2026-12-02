<?php
/**
 * Public export in PPSR Core terms (Project Metadata Model), as JSON or CSV.
 *
 *   /wp-json/csa-projects/v1/projects
 *   /wp-json/csa-projects/v1/projects?format=csv
 *   /wp-json/csa-projects/v1/projects/123
 *
 * PMM attribute names are used where they exist; fields specific to this directory use the "csa_" prefix.
 * Submitter names and emails are never exported.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'csa-projects/v1',
			'/projects',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => 'csap_rest_list',
				'args'                => array(
					'format'  => array( 'type' => 'string', 'enum' => array( 'json', 'csv' ), 'default' => 'json' ),
					'country' => array( 'type' => 'string' ),
					'source'  => array( 'type' => 'string', 'enum' => array( 'submitted', 'imported' ) ),
				),
			)
		);
		register_rest_route(
			'csa-projects/v1',
			'/projects/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => 'csap_rest_one',
			)
		);
	}
);

/**
 * PMM status vocabulary.
 */
function csap_pmm_status( $status ) {
	$map = array(
		'active'              => 'active',
		'periodically_active' => 'active',
		'not_started'         => 'planned',
		'on_hold'             => 'on hold',
		'completed'           => 'completed',
		'abandoned'           => 'abandoned',
	);
	return isset( $map[ $status ] ) ? $map[ $status ] : '';
}

function csap_pmm_record( $post_id ) {
	$v   = csap_get_values( $post_id );
	$p   = get_post( $post_id );
	$img = get_the_post_thumbnail_url( $post_id, 'large' );
	$rec = array(
		'projectId'                          => 'csa-project-' . $post_id,
		'projectDateCreated'                 => get_post_time( 'c', true, $p ),
		'projectLastUpdatedDate'             => get_post_modified_time( 'c', true, $p ),
		'projectName'                        => $p->post_title,
		'projectAim'                         => wp_strip_all_tags( $v['aim'] ),
		'projectDescription'                 => trim( wp_strip_all_tags( $p->post_content ) ),
		'projectStatus'                      => csap_pmm_status( $v['status'] ),
		'projectStartDate'                   => $v['start_date'],
		'projectEndDate'                     => $v['end_date'],
		'projectScienceType'                 => array_values( (array) $v['topic'] ),
		'difficultyLevel'                    => $v['difficulty'],
		'hasTag'                             => array_values( (array) $v['tech'] ),
		'projectUrl'                         => $v['website'] ? $v['website'] : get_permalink( $post_id ),
		'projectLocality'                    => $v['locality'],
		'language'                           => 'en',
		'projectResponsiblePartyName'        => $v['org_name'],
		'projectResponsiblePartyContactEmail'=> $v['contact_email'],
		'projectMedia'                       => $img ? array( array( 'projectMediaType' => 'image', 'projectMediaFile' => $img, 'projectMediaCredit' => (string) get_post_field( 'post_excerpt', get_post_thumbnail_id( $post_id ) ) ) ) : array(),
		'csa_countries'                      => array_values( (array) $v['country'] ),
		'csa_geographicScale'                => array_values( wp_get_object_terms( $post_id, csap_taxonomies()['scale'], array( 'fields' => 'names' ) ) ),
		'csa_participationTasks'             => array_values( (array) $v['task'] ),
		'csa_participationLanguages'         => array_values( (array) $v['language'] ),
		'csa_participationLanguagesOther'    => $v['lang_other'],
		'csa_technologyNeeded'               => array_values( (array) $v['tech'] ),
		'csa_leadOrganisationCountry'        => 'other' === $v['org_country'] ? '' : $v['org_country'],
		'csa_africaLed'                      => $v['africa_led'] ? $v['africa_led'] : 'unknown',
		'csa_contactPage'                    => $v['contact_url'],
		'csa_howToTakePart'                  => trim( wp_strip_all_tags( $v['how'] ) ),
		'csa_equipment'                      => trim( wp_strip_all_tags( $v['equipment'] ) ),
		'csa_directoryUrl'                   => get_permalink( $post_id ),
		'csa_source'                         => $v['source'] ? $v['source'] : 'submitted',
		'csa_sourceUrl'                      => (string) get_post_meta( $post_id, '_csap_eu_url', true ),
		'csa_licence'                        => 'imported' === $v['source'] ? '' : (string) get_post_meta( $post_id, '_csap_licence', true ),
	);
	return $rec;
}

function csap_rest_list( WP_REST_Request $req ) {
	$args = array(
		'post_type'      => CSAP_PT,
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'ID',
		'order'          => 'ASC',
		'fields'         => 'ids',
	);
	$country = strtoupper( (string) $req->get_param( 'country' ) );
	if ( $country && preg_match( '/^[A-Z]{2}$/', $country ) ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'csap_country', 'field' => 'name', 'terms' => $country ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	if ( $req->get_param( 'source' ) ) {
		$args['meta_query'] = array( array( 'key' => '_csap_source', 'value' => $req->get_param( 'source' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	$ids     = get_posts( $args );
	$records = array_map( 'csap_pmm_record', $ids );

	if ( 'csv' === $req->get_param( 'format' ) ) {
		$fh = fopen( 'php://temp', 'w+' );
		fwrite( $fh, "\xEF\xBB\xBF" ); // UTF-8 byte order mark, for spreadsheet programs.
		$cols = $records ? array_keys( $records[0] ) : array_keys( csap_pmm_record_template() );
		fputcsv( $fh, $cols );
		foreach ( $records as $rec ) {
			$row = array();
			foreach ( $cols as $c ) {
				$val = $rec[ $c ];
				if ( 'projectMedia' === $c ) {
					$val = $val ? $val[0]['projectMediaFile'] : '';
				}
				$row[] = is_array( $val ) ? implode( '; ', $val ) : $val;
			}
			fputcsv( $fh, $row );
		}
		rewind( $fh );
		$csv = stream_get_contents( $fh );
		fclose( $fh );
		add_filter(
			'rest_pre_serve_request',
			function ( $served ) use ( $csv ) {
				if ( ! headers_sent() ) {
					header( 'Content-Type: text/csv; charset=utf-8' );
					header( 'Content-Disposition: attachment; filename="csa-projects-' . gmdate( 'Y-m-d' ) . '.csv"' );
				}
				echo $csv; // phpcs:ignore WordPress.Security.EscapeOutput
				return true;
			}
		);
		return new WP_REST_Response( null, 200 );
	}

	return new WP_REST_Response(
		array(
			'standard'  => 'PPSR Core Project Metadata Model (https://core.citizenscience.org/docs/project/core-attributes); csa_ fields are specific to this platform',
			'generated' => gmdate( 'c' ),
			'count'     => count( $records ),
			'projects'  => $records,
		),
		200
	);
}

function csap_pmm_record_template() {
	return array_fill_keys( array( 'projectId', 'projectName' ), '' );
}

function csap_rest_one( WP_REST_Request $req ) {
	$id = (int) $req['id'];
	$p  = get_post( $id );
	if ( ! $p || CSAP_PT !== $p->post_type || 'publish' !== $p->post_status ) {
		return new WP_Error( 'not_found', 'Project not found.', array( 'status' => 404 ) );
	}
	return new WP_REST_Response( csap_pmm_record( $id ), 200 );
}
