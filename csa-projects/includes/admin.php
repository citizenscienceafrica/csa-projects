<?php
/**
 * Admin: edit screen, list columns, rejection, settings.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Edit screen ---------- */

add_action(
	'add_meta_boxes_' . CSAP_PT,
	function () {
		add_meta_box( 'csap_details', __( 'Project details', 'csa-projects' ), 'csap_metabox', CSAP_PT, 'normal', 'high' );
		add_meta_box( 'csap_moderation', __( 'Submission', 'csa-projects' ), 'csap_metabox_moderation', CSAP_PT, 'side', 'high' );
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$screen = get_current_screen();
		if ( $screen && CSAP_PT === $screen->post_type ) {
			wp_enqueue_style( 'csa-projects-admin', CSAP_URL . 'assets/csap.css', array(), CSAP_VERSION );
			wp_enqueue_script( 'csa-projects', CSAP_URL . 'assets/csap.js', array(), CSAP_VERSION, true );
		}
	}
);

function csap_metabox( $post ) {
	wp_nonce_field( 'csap_save', 'csap_nonce' );
	$values = csap_get_values( $post->ID );
	echo '<div class="csap csap-admin">';
	echo '<p class="description">' . esc_html__( 'The project name is the title above, and the description is the main text box.', 'csa-projects' ) . '</p>';
	echo csap_render_fields( $values, array(), 'admin' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in renderer.
	echo '<div class="csap-field"><label class="csap-label" for="csap-africa_led">' . esc_html__( 'Lead organisation based in Africa', 'csa-projects' ) . '</label><select id="csap-africa_led" name="csap[africa_led]">';
	foreach ( csap_vocab_africa_led() as $k => $label ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $values['africa_led'] ? $values['africa_led'] : 'unknown', $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select></div></div>';
}

function csap_metabox_moderation( $post ) {
	$source = get_post_meta( $post->ID, '_csap_source', true );
	if ( 'imported' === $source ) {
		$url    = get_post_meta( $post->ID, '_csap_eu_url', true );
		$reason = get_post_meta( $post->ID, '_csap_import_reason', true );
		echo '<p>' . esc_html__( 'Imported from the European Citizen Science Platform.', 'csa-projects' ) . '</p>';
		if ( $reason ) {
			/* translators: %s: reason code */
			echo '<p>' . esc_html( sprintf( __( 'Matched because: %s', 'csa-projects' ), csap_import_reason_label( $reason ) ) ) . '</p>';
		}
		if ( $url ) {
			echo '<p><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Original entry', 'csa-projects' ) . '</a></p>';
		}
		return;
	}
	$name  = get_post_meta( $post->ID, '_csap_submitter_name', true );
	$email = get_post_meta( $post->ID, '_csap_submitter_email', true );
	if ( ! $name && ! $email ) {
		echo '<p>' . esc_html__( 'Added by an editor.', 'csa-projects' ) . '</p>';
		return;
	}
	echo '<p><strong>' . esc_html__( 'Submitted by', 'csa-projects' ) . '</strong><br>' . esc_html( $name ) . '<br><a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a></p>';
	$lang = get_post_meta( $post->ID, '_csap_submitted_lang', true );
	if ( $lang ) {
		$langs = csap_languages();
		/* translators: %s: language name */
		echo '<p>' . esc_html( sprintf( __( 'Form language: %s', 'csa-projects' ), isset( $langs[ $lang ] ) ? $langs[ $lang ]['label'] : $lang ) ) . '</p>';
	}
	echo '<p class="description">' . esc_html__( 'Private. Never shown on the site or in the export.', 'csa-projects' ) . '</p>';
	if ( 'publish' !== $post->post_status ) {
		echo '<p class="description">' . esc_html__( 'Publishing the project emails the submitter that it is listed.', 'csa-projects' ) . '</p>';
		echo '<p><a class="button" href="' . esc_url( csap_reject_url( $post->ID ) ) . '">' . esc_html__( 'Reject…', 'csa-projects' ) . '</a></p>';
	}
}

function csap_import_reason_label( $reason ) {
	$labels = array(
		'country'      => __( 'lists an African country', 'csa-projects' ),
		'organisation' => __( 'an organisation is based in Africa', 'csa-projects' ),
		'location'     => __( 'its mapped area is in Africa', 'csa-projects' ),
		'global'       => __( 'open to anyone in the world', 'csa-projects' ),
		'text'         => __( 'its text mentions Africa or an African country', 'csa-projects' ),
	);
	return isset( $labels[ $reason ] ) ? $labels[ $reason ] : $reason;
}

add_action(
	'save_post_' . CSAP_PT,
	function ( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( empty( $_POST['csap_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['csap_nonce'] ), 'csap_save' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$raw = isset( $_POST['csap'] ) && is_array( $_POST['csap'] ) ? wp_unslash( $_POST['csap'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		list( $values ) = csap_sanitize_input( $raw, 'admin' );
		$values['africa_led'] = isset( $raw['africa_led'] ) ? sanitize_key( $raw['africa_led'] ) : 'unknown';
		csap_save_values( $post_id, $values );
		if ( ! get_post_meta( $post_id, '_csap_source', true ) ) {
			update_post_meta( $post_id, '_csap_source', 'submitted' );
			update_post_meta( $post_id, '_csap_licence', csap_settings()['licence'] );
		}
	},
	10,
	2
);

/* ---------- List screen ---------- */

add_filter(
	'manage_' . CSAP_PT . '_posts_columns',
	function ( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['csap_org']     = __( 'Lead organisation', 'csa-projects' );
				$new['csap_where']   = __( 'Where', 'csa-projects' );
				$new['csap_status']  = __( 'Project status', 'csa-projects' );
				$new['csap_source']  = __( 'Source', 'csa-projects' );
			}
		}
		return $new;
	}
);

add_action(
	'manage_' . CSAP_PT . '_posts_custom_column',
	function ( $col, $post_id ) {
		switch ( $col ) {
			case 'csap_org':
				echo esc_html( get_post_meta( $post_id, '_csap_org_name', true ) );
				if ( 'yes' === get_post_meta( $post_id, '_csap_africa_led', true ) ) {
					echo '<br><span class="description">' . esc_html__( 'Led from Africa', 'csa-projects' ) . '</span>';
				}
				break;
			case 'csap_where':
				$scales = wp_get_object_terms( $post_id, 'csap_scale', array( 'fields' => 'names' ) );
				$c      = wp_get_object_terms( $post_id, 'csap_country', array( 'fields' => 'names' ) );
				$bits   = array();
				if ( ! is_wp_error( $scales ) && in_array( 'global', $scales, true ) ) {
					$bits[] = __( 'Global', 'csa-projects' );
				}
				if ( ! is_wp_error( $c ) && $c ) {
					$bits[] = implode( ', ', array_slice( $c, 0, 6 ) ) . ( count( $c ) > 6 ? '…' : '' );
				}
				echo esc_html( implode( ' · ', $bits ) );
				break;
			case 'csap_status':
				echo esc_html( csap_label( 'status', get_post_meta( $post_id, '_csap_status', true ) ) );
				break;
			case 'csap_source':
				$src = get_post_meta( $post_id, '_csap_source', true );
				echo esc_html( 'imported' === $src ? __( 'Imported', 'csa-projects' ) : __( 'Submitted', 'csa-projects' ) );
				if ( 'imported' === $src ) {
					$r = get_post_meta( $post_id, '_csap_import_reason', true );
					if ( $r ) {
						echo '<br><span class="description">' . esc_html( csap_import_reason_label( $r ) ) . '</span>';
					}
				}
				break;
		}
	},
	10,
	2
);

add_action(
	'restrict_manage_posts',
	function ( $post_type ) {
		if ( CSAP_PT !== $post_type ) {
			return;
		}
		$cur = isset( $_GET['csap_source'] ) ? sanitize_key( $_GET['csap_source'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		echo '<select name="csap_source"><option value="">' . esc_html__( 'All sources', 'csa-projects' ) . '</option>';
		echo '<option value="submitted"' . selected( $cur, 'submitted', false ) . '>' . esc_html__( 'Submitted', 'csa-projects' ) . '</option>';
		echo '<option value="imported"' . selected( $cur, 'imported', false ) . '>' . esc_html__( 'Imported', 'csa-projects' ) . '</option></select>';
	}
);

add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || CSAP_PT !== $q->get( 'post_type' ) ) {
			return;
		}
		$src = isset( $_GET['csap_source'] ) ? sanitize_key( $_GET['csap_source'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( in_array( $src, array( 'submitted', 'imported' ), true ) ) {
			$q->set( 'meta_query', array( array( 'key' => '_csap_source', 'value' => $src ) ) );
		}
	}
);

add_filter(
	'post_row_actions',
	function ( $actions, $post ) {
		if ( CSAP_PT === $post->post_type && 'pending' === $post->post_status && current_user_can( 'delete_post', $post->ID ) ) {
			$actions['csap_reject'] = '<a href="' . esc_url( csap_reject_url( $post->ID ) ) . '">' . esc_html__( 'Reject', 'csa-projects' ) . '</a>';
		}
		return $actions;
	},
	10,
	2
);

/**
 * Pending count next to the menu item.
 */
add_action(
	'admin_menu',
	function () {
		global $menu;
		$count = (int) wp_count_posts( CSAP_PT )->pending;
		if ( ! $count || ! is_array( $menu ) ) {
			return;
		}
		foreach ( $menu as $i => $item ) {
			if ( isset( $item[2] ) && 'edit.php?post_type=' . CSAP_PT === $item[2] ) {
				$menu[ $i ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . $count . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
	},
	99
);

/* ---------- Rejection ---------- */

function csap_reject_url( $post_id ) {
	return wp_nonce_url( admin_url( 'edit.php?post_type=' . CSAP_PT . '&page=csap-reject&post=' . (int) $post_id ), 'csap_reject_' . (int) $post_id );
}

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=' . CSAP_PT, __( 'Reject project', 'csa-projects' ), '', 'edit_others_csa_projects', 'csap-reject', 'csap_reject_page' );
		remove_submenu_page( 'edit.php?post_type=' . CSAP_PT, 'csap-reject' );
		add_submenu_page( 'edit.php?post_type=' . CSAP_PT, __( 'Platform settings', 'csa-projects' ), __( 'Settings', 'csa-projects' ), 'manage_options', 'csap-settings', 'csap_settings_page' );
	}
);

function csap_reject_page() {
	$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$post    = get_post( $post_id );
	if ( ! $post || CSAP_PT !== $post->post_type || ! current_user_can( 'delete_post', $post_id ) ) {
		wp_die( esc_html__( 'Project not found.', 'csa-projects' ) );
	}
	check_admin_referer( 'csap_reject_' . $post_id );

	if ( isset( $_POST['csap_reject_go'] ) ) {
		$reason = isset( $_POST['csap_reason'] ) ? sanitize_textarea_field( wp_unslash( $_POST['csap_reason'] ) ) : '';
		$email  = get_post_meta( $post_id, '_csap_submitter_email', true );
		if ( ! empty( $_POST['csap_notify'] ) && is_email( $email ) ) {
			$lang = get_post_meta( $post_id, '_csap_submitted_lang', true );
			$msg  = csap_with_lang(
				$lang,
				function () use ( $post, $post_id, $reason ) {
					return array(
						/* translators: %s: project name */
						sprintf( __( 'About your project: %s', 'csa-projects' ), $post->post_title ),
						sprintf(
							/* translators: 1: person's name, 2: project name */
							__( "Hello %1\$s,\n\nThank you for submitting %2\$s. We are not able to list it on the Africa Citizen Science Project Platform.", 'csa-projects' ),
							get_post_meta( $post_id, '_csap_submitter_name', true ),
							$post->post_title
						) . ( $reason ? "\n\n" . $reason : '' ) . "\n\n" . __( 'You are welcome to reply to this email.', 'csa-projects' ) . "\n\nCitizen Science Africa",
					);
				}
			);
			wp_mail( $email, $msg[0], $msg[1], csap_reply_to_headers() );
		}
		update_post_meta( $post_id, '_csap_rejected', current_time( 'mysql' ) );
		wp_trash_post( $post_id );
		echo '<div class="wrap"><h1>' . esc_html__( 'Project rejected', 'csa-projects' ) . '</h1><p>' . esc_html__( 'The project was moved to the bin.', 'csa-projects' ) . '</p><p><a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=' . CSAP_PT . '&post_status=pending' ) ) . '">' . esc_html__( 'Back to pending projects', 'csa-projects' ) . '</a></p></div>';
		return;
	}

	echo '<div class="wrap"><h1>' . esc_html( sprintf( /* translators: %s: project name */ __( 'Reject: %s', 'csa-projects' ), $post->post_title ) ) . '</h1>';
	echo '<form method="post"><p><label for="csap_reason">' . esc_html__( 'Reason, sent to the submitter (optional)', 'csa-projects' ) . '</label><br><textarea id="csap_reason" name="csap_reason" rows="5" class="large-text"></textarea></p>';
	echo '<p><label><input type="checkbox" name="csap_notify" value="1" checked> ' . esc_html__( 'Email the submitter', 'csa-projects' ) . '</label></p>';
	echo '<p><button class="button button-primary" name="csap_reject_go" value="1">' . esc_html__( 'Reject and move to the bin', 'csa-projects' ) . '</button> <a class="button" href="' . esc_url( get_edit_post_link( $post_id ) ) . '">' . esc_html__( 'Cancel', 'csa-projects' ) . '</a></p></form></div>';
}

/* ---------- Settings ---------- */

add_action(
	'admin_init',
	function () {
		register_setting(
			'csap_settings',
			'csap_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => function ( $in ) {
					$cur = csap_settings();
					$in  = is_array( $in ) ? $in : array();
					return array(
						'licence'          => sanitize_text_field( isset( $in['licence'] ) ? $in['licence'] : $cur['licence'] ),
						'licence_url'      => esc_url_raw( isset( $in['licence_url'] ) ? $in['licence_url'] : '' ),
						'notify_emails'    => implode( ', ', array_filter( array_map( 'sanitize_email', explode( ',', isset( $in['notify_emails'] ) ? $in['notify_emails'] : '' ) ), 'is_email' ) ),
						'rate_limit'       => max( 1, min( 100, (int) ( isset( $in['rate_limit'] ) ? $in['rate_limit'] : 5 ) ) ),
						'per_page'         => max( 6, min( 96, (int) ( isset( $in['per_page'] ) ? $in['per_page'] : 24 ) ) ),
						'submit_page_url'  => esc_url_raw( isset( $in['submit_page_url'] ) ? $in['submit_page_url'] : '' ),
						'directory_url'    => esc_url_raw( isset( $in['directory_url'] ) ? $in['directory_url'] : '' ),
						'image_in_content' => empty( $in['image_in_content'] ) ? 0 : 1,
					);
				},
			)
		);
	}
);

