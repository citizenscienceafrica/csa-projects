<?php
/**
 * Public submission form: [csap_submit]
 *
 * Anyone can submit without an account. Every entry is saved as "pending" and waits for a moderator.
 * Spam protection: a hidden honeypot field, a minimum fill-in time, and a per-connection hourly limit
 * keyed on a salted hash of the network address (the address itself is never stored).
 */

defined( 'ABSPATH' ) || exit;

$GLOBALS['csap_form_state'] = null;

/**
 * Signed timestamp for the minimum-time check. Works with cached pages: an older stamp still passes.
 */
function csap_form_stamp() {
	// After a failed submission, keep the stamp from the first page load.
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	$posted = isset( $_POST['csap_t'] ) ? sanitize_text_field( wp_unslash( $_POST['csap_t'] ) ) : '';
	if ( $posted && csap_stamp_signed( $posted ) ) {
		return $posted;
	}
	$t = time();
	return $t . '.' . substr( hash_hmac( 'sha256', (string) $t, wp_salt( 'nonce' ) ), 0, 16 );
}

function csap_stamp_signed( $stamp ) {
	$parts = explode( '.', (string) $stamp );
	if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) ) {
		return false;
	}
	$expected = substr( hash_hmac( 'sha256', $parts[0], wp_salt( 'nonce' ) ), 0, 16 );
	return hash_equals( $expected, $parts[1] );
}

function csap_check_stamp( $stamp ) {
	if ( ! csap_stamp_signed( $stamp ) ) {
		return false;
	}
	return ( time() - (int) strtok( (string) $stamp, '.' ) ) >= 4;
}

function csap_client_hash() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) );
}

function csap_rate_limited( $count = false ) {
	$limit = max( 1, (int) csap_settings()['rate_limit'] );
	$key   = 'csap_rl_' . substr( csap_client_hash(), 0, 32 );
	$n     = (int) get_transient( $key );
	if ( $count ) {
		set_transient( $key, $n + 1, HOUR_IN_SECONDS );
		return false;
	}
	return $n >= $limit;
}

/**
 * Handle a POSTed submission before the page renders.
 */
