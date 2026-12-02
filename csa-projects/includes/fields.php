<?php
/**
 * Project fields: definitions, reading, validation, saving and form rendering.
 * The public form and the admin meta box share this code.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Field definitions, in form order.
 *
 * store: title | content | meta | tax | private
 */
function csap_fields() {
	return array(
		'name'          => array( 'type' => 'text', 'store' => 'title', 'max' => 200, 'required' => true, 'section' => 'project',
			'label' => __( 'Project name', 'csa-projects' ) ),
		'aim'           => array( 'type' => 'text', 'store' => 'meta', 'max' => 300, 'required' => true, 'section' => 'project',
			'label' => __( 'Aim in one sentence', 'csa-projects' ),
			'help'  => __( 'What the project wants to find out or change.', 'csa-projects' ) ),
		'description'   => array( 'type' => 'textarea', 'store' => 'content', 'max' => 6000, 'required' => true, 'section' => 'project', 'rows' => 8,
			'label' => __( 'Description', 'csa-projects' ),
			'help'  => __( 'What the project does, who runs it, and what happens to the results.', 'csa-projects' ) ),
		'topic'         => array( 'type' => 'checkboxes', 'store' => 'tax', 'vocab' => 'topic', 'required' => true, 'max_items' => 3, 'section' => 'project',
			'label' => __( 'Topics', 'csa-projects' ),
			'help'  => __( 'Choose up to three.', 'csa-projects' ) ),
		'status'        => array( 'type' => 'select', 'store' => 'meta', 'vocab' => 'status', 'required' => true, 'section' => 'project',
			'label' => __( 'Status', 'csa-projects' ) ),
		'start_date'    => array( 'type' => 'date', 'store' => 'meta', 'section' => 'project',
			'label' => __( 'Start date', 'csa-projects' ) ),
		'end_date'      => array( 'type' => 'date', 'store' => 'meta', 'section' => 'project',
			'label' => __( 'End date', 'csa-projects' ),
			'help'  => __( 'Leave empty if the project is ongoing.', 'csa-projects' ) ),

		'scale'         => array( 'type' => 'select', 'store' => 'tax', 'vocab' => 'scale', 'required' => true, 'section' => 'where',
			'label' => __( 'Who can take part', 'csa-projects' ) ),
		'country'       => array( 'type' => 'checkboxes', 'store' => 'tax', 'vocab' => 'country', 'section' => 'where', 'long' => true,
			'label' => __( 'Countries where people can take part', 'csa-projects' ),
			'help'  => __( 'Required unless anyone in the world can take part.', 'csa-projects' ) ),
		'locality'      => array( 'type' => 'text', 'store' => 'meta', 'max' => 300, 'section' => 'where',
			'label' => __( 'Place', 'csa-projects' ),
			'help'  => __( 'For example a city, river, lake or park.', 'csa-projects' ) ),

		'task'          => array( 'type' => 'checkboxes', 'store' => 'tax', 'vocab' => 'task', 'section' => 'join',
			'label' => __( 'What volunteers do', 'csa-projects' ) ),
		'how'           => array( 'type' => 'textarea', 'store' => 'meta', 'max' => 3000, 'required' => true, 'section' => 'join', 'rows' => 5,
			'label' => __( 'How to take part', 'csa-projects' ),
			'help'  => __( 'The first steps for a new volunteer.', 'csa-projects' ) ),
		'equipment'     => array( 'type' => 'textarea', 'store' => 'meta', 'max' => 1500, 'section' => 'join', 'rows' => 3,
			'label' => __( 'Equipment needed', 'csa-projects' ) ),
		'difficulty'    => array( 'type' => 'select', 'store' => 'meta', 'vocab' => 'difficulty', 'section' => 'join',
			'label' => __( 'Difficulty', 'csa-projects' ) ),
		'language'      => array( 'type' => 'checkboxes', 'store' => 'tax', 'vocab' => 'language', 'required' => true, 'section' => 'join',
			'label' => __( 'Languages volunteers can take part in', 'csa-projects' ) ),
		'lang_other'    => array( 'type' => 'text', 'store' => 'meta', 'max' => 200, 'section' => 'join',
			'label' => __( 'Other languages', 'csa-projects' ) ),
		'tech'          => array( 'type' => 'checkboxes', 'store' => 'tax', 'vocab' => 'tech', 'required' => true, 'section' => 'join',
			'label' => __( 'Technology needed', 'csa-projects' ),
			'help'  => __( 'Tick everything that applies.', 'csa-projects' ) ),

		'org_name'      => array( 'type' => 'text', 'store' => 'meta', 'max' => 200, 'required' => true, 'section' => 'org',
			'label' => __( 'Lead organisation', 'csa-projects' ) ),
		'org_country'   => array( 'type' => 'select', 'store' => 'meta', 'vocab' => 'org_country', 'required' => true, 'section' => 'org',
			'label' => __( 'Country where the lead organisation is based', 'csa-projects' ) ),
		'website'       => array( 'type' => 'url', 'store' => 'meta', 'max' => 300, 'section' => 'org',
			'label' => __( 'Project website', 'csa-projects' ) ),
		'contact_email' => array( 'type' => 'email', 'store' => 'meta', 'max' => 200, 'section' => 'org',
			'label' => __( 'Public contact email', 'csa-projects' ),
			'help'  => __( 'An organisation or project address, not a personal one. It is shown on the project page.', 'csa-projects' ) ),
		'contact_url'   => array( 'type' => 'url', 'store' => 'meta', 'max' => 300, 'section' => 'org',
			'label' => __( 'Contact page', 'csa-projects' ),
			'help'  => __( 'Give a website, a contact email or a contact page, so volunteers can reach you.', 'csa-projects' ) ),

		'submitter_name'  => array( 'type' => 'text', 'store' => 'private', 'max' => 200, 'required' => true, 'section' => 'you',
			'label' => __( 'Your name', 'csa-projects' ) ),
		'submitter_email' => array( 'type' => 'email', 'store' => 'private', 'max' => 200, 'required' => true, 'section' => 'you',
			'label' => __( 'Your email', 'csa-projects' ),
			'help'  => __( 'Used only to tell you when the project is listed, or to ask a question about it. Never shown.', 'csa-projects' ) ),
	);
}