function csap_settings_page() {
	$s        = csap_settings();
	$resolved = $s;
	$raw      = get_option( 'csap_settings', array() );
	// Show only addresses typed here; the pages created on activation appear as placeholders.
	$s['directory_url']   = isset( $raw['directory_url'] ) ? $raw['directory_url'] : '';
	$s['submit_page_url'] = isset( $raw['submit_page_url'] ) ? $raw['submit_page_url'] : '';
	echo '<div class="wrap"><h1>' . esc_html__( 'Platform settings', 'csa-projects' ) . '</h1>';
	settings_errors();
	echo '<form method="post" action="options.php">';
	settings_fields( 'csap_settings' );
	$row = function ( $key, $label, $help = '', $type = 'text' ) use ( $s, $resolved ) {
		echo '<tr><th scope="row"><label for="csap-s-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( 'checkbox' === $type ) {
			echo '<input type="checkbox" id="csap-s-' . esc_attr( $key ) . '" name="csap_settings[' . esc_attr( $key ) . ']" value="1"' . checked( $s[ $key ], 1, false ) . '>';
		} else {
			$ph = ( 'url' === $type && '' === $s[ $key ] ) ? ' placeholder="' . esc_attr( $resolved[ $key ] ) . '"' : '';
			echo '<input type="' . esc_attr( $type ) . '" class="regular-text" id="csap-s-' . esc_attr( $key ) . '" name="csap_settings[' . esc_attr( $key ) . ']" value="' . esc_attr( $s[ $key ] ) . '"' . $ph . '>';
		}
		if ( $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	};
	echo '<table class="form-table" role="presentation">';
	$row( 'directory_url', __( 'Platform page', 'csa-projects' ), __( 'The page with [csap_directory]. Leave empty to use the page created on activation.', 'csa-projects' ), 'url' );
	$row( 'submit_page_url', __( 'Submission page', 'csa-projects' ), __( 'The page with [csap_submit]. Leave empty to use the page created on activation.', 'csa-projects' ), 'url' );
	$row( 'notify_emails', __( 'Moderation emails go to', 'csa-projects' ), __( 'Comma-separated. Leave empty to send them to all administrators and platform moderators.', 'csa-projects' ) );
	$row( 'licence', __( 'Licence for submitted listings', 'csa-projects' ), __( 'Shown on the form and on each submitted project page.', 'csa-projects' ) );
	$row( 'licence_url', __( 'Licence link', 'csa-projects' ), '', 'url' );
	$row( 'rate_limit', __( 'Submissions per connection per hour', 'csa-projects' ), '', 'number' );
	$row( 'per_page', __( 'Projects per platform page', 'csa-projects' ), '', 'number' );
	$row( 'image_in_content', __( 'Show the project image inside the page text', 'csa-projects' ), __( 'Tick this if the theme does not show the featured image on project pages.', 'csa-projects' ), 'checkbox' );
	echo '</table>';
	submit_button();
	echo '</form>';

	$api = rest_url( 'csa-projects/v1/projects' );
	echo '<h2>' . esc_html__( 'Shortcodes', 'csa-projects' ) . '</h2><p><code>[csap_directory]</code> <code>[csap_submit]</code> <code>[csap_language]</code></p>';
	echo '<h2>' . esc_html__( 'Open export (PPSR Core)', 'csa-projects' ) . '</h2><p><a href="' . esc_url( $api ) . '">' . esc_html( $api ) . '</a><br><a href="' . esc_url( add_query_arg( 'format', 'csv', $api ) ) . '">' . esc_html( add_query_arg( 'format', 'csv', $api ) ) . '</a></p>';
	echo '</div>';
}

/**
 * Warn when the directory or submission page is missing, for example because a page already existed at /projects/.
 */
add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s       = csap_settings();
		$missing = array();
		if ( '' === $s['directory_url'] ) {
			$missing[] = '[csap_directory]';
		}
		if ( '' === $s['submit_page_url'] ) {
			$missing[] = '[csap_submit]';
		}
		if ( ! $missing ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>CSA Projects:</strong> ' . esc_html(
			sprintf(
				/* translators: %s: shortcodes */
				__( 'No page is set for %s. A page may already have existed at the address the plugin wanted to use, so it created nothing there. Put the shortcode on the page you want and enter its address in the platform settings.', 'csa-projects' ),
				implode( ', ', $missing )
			)
		) . ' <a href="' . esc_url( admin_url( 'edit.php?post_type=' . CSAP_PT . '&page=csap-settings' ) ) . '">' . esc_html__( 'Platform settings', 'csa-projects' ) . '</a></p></div>';
	}
);