function csap_handle_submission() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- anonymous form on cached pages; see file comment.
	if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) || empty( $_POST['csap_action'] ) || 'submit' !== $_POST['csap_action'] ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$raw    = isset( $_POST['csap'] ) && is_array( $_POST['csap'] ) ? wp_unslash( $_POST['csap'] ) : array();
	$hp     = isset( $_POST['csap_hp'] ) ? (string) wp_unslash( $_POST['csap_hp'] ) : '';
	$stamp  = isset( $_POST['csap_t'] ) ? (string) wp_unslash( $_POST['csap_t'] ) : '';
	$agree  = ! empty( $_POST['csap_agree'] );
	// phpcs:enable

	$back = remove_query_arg( 'csap_submitted', wp_get_referer() ? wp_get_referer() : home_url( add_query_arg( array() ) ) );

	// Honeypot filled: behave as if it worked, store nothing.
	if ( '' !== $hp ) {
		wp_safe_redirect( add_query_arg( 'csap_submitted', '1', $back ) );
		exit;
	}

	list( $values, $errors ) = csap_sanitize_input( $raw, 'public' );

	if ( ! csap_check_stamp( $stamp ) ) {
		$errors['_form'] = __( 'The form was sent too quickly. Please check your entries and send it again.', 'csa-projects' );
	}
	if ( csap_rate_limited() ) {
		$errors['_form'] = __( 'Too many submissions from this connection in the last hour. Please try again later.', 'csa-projects' );
	}
	if ( ! $agree ) {
		$errors['_agree'] = __( 'Please confirm the statement above the button.', 'csa-projects' );
	}

	// Optional image.
	$image = null;
	if ( ! empty( $_FILES['csap_image']['name'] ) ) {
		$file = $_FILES['csap_image']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( UPLOAD_ERR_OK !== (int) $file['error'] || (int) $file['size'] > 5 * MB_IN_BYTES ) {
			$errors['_image'] = __( 'The image could not be used. Use a JPEG, PNG or WebP file under 5 MB.', 'csa-projects' );
		} else {
			$info = @getimagesize( $file['tmp_name'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( ! $info || ! in_array( $info[2], array( IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP ), true ) ) {
				$errors['_image'] = __( 'The image could not be used. Use a JPEG, PNG or WebP file under 5 MB.', 'csa-projects' );
			} else {
				$image = $file;
			}
		}
	}

	if ( $errors ) {
		$GLOBALS['csap_form_state'] = array( 'values' => $values, 'errors' => $errors, 'agree' => $agree );
		return;
	}

	$post_id = wp_insert_post(
		array(
			'post_type'    => CSAP_PT,
			'post_status'  => 'pending',
			'post_title'   => $values['name'],
			'post_content' => wpautop( esc_html( $values['description'] ) ),
			'post_author'  => csap_default_author(),
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		$GLOBALS['csap_form_state'] = array(
			'values' => $values,
			'errors' => array( '_form' => __( 'Something went wrong while saving. Please try again.', 'csa-projects' ) ),
			'agree'  => $agree,
		);
		return;
	}

	$values['africa_led'] = csap_is_african( $values['org_country'] ) ? 'yes' : ( 'other' === $values['org_country'] ? 'no' : 'unknown' );
	csap_save_values( $post_id, $values );
	update_post_meta( $post_id, '_csap_source', 'submitted' );
	update_post_meta( $post_id, '_csap_submitted_lang', csap_current_lang() );
	update_post_meta( $post_id, '_csap_licence', csap_settings()['licence'] );

	if ( $image ) {
		csap_store_image( $image['tmp_name'], $post_id, $values['name'] );
	}

	csap_rate_limited( true );
	csap_notify_moderators( $post_id );
	csap_mail_submitter_receipt( $post_id );

	wp_safe_redirect( add_query_arg( 'csap_submitted', '1', $back ) . '#csap-form' );
	exit;
}
add_action( 'template_redirect', 'csap_handle_submission' );

/**
 * Submitted projects belong to the first administrator; pages show the lead organisation instead.
 */
function csap_default_author() {
	$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID', 'fields' => 'ID' ) );
	return $admins ? (int) $admins[0] : 0;
}

/**
 * Re-encode an image as JPEG (at most 1600 px), strip its metadata, attach it and make it the project image.
 *
 * @return int|false Attachment ID.
 */
function csap_store_image( $path, $post_id, $title, $credit = '' ) {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';

	$editor = wp_get_image_editor( $path );
	if ( is_wp_error( $editor ) ) {
		return false;
	}
	$editor->resize( 1600, 1600, false );
	$editor->set_quality( 82 );
	$uploads = wp_upload_dir();
	if ( ! empty( $uploads['error'] ) ) {
		return false;
	}
	$filename = wp_unique_filename( $uploads['path'], 'project-' . (int) $post_id . '.jpg' );
	$saved    = $editor->save( trailingslashit( $uploads['path'] ) . $filename, 'image/jpeg' );
	if ( is_wp_error( $saved ) ) {
		return false;
	}
	$att_id = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/jpeg',
			'post_title'     => sanitize_text_field( $title ),
			'post_status'    => 'inherit',
			'post_excerpt'   => sanitize_text_field( $credit ),
		),
		$saved['path'],
		$post_id
	);
	if ( is_wp_error( $att_id ) ) {
		return false;
	}
	wp_update_attachment_metadata( $att_id, wp_generate_attachment_metadata( $att_id, $saved['path'] ) );
	update_post_meta( $att_id, '_wp_attachment_image_alt', sanitize_text_field( $title ) );
	set_post_thumbnail( $post_id, $att_id );
	return $att_id;
}

/**
 * People who receive moderation emails.
 */
function csap_moderator_emails() {
	$list = array_filter( array_map( 'trim', explode( ',', (string) csap_settings()['notify_emails'] ) ), 'is_email' );
	if ( $list ) {
		return array_values( $list );
	}
	$users = get_users( array( 'role__in' => array( 'administrator', 'csap_moderator' ), 'fields' => array( 'user_email' ) ) );
	return array_values( array_unique( wp_list_pluck( $users, 'user_email' ) ) );
}

function csap_notify_moderators( $post_id ) {
	$to = csap_moderator_emails();
	if ( ! $to ) {
		return;
	}
	$p       = get_post( $post_id );
	$subject = sprintf( '[%s] New project for the platform: %s', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $p->post_title );
	$body    = "A new project was submitted and is waiting for review.\n\n"
		. 'Project: ' . $p->post_title . "\n"
		. 'Lead organisation: ' . get_post_meta( $post_id, '_csap_org_name', true ) . "\n"
		. 'Submitted by: ' . get_post_meta( $post_id, '_csap_submitter_name', true ) . ' <' . get_post_meta( $post_id, '_csap_submitter_email', true ) . ">\n\n"
		. "Review it here:\n" . admin_url( 'post.php?post=' . $post_id . '&action=edit' ) . "\n\n"
		. "All pending projects:\n" . admin_url( 'edit.php?post_type=' . CSAP_PT . '&post_status=pending' ) . "\n";
	wp_mail( $to, $subject, $body );
}