function csap_sections() {
	return array(
		'project' => __( 'The project', 'csa-projects' ),
		'where'   => __( 'Where', 'csa-projects' ),
		'join'    => __( 'Taking part', 'csa-projects' ),
		'org'     => __( 'Organisation and contact', 'csa-projects' ),
		'you'     => __( 'About you (private)', 'csa-projects' ),
	);
}

/**
 * Options for a field's vocabulary.
 */
function csap_field_options( $field ) {
	if ( 'org_country' === $field['vocab'] ) {
		return csap_vocab_country() + array( 'other' => __( 'Outside Africa', 'csa-projects' ) );
	}
	return call_user_func( 'csap_vocab_' . $field['vocab'] );
}

/**
 * Read every field of a project.
 */
function csap_get_values( $post_id ) {
	$post   = get_post( $post_id );
	$values = array();
	$taxes  = csap_taxonomies();
	foreach ( csap_fields() as $key => $f ) {
		switch ( $f['store'] ) {
			case 'title':
				$values[ $key ] = $post ? $post->post_title : '';
				break;
			case 'content':
				$values[ $key ] = $post ? $post->post_content : '';
				break;
			case 'tax':
				$terms          = wp_get_object_terms( $post_id, $taxes[ $key ], array( 'fields' => 'names' ) );
				$values[ $key ] = is_wp_error( $terms ) ? array() : $terms;
				if ( 'select' === $f['type'] ) {
					$values[ $key ] = $values[ $key ] ? reset( $values[ $key ] ) : '';
				}
				break;
			default:
				$values[ $key ] = (string) get_post_meta( $post_id, '_csap_' . $key, true );
		}
	}
	$values['africa_led'] = (string) get_post_meta( $post_id, '_csap_africa_led', true );
	$values['source']     = (string) get_post_meta( $post_id, '_csap_source', true );
	return $values;
}