/**
 * Emails to the submitter are sent in the language they used on the form.
 */
function csap_with_lang( $lang, $callback ) {
	$langs  = csap_languages();
	$locale = isset( $langs[ $lang ] ) ? $langs[ $lang ]['locale'] : 'en_GB';
	unload_textdomain( 'csa-projects' );
	if ( 'en' !== $lang && is_readable( CSAP_DIR . 'languages/csa-projects-' . $locale . '.mo' ) ) {
		load_textdomain( 'csa-projects', CSAP_DIR . 'languages/csa-projects-' . $locale . '.mo' );
	}
	$result = call_user_func( $callback );
	csap_load_textdomain();
	return $result;
}

/**
 * Replies to submitter emails go to the moderators, not to the site's no-reply sender.
 */
function csap_reply_to_headers() {
	$to = csap_moderator_emails();
	$to = $to ? $to[0] : get_option( 'admin_email' );
	return is_email( $to ) ? array( 'Reply-To: ' . $to ) : array();
}

function csap_mail_submitter_receipt( $post_id ) {
	$email = get_post_meta( $post_id, '_csap_submitter_email', true );
	if ( ! is_email( $email ) ) {
		return;
	}
	$lang = get_post_meta( $post_id, '_csap_submitted_lang', true );
	$msg  = csap_with_lang(
		$lang,
		function () use ( $post_id ) {
			$p = get_post( $post_id );
			return array(
				/* translators: %s: project name */
				sprintf( __( 'We received your project: %s', 'csa-projects' ), $p->post_title ),
				sprintf(
					/* translators: 1: person's name, 2: project name */
					__( "Hello %1\$s,\n\nThank you for adding %2\$s to the Africa Citizen Science Project Platform. We check every entry before it appears, usually within a few days. We will write again when it is listed.\n\nCitizen Science Africa", 'csa-projects' ),
					get_post_meta( $post_id, '_csap_submitter_name', true ),
					$p->post_title
				),
			);
		}
	);
	wp_mail( $email, $msg[0], $msg[1], csap_reply_to_headers() );
}

/**
 * Tell the submitter when a submitted project is first published.
 */
function csap_on_publish( $new, $old, $post ) {
	if ( CSAP_PT !== $post->post_type || 'publish' !== $new || 'publish' === $old ) {
		return;
	}
	if ( 'submitted' !== get_post_meta( $post->ID, '_csap_source', true ) || get_post_meta( $post->ID, '_csap_listed_mail', true ) ) {
		return;
	}
	$email = get_post_meta( $post->ID, '_csap_submitter_email', true );
	if ( ! is_email( $email ) ) {
		return;
	}
	update_post_meta( $post->ID, '_csap_listed_mail', current_time( 'mysql' ) );
	$lang = get_post_meta( $post->ID, '_csap_submitted_lang', true );
	$msg  = csap_with_lang(
		$lang,
		function () use ( $post, $lang ) {
			$url = get_permalink( $post );
			if ( $lang && 'en' !== $lang ) {
				$url = add_query_arg( 'csap_lang', $lang, $url );
			}
			return array(
				/* translators: %s: project name */
				sprintf( __( 'Your project is now listed: %s', 'csa-projects' ), $post->post_title ),
				sprintf(
					/* translators: 1: person's name, 2: project name, 3: link */
					__( "Hello %1\$s,\n\n%2\$s is now listed on the Africa Citizen Science Project Platform:\n%3\$s\n\nTo change anything on the page, reply to this email.\n\nCitizen Science Africa", 'csa-projects' ),
					get_post_meta( $post->ID, '_csap_submitter_name', true ),
					$post->post_title,
					$url
				),
			);
		}
	);
	wp_mail( $email, $msg[0], $msg[1], csap_reply_to_headers() );
}
add_action( 'transition_post_status', 'csap_on_publish', 10, 3 );

/**
 * The form shortcode.
 */