/**
 * Validate and clean raw input.
 *
 * @param array  $raw     Unslashed input.
 * @param string $context public | admin.
 * @return array [ values, errors ]
 */
function csap_sanitize_input( $raw, $context = 'public' ) {
	$values = array();
	$errors = array();
	foreach ( csap_fields() as $key => $f ) {
		if ( 'admin' === $context && in_array( $f['store'], array( 'title', 'content', 'private' ), true ) ) {
			continue;
		}
		$in  = isset( $raw[ $key ] ) ? $raw[ $key ] : '';
		$max = isset( $f['max'] ) ? $f['max'] : 0;
		switch ( $f['type'] ) {
			case 'checkboxes':
				$opts = csap_field_options( $f );
				$in   = is_array( $in ) ? array_map( 'strval', $in ) : array();
				$val  = array_values( array_intersect( $in, array_map( 'strval', array_keys( $opts ) ) ) );
				if ( ! empty( $f['max_items'] ) && count( $val ) > $f['max_items'] ) {
					/* translators: 1: field name, 2: number */
					$errors[ $key ] = sprintf( __( '%1$s: choose no more than %2$d.', 'csa-projects' ), $f['label'], $f['max_items'] );
					$val            = array_slice( $val, 0, $f['max_items'] );
				}
				break;
			case 'select':
				$opts = csap_field_options( $f );
				$val  = is_string( $in ) && isset( $opts[ $in ] ) ? $in : '';
				break;
			case 'textarea':
				$val = sanitize_textarea_field( is_string( $in ) ? $in : '' );
				break;
			case 'url':
				$val = is_string( $in ) ? trim( $in ) : '';
				// An email address typed in a web-address field. Without this check it became
				// "https://name@example.org", which passes as a web address with a user name.
				$as_email = preg_replace( '#^mailto:#i', '', $val );
				if ( '' !== $val && is_email( $as_email ) ) {
					if ( 'contact_url' === $key && isset( $values['contact_email'] ) && '' === $values['contact_email'] && empty( $errors['contact_email'] ) ) {
						$values['contact_email'] = sanitize_email( $as_email );
					} else {
						/* translators: %s: field name */
						$errors[ $key ] = sprintf( __( '%s: enter a full web address.', 'csa-projects' ), $f['label'] );
					}
					$val = '';
					break;
				}
				if ( '' !== $val && ! preg_match( '#^https?://#i', $val ) ) {
					$val = 'https://' . $val;
				}
				$val = '' === $val ? '' : esc_url_raw( $val, array( 'http', 'https' ) );
				$host = '' === $val ? '' : (string) wp_parse_url( $val, PHP_URL_HOST );
				$user = '' === $val ? null : wp_parse_url( $val, PHP_URL_USER );
				if ( is_string( $in ) && '' !== trim( $in ) && ( '' === $val || ! filter_var( $val, FILTER_VALIDATE_URL ) || false === strpos( $host, '.' ) || null !== $user ) ) {
					/* translators: %s: field name */
					$errors[ $key ] = sprintf( __( '%s: enter a full web address.', 'csa-projects' ), $f['label'] );
				}
				break;
			case 'email':
				$val = sanitize_email( is_string( $in ) ? $in : '' );
				if ( is_string( $in ) && '' !== trim( $in ) && ! is_email( $val ) ) {
					/* translators: %s: field name */
					$errors[ $key ] = sprintf( __( '%s: enter a valid email address.', 'csa-projects' ), $f['label'] );
				}
				break;
			case 'date':
				$val = is_string( $in ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $in ) ? $in : '';
				break;
			default:
				$val = sanitize_text_field( is_string( $in ) ? $in : '' );
		}
		if ( $max && is_string( $val ) && mb_strlen( $val ) > $max ) {
			/* translators: 1: field name, 2: number of characters */
			$errors[ $key ] = sprintf( __( '%1$s: use no more than %2$d characters.', 'csa-projects' ), $f['label'], $max );
			$val            = mb_substr( $val, 0, $max );
		}
		if ( 'public' === $context && ! empty( $f['required'] ) && ( '' === $val || array() === $val ) && empty( $errors[ $key ] ) ) {
			/* translators: %s: field name */
			$errors[ $key ] = sprintf( __( '%s is required.', 'csa-projects' ), $f['label'] );
		}
		$values[ $key ] = $val;
	}

	// Cross-field rules.
	if ( 'public' === $context ) {
		if ( 'global' !== $values['scale'] && empty( $values['country'] ) && empty( $errors['country'] ) ) {
			$errors['country'] = __( 'Choose at least one country, or say that anyone in the world can take part.', 'csa-projects' );
		}
		if ( '' === $values['website'] && '' === $values['contact_email'] && '' === $values['contact_url'] && empty( $errors['contact_url'] ) ) {
			$errors['contact_url'] = __( 'Give a website, a contact email or a contact page, so volunteers can reach you.', 'csa-projects' );
		}
	}
	if ( $values['start_date'] && $values['end_date'] && $values['end_date'] < $values['start_date'] ) {
		$errors['end_date'] = __( 'The end date is before the start date.', 'csa-projects' );
	}

	return array( $values, $errors );
}

/**
 * Save cleaned values (meta and taxonomies) to a project.
 */
function csap_save_values( $post_id, $values ) {
	$taxes = csap_taxonomies();
	foreach ( csap_fields() as $key => $f ) {
		if ( ! array_key_exists( $key, $values ) ) {
			continue;
		}
		$val = $values[ $key ];
		switch ( $f['store'] ) {
			case 'tax':
				wp_set_object_terms( $post_id, array_values( array_filter( (array) $val, 'strlen' ) ), $taxes[ $key ], false );
				break;
			case 'meta':
			case 'private':
				if ( '' === $val ) {
					delete_post_meta( $post_id, '_csap_' . $key );
				} else {
					update_post_meta( $post_id, '_csap_' . $key, $val );
				}
				break;
		}
	}
	if ( isset( $values['africa_led'] ) && in_array( $values['africa_led'], array( 'yes', 'no', 'unknown' ), true ) ) {
		update_post_meta( $post_id, '_csap_africa_led', $values['africa_led'] );
	}
	csap_sync_rank( $post_id );
}

/**
 * Render form fields grouped in sections.
 *
 * @param array  $values  Current values.
 * @param array  $errors  Errors keyed by field.
 * @param string $context public | admin.
 */
function csap_render_fields( $values, $errors = array(), $context = 'public' ) {
	$fields   = csap_fields();
	$sections = csap_sections();
	$out      = '';
	foreach ( $sections as $skey => $stitle ) {
		$inner = '';
		foreach ( $fields as $key => $f ) {
			if ( $f['section'] !== $skey ) {
				continue;
			}
			if ( 'admin' === $context && in_array( $f['store'], array( 'title', 'content', 'private' ), true ) ) {
				continue;
			}
			$inner .= csap_render_field( $key, $f, isset( $values[ $key ] ) ? $values[ $key ] : '', isset( $errors[ $key ] ) ? $errors[ $key ] : '', $context );
		}
		if ( '' === $inner ) {
			continue;
		}
		$out .= '<fieldset class="csap-section csap-section--' . esc_attr( $skey ) . '"><legend>' . esc_html( $stitle ) . '</legend>' . $inner . '</fieldset>';
	}
	return $out;
}