function csap_submit_shortcode() {
	csap_enqueue_front();
	$out = csap_language_switcher();
	$out .= '<div class="csap csap-submit" id="csap-form">';

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! empty( $_GET['csap_submitted'] ) && empty( $GLOBALS['csap_form_state'] ) ) {
		$dir  = csap_settings()['directory_url'];
		$out .= '<div class="csap-notice csap-notice--ok" role="status"><h2>' . esc_html__( 'Thank you', 'csa-projects' ) . '</h2><p>'
			. esc_html__( 'We received your project. We check every entry before it appears, usually within a few days, and we will email you when it is listed.', 'csa-projects' )
			. '</p>';
		if ( $dir ) {
			$out .= '<p><a href="' . esc_url( csap_lang_url( $dir ) ) . '">' . esc_html__( 'Back to all projects', 'csa-projects' ) . '</a></p>';
		}
		$out .= '</div></div>';
		return $out;
	}

	$state  = $GLOBALS['csap_form_state'];
	$values = $state ? $state['values'] : array();
	$errors = $state ? $state['errors'] : array();
	$s      = csap_settings();

	if ( $errors ) {
		$out .= '<div class="csap-notice csap-notice--error" role="alert" tabindex="-1" id="csap-errors"><p><strong>' . esc_html__( 'Please correct the following:', 'csa-projects' ) . '</strong></p><ul>';
		foreach ( $errors as $k => $e ) {
			$target = '_' === $k[0] ? '' : 'csap-' . $k;
			$out   .= '<li>' . ( $target ? '<a href="#' . esc_attr( $target ) . '-wrap">' . esc_html( $e ) . '</a>' : esc_html( $e ) ) . '</li>';
		}
		$out .= '</ul></div>';
	}

	$action = remove_query_arg( 'csap_submitted' );
	$out   .= '<form class="csap-form" method="post" enctype="multipart/form-data" action="' . esc_url( $action ) . '#csap-form" novalidate>';
	$out   .= '<p class="csap-help">' . wp_kses_post( __( 'Fields marked <span class="csap-req">*</span> are required.', 'csa-projects' ) ) . '</p>';
	$out   .= csap_render_fields( $values, $errors, 'public' );

	$out .= '<fieldset class="csap-section"><legend>' . esc_html__( 'Image (optional)', 'csa-projects' ) . '</legend>';
	$out .= '<div class="csap-field' . ( isset( $errors['_image'] ) ? ' has-error' : '' ) . '"><label class="csap-label" for="csap-image">' . esc_html__( 'A photo or logo for the project page', 'csa-projects' ) . '</label>';
	$out .= '<p class="csap-help" id="csap-image-help">' . esc_html__( 'JPEG, PNG or WebP, under 5 MB. Only send a picture you have the right to share. Avoid pictures where people can be recognised unless they agreed.', 'csa-projects' ) . '</p>';
	$out .= '<input type="file" id="csap-image" name="csap_image" accept="image/jpeg,image/png,image/webp" aria-describedby="csap-image-help"></div></fieldset>';

	// Honeypot: hidden from people, filled by many bots.
	$out .= '<div class="csap-hp" aria-hidden="true"><label>Leave this empty <input type="text" name="csap_hp" tabindex="-1" autocomplete="off"></label></div>';
	$out .= '<input type="hidden" name="csap_t" value="' . esc_attr( csap_form_stamp() ) . '">';
	$out .= '<input type="hidden" name="csap_action" value="submit">';
	$out .= '<input type="hidden" name="csap_lang" value="' . esc_attr( csap_current_lang() ) . '">';

	$licence = $s['licence_url']
		? '<a href="' . esc_url( $s['licence_url'] ) . '" target="_blank" rel="noopener">' . esc_html( $s['licence'] ) . '</a>'
		: esc_html( $s['licence'] );
	$out .= '<div class="csap-field csap-agree' . ( isset( $errors['_agree'] ) ? ' has-error' : '' ) . '"><label class="csap-option"><input type="checkbox" name="csap_agree" value="1"' . checked( ! empty( $state['agree'] ), true, false ) . ' required> <span>'
		. sprintf(
			/* translators: %s: licence name, linked */
			wp_kses_post( __( 'I may share this information on behalf of the project, and I agree that it is published on the platform under %s. My name and email stay private.', 'csa-projects' ) ),
			$licence
		)
		. '</span></label></div>';

	$out .= '<p><button type="submit" class="csap-button">' . esc_html__( 'Send for review', 'csa-projects' ) . '</button></p>';
	$out .= '</form></div>';
	return $out;
}
add_shortcode( 'csap_submit', 'csap_submit_shortcode' );