function csap_render_field( $key, $f, $value, $error, $context ) {
	$id       = 'csap-' . $key;
	$name     = 'csap[' . $key . ']';
	$required = ( 'public' === $context && ! empty( $f['required'] ) );
	$req_mark = $required ? ' <span class="csap-req" aria-hidden="true">*</span>' : '';
	$help_id  = $id . '-help';
	$err_id   = $id . '-error';
	$describe = array();
	if ( ! empty( $f['help'] ) ) {
		$describe[] = $help_id;
	}
	if ( $error ) {
		$describe[] = $err_id;
	}
	$aria = $describe ? ' aria-describedby="' . esc_attr( implode( ' ', $describe ) ) . '"' : '';
	if ( $error ) {
		$aria .= ' aria-invalid="true"';
	}

	$html = '<div class="csap-field csap-field--' . esc_attr( $f['type'] ) . ( $error ? ' has-error' : '' ) . '" id="' . esc_attr( $id ) . '-wrap">';

	if ( 'checkboxes' === $f['type'] ) {
		$opts  = csap_field_options( $f );
		$value = (array) $value;
		$html .= '<fieldset' . $aria . '><legend class="csap-label">' . esc_html( $f['label'] ) . $req_mark . '</legend>';
		if ( ! empty( $f['help'] ) ) {
			$html .= '<p class="csap-help" id="' . esc_attr( $help_id ) . '">' . esc_html( $f['help'] ) . '</p>';
		}
		if ( ! empty( $f['long'] ) ) {
			$html .= '<input type="search" class="csap-optfilter" data-csap-filter="' . esc_attr( $id ) . '-opts" placeholder="' . esc_attr__( 'Type to filter the list', 'csa-projects' ) . '" aria-label="' . esc_attr__( 'Filter the list', 'csa-projects' ) . '">';
		}
		$html .= '<div class="csap-options' . ( ! empty( $f['long'] ) ? ' csap-options--long' : '' ) . '" id="' . esc_attr( $id ) . '-opts">';
		foreach ( $opts as $ok => $ol ) {
			$checked = in_array( (string) $ok, array_map( 'strval', $value ), true ) ? ' checked' : '';
			$html   .= '<label class="csap-option"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $ok ) . '"' . $checked . '> <span>' . esc_html( $ol ) . '</span></label>';
		}
		$html .= '</div></fieldset>';
	} else {
		$html .= '<label class="csap-label" for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . $req_mark . '</label>';
		if ( ! empty( $f['help'] ) ) {
			$html .= '<p class="csap-help" id="' . esc_attr( $help_id ) . '">' . esc_html( $f['help'] ) . '</p>';
		}
		$req   = $required ? ' required' : '';
		$max   = ! empty( $f['max'] ) ? ' maxlength="' . (int) $f['max'] . '"' : '';
		switch ( $f['type'] ) {
			case 'textarea':
				$html .= '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="' . (int) ( isset( $f['rows'] ) ? $f['rows'] : 4 ) . '"' . $max . $req . $aria . '>' . esc_textarea( $value ) . '</textarea>';
				break;
			case 'select':
				$html .= '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $req . $aria . '>';
				$html .= '<option value="">' . esc_html__( 'Choose…', 'csa-projects' ) . '</option>';
				foreach ( csap_field_options( $f ) as $ok => $ol ) {
					$html .= '<option value="' . esc_attr( $ok ) . '"' . selected( (string) $value, (string) $ok, false ) . '>' . esc_html( $ol ) . '</option>';
				}
				$html .= '</select>';
				break;
			default:
				$type  = in_array( $f['type'], array( 'url', 'email', 'date' ), true ) ? $f['type'] : 'text';
				$extra = 'email' === $type ? ' autocomplete="email"' : ( 'url' === $type ? ' inputmode="url" placeholder="https://"' : '' );
				if ( 'submitter_name' === $key ) {
					$extra = ' autocomplete="name"';
				}
				$html .= '<input type="' . esc_attr( 'url' === $type ? 'text' : $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . $max . $req . $extra . $aria . '>';
		}
	}
	if ( $error ) {
		$html .= '<p class="csap-error" id="' . esc_attr( $err_id ) . '">' . esc_html( $error ) . '</p>';
	}
	$html .= '</div>';
	return $html;
}
