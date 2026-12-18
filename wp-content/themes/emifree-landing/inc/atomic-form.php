<?php
/**
 * Elementor Pro "atomic form" contact bridge.
 *
 * The classic homepage contact form (template-parts/partials/contact-form.php
 * + assets/js/sections/contact.js + emifree_handle_contact_submit()) stays
 * exactly as it is — /en/ and /de/ keep running on it until the Elementor
 * page is live. This file adds the *server side* of the Elementor Pro
 * atomic form that lives on the Elementor landing page (post 72 and its
 * German sibling, post 135).
 *
 * What the Pro atomic form gives us and what it does NOT:
 *
 *   - The atomic form posts to admin-ajax.php?action=elementor_pro_atomic_forms_send_form
 *     with the fields as form_fields[i][id|type|label|name|value].
 *   - It HAS a spam filter: elementor_pro/atomic_forms/spam_check
 *     (atomic-form-controller.php). Returning true aborts the submission.
 *   - It has NO honeypot field type. The only built-in spam protection is
 *     Akismet, and that prop only exists in the schema when the Akismet
 *     plugin is installed AND an API key is configured
 *     (modules/atomic-form/classes/akismet.php: is_akismet_active()).
 *     Neither is true on this site, so the Pro form is protected by our
 *     own checks, which are:
 *       1. timing window (emifree_ts, EMIFREE_CONTACT_MIN_SECONDS/MAX_SECONDS)
 *       2. per-IP rate limit (3/hour, transient keyed by SHA-256 of the IP)
 *     The timestamp input is injected at runtime by
 *     assets/js/sections/atomic-form.js; this file only *checks* it.
 *   - Source-product tracking IS back. The product CTAs link to
 *     /<lang>/?quote=<slug>#contact; assets/js/sections/atomic-form.js
 *     reads the parameter, prefills the message textarea with the
 *     starter sentence of the page language and adds a hidden
 *     emifree_quote field that carries a data-interaction-id — the way
 *     Elementor collects the fields it posts. The slug therefore travels
 *     with the submission even when the visitor deletes the prefilled
 *     text.
 *     Server-side the slug is whitelisted against the keys of
 *     emifree_contact_prefill_messages() and the product is added to the
 *     e-mail: a "Source product: <label>" line in the body (through the
 *     elementor_pro/atomic_forms/email_message filter) and the label in
 *     the subject (through the wp_mail filter — the atomic form's
 *     e-mail action has no subject filter).
 *   - The subject is a fixed string plus the source product; the
 *     visitor's name is in the body.
 *
 * @package emifree-landing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Form-name prefixes that identify "our" atomic contact forms.
 *
 * The Elementor form-name is server-side truth (it lives in the element
 * settings), so the spam checks cannot be bypassed by a bot that simply
 * omits our hidden fields — a submission without emifree_ts is rejected
 * as "ts_missing" instead.
 *
 * One list, one place: every check that asks "is this our form?" — the
 * antispam guard and the ?quote= attribution — goes through it, and the
 * very same list is handed to the client (emifreeAtomicForm.namePrefixes,
 * see emifree_enqueue_atomic_form_script() below), so the browser and
 * the server can never disagree about which forms are ours.
 *
 * Both language variants of the landing page are in it:
 *   - "Emifree Contact (EN)" — the English form on post 72
 *   - "Emifree Kontakt (DE)" — the German form on post 135
 * The German form was missing from this list, which left /de/ without the
 * timestamp, without the timing guard and without the rate limit (card
 * 1.2). The Elementor documents themselves are untouched — the names
 * above are read from the live form settings.
 *
 * @return string[] Form-name prefixes.
 */
function emifree_atomic_form_name_prefixes() {
	return array(
		'Emifree Contact',
		'Emifree Kontakt',
	);
}

/**
 * Source of truth for the ?quote=<slug> prefill.
 *
 * One map for both forms:
 *   - the classic form (contact.js reads window.emifreeContact.prefillMessages)
 *   - the Pro atomic form (assets/js/sections/atomic-form.js reads
 *     window.emifreeAtomicForm.prefillMessages, and the server whitelists
 *     the slug against the keys of this very map)
 *
 * @return array slug => lang => array( label, message )
 */
function emifree_contact_prefill_messages() {
	return array(
		'mechanical'    => array(
			'en' => array(
				'label'   => 'Mechanical Filtration',
				'message' => 'I would like a quote for Mechanical Filtration.',
			),
			'de' => array(
				'label'   => 'Mechanische Filtration',
				'message' => 'Ich möchte ein Angebot für Mechanische Filtration anfordern.',
			),
		),
		'electrostatic' => array(
			'en' => array(
				'label'   => 'Electrostatic Filtration',
				'message' => 'I would like a quote for Electrostatic Filtration.',
			),
			'de' => array(
				'label'   => 'Elektrostatische Filtration',
				'message' => 'Ich möchte ein Angebot für Elektrostatische Filtration anfordern.',
			),
		),
		'dust'          => array(
			'en' => array(
				'label'   => 'Dust Filtration',
				'message' => 'I would like a quote for Dust Filtration.',
			),
			'de' => array(
				'label'   => 'Staubfiltration',
				'message' => 'Ich möchte ein Angebot für Staubfiltration anfordern.',
			),
		),
	);
}

/* -------------------------------------------------------------------------
 * Tier 1 antispam — shared core
 * ---------------------------------------------------------------------- */

/**
 * Run the shared Tier-1 checks against an explicit timestamp.
 *
 * Shared by the classic AJAX handler (which reads $_POST) and the atomic
 * form spam filter (which reads the submitted form fields). Keeping one
 * implementation means the two paths can never drift apart.
 *
 * The classic form adds its own honeypot check on top of this core — see
 * emifree_check_contact_antispam() in functions.php.
 *
 * @param string $ts_raw Value of the timestamp field (seconds since epoch).
 * @return true|WP_Error true = pass, WP_Error = rejected.
 */
function emifree_contact_antispam_core( $ts_raw ) {
	$min_seconds = defined( 'EMIFREE_CONTACT_MIN_SECONDS' ) ? (int) EMIFREE_CONTACT_MIN_SECONDS : 3;
	$max_seconds = defined( 'EMIFREE_CONTACT_MAX_SECONDS' ) ? (int) EMIFREE_CONTACT_MAX_SECONDS : 3600;
	$ts_raw      = is_string( $ts_raw ) ? $ts_raw : '';
	$ts          = ctype_digit( $ts_raw ) ? (int) $ts_raw : 0;
	if ( ! $ts ) {
		return new WP_Error(
			'ts_missing',
			__( 'Submission could not be processed. Please try again.', 'emifree-theme' ),
			array( 'status' => 400 )
		);
	}
	$elapsed = time() - $ts;
	if ( $elapsed < $min_seconds || $elapsed > $max_seconds ) {
		return new WP_Error(
			'ts_out_of_range',
			__( 'Submission could not be processed. Please try again.', 'emifree-theme' ),
			array( 'status' => 400 )
		);
	}

	$ip_raw   = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';
	$ip_clean = trim( $ip_raw );
	if ( '' !== $ip_clean ) {
		$rate_max    = defined( 'EMIFREE_CONTACT_RATE_MAX' )    ? (int) EMIFREE_CONTACT_RATE_MAX    : 3;
		$rate_window = defined( 'EMIFREE_CONTACT_RATE_WINDOW' ) ? (int) EMIFREE_CONTACT_RATE_WINDOW : HOUR_IN_SECONDS;
		$rate_key    = 'emifree_contact_ip_' . hash( 'sha256', $ip_clean );
		$rate_count  = (int) get_transient( $rate_key );
		if ( $rate_count >= $rate_max ) {
			return new WP_Error(
				'rate_limited',
				__( 'Too many submissions from your network. Please try again later.', 'emifree-theme' ),
				array( 'status' => 429 )
			);
		}
		// Increment after the check so the Nth submission itself counts.
		set_transient( $rate_key, $rate_count + 1, $rate_window );
	}

	return true;
}

/* -------------------------------------------------------------------------
 * Atomic form: spam filter
 * ---------------------------------------------------------------------- */

/**
 * Is this atomic form one of ours?
 *
 * @param array $widget_settings Resolved settings of the form element.
 * @return bool
 */
function emifree_atomic_form_is_ours( $widget_settings ) {
	if ( ! is_array( $widget_settings ) ) {
		return false;
	}
	$name = isset( $widget_settings['form-name'] ) ? (string) $widget_settings['form-name'] : '';
	if ( '' === $name ) {
		return false;
	}
	foreach ( emifree_atomic_form_name_prefixes() as $prefix ) {
		if ( 0 === strpos( $name, $prefix ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Elementor Pro atomic form spam filter.
 *
 * Enforces the timing window + the per-IP rate limit on the Pro path.
 * The Pro form has no honeypot field type and no Akismet (plugin and API
 * key are both missing), so these two checks are what stands between the
 * form and an open relay.
 *
 * @param bool  $spam           Current spam verdict.
 * @param array $form_fields    Submitted fields (id/type/label/name/value).
 * @param array $widget_settings Resolved settings of the form element.
 * @param int   $post_id        Document id.
 * @return bool
 */
function emifree_atomic_form_spam_check( $spam, $form_fields, $widget_settings, $post_id = 0 ) {
	if ( $spam ) {
		return $spam;
	}
	if ( ! is_array( $form_fields ) ) {
		return $spam;
	}
	if ( ! emifree_atomic_form_is_ours( $widget_settings ) ) {
		return $spam;
	}

	// The timestamp is injected at runtime by assets/js/sections/atomic-form.js.
	// A bot that posts the form without emifree_ts is rejected as
	// "ts_missing"; a bot that posts it immediately is rejected as
	// "ts_out_of_range"; a burst is rejected as "rate_limited".
	$ts = '';
	foreach ( $form_fields as $field ) {
		if ( ! is_array( $field ) ) {
			continue;
		}
		if ( 'emifree_ts' !== ( $field['name'] ?? '' ) ) {
			continue;
		}
		$value = $field['value'] ?? '';
		$ts    = is_array( $value ) ? '' : (string) $value;
		break;
	}

	$result = emifree_contact_antispam_core( $ts );
	if ( is_wp_error( $result ) ) {
		// Log the reason for diagnostics; the visitor only ever sees the
		// generic "flagged as spam" message from Elementor Pro.
		if ( function_exists( 'error_log' ) ) {
			error_log( 'emifree atomic form rejected: ' . $result->get_error_code() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
		return true;
	}

	return false;
}
add_filter( 'elementor_pro/atomic_forms/spam_check', 'emifree_atomic_form_spam_check', 10, 4 );

/* -------------------------------------------------------------------------
 * Atomic form: source-product attribution (?quote=<slug>)
 * ---------------------------------------------------------------------- */

/**
 * Sanitise a source-product slug and whitelist it.
 *
 * The whitelist is the key set of emifree_contact_prefill_messages() —
 * the same map the client prefills from, so the two can never disagree
 * about what a slug means. An unknown slug is ignored.
 *
 * @param mixed $raw Raw slug.
 * @return string Slug, or '' when it is not one of ours.
 */
function emifree_atomic_form_quote_slug( $raw ) {
	if ( is_array( $raw ) ) {
		return '';
	}
	$slug = sanitize_key( (string) $raw );
	if ( '' === $slug ) {
		return '';
	}
	$map = emifree_contact_prefill_messages();

	return isset( $map[ $slug ] ) ? $slug : '';
}

/**
 * The source-product slug in a list of submitted fields.
 *
 * @param array $fields Submitted fields (id|type|label|name|value).
 * @return string Slug, or '' when the submission carries none.
 */
function emifree_atomic_form_quote_slug_from_fields( $fields ) {
	if ( ! is_array( $fields ) ) {
		return '';
	}
	foreach ( $fields as $field ) {
		if ( ! is_array( $field ) ) {
			continue;
		}
		if ( 'emifree_quote' !== ( $field['name'] ?? '' ) ) {
			continue;
		}

		return emifree_atomic_form_quote_slug( $field['value'] ?? '' );
	}

	return '';
}

/**
 * The source-product slug in the form data the e-mail action receives.
 *
 * Elementor keys the form data by the field id, which is the
 * data-interaction-id of the field — "emifree_quote" for ours.
 *
 * @param array $form_data Submitted fields, keyed by field id.
 * @return string Slug, or '' when the submission carries none.
 */
function emifree_atomic_form_quote_slug_from_data( $form_data ) {
	if ( ! is_array( $form_data ) || ! isset( $form_data['emifree_quote'] ) ) {
		return '';
	}

	return emifree_atomic_form_quote_slug( $form_data['emifree_quote'] );
}

/**
 * The source-product slug in the raw request.
 *
 * Fallback for the case where Elementor hands the e-mail action a
 * different field id than the one the client used — the field *name* is
 * the stable thing here.
 *
 * @return string Slug, or '' when the submission carries none.
 */
function emifree_atomic_form_quote_slug_from_post() {
	if ( ! isset( $_POST['form_fields'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce is verified by the Elementor Pro controller before the actions run.
		return '';
	}
	$fields = wp_unslash( $_POST['form_fields'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every field is sanitised in emifree_atomic_form_quote_slug().

	return emifree_atomic_form_quote_slug_from_fields( $fields );
}

/**
 * The language of the document that hosts the form.
 *
 * The e-mail action does not hand the document id to the message filter,
 * but the atomic form controller posts it with every submission
 * (post_id), so the label of the source product can be written in the
 * language of the page the visitor filled the form on.
 *
 * @return string 'en' or 'de'.
 */
function emifree_atomic_form_mail_language() {
	$post_id = 0;
	if ( isset( $_POST['post_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce is verified by the Elementor Pro controller before the actions run.
		$post_id = absint( wp_unslash( $_POST['post_id'] ) );
	}
	if ( $post_id && function_exists( 'emifree_get_post_language' ) ) {
		$lang = emifree_get_post_language( $post_id );
		if ( in_array( $lang, array( 'en', 'de', 'es' ), true ) ) {
			return $lang;
		}
	}

	return 'en';
}

/**
 * The label of the source product, in the language of the page.
 *
 * @param string $slug Source-product slug.
 * @return string Label, or '' when the slug is unknown.
 */
function emifree_atomic_form_quote_label( $slug ) {
	$map = emifree_contact_prefill_messages();
	if ( ! isset( $map[ $slug ] ) ) {
		return '';
	}
	$lang = emifree_atomic_form_mail_language();
	if ( isset( $map[ $slug ][ $lang ]['label'] ) ) {
		return (string) $map[ $slug ][ $lang ]['label'];
	}
	if ( isset( $map[ $slug ]['en']['label'] ) ) {
		return (string) $map[ $slug ]['en']['label'];
	}

	return '';
}

/**
 * Per-request state of the mail that is about to be sent.
 *
 * The e-mail action resolves the body, fires the
 * elementor_pro/atomic_forms/email_message filter and calls wp_mail()
 * right after — so the filter that adds the product to the subject can
 * be told which mail it is allowed to touch: the one whose body is the
 * body we just built. Nothing else on the site is affected.
 *
 * @return array Reference to the state array.
 */
function &emifree_atomic_form_mail_state() {
	static $state = array( 'pending' => null );

	return $state;
}

/**
 * Add the source product to the body of the atomic form e-mail.
 *
 * Guarded twice: the form has to be one of ours (form-name prefix) and
 * the submission has to carry our emifree_quote field with a slug the
 * server knows. A mail without both is returned untouched — the e-mail
 * template itself is never touched either, so the extra field cannot
 * show up as a raw row.
 *
 * @param string $message         Resolved e-mail body.
 * @param array  $form_data       Submitted fields, keyed by field id.
 * @param array  $widget_settings Resolved settings of the form element.
 * @return string
 */
function emifree_atomic_form_email_message( $message, $form_data, $widget_settings ) {
	if ( ! is_string( $message ) ) {
		return $message;
	}
	if ( ! is_array( $form_data ) || ! is_array( $widget_settings ) ) {
		return $message;
	}
	if ( ! emifree_atomic_form_is_ours( $widget_settings ) ) {
		return $message;
	}

	$slug = emifree_atomic_form_quote_slug_from_data( $form_data );
	if ( '' === $slug ) {
		$slug = emifree_atomic_form_quote_slug_from_post();
	}
	if ( '' === $slug ) {
		return $message;
	}

	$label = emifree_atomic_form_quote_label( $slug );
	if ( '' === $label ) {
		return $message;
	}

	$line    = 'Source product: ' . $label;
	// Same default as the e-mail action itself (Email_Settings::content_type).
	$send_as = isset( $widget_settings['email']['send-as'] ) ? $widget_settings['email']['send-as'] : 'html';
	$is_html = ( 'html' === $send_as );
	if ( $is_html ) {
		$new_message = rtrim( $message ) . '<p>' . esc_html( $line ) . '</p>';
	} else {
		$new_message = rtrim( $message ) . "\n\n" . $line . "\n";
	}

	$state = &emifree_atomic_form_mail_state();
	$state['pending'] = array(
		'slug'    => $slug,
		'label'   => $label,
		'message' => $new_message,
	);

	return $new_message;
}
add_filter( 'elementor_pro/atomic_forms/email_message', 'emifree_atomic_form_email_message', 10, 3 );

/**
 * Add the source product to the subject of the atomic form e-mail.
 *
 * Elementor's e-mail action has no subject filter — the subject is a
 * fixed string, it never resolved shortcodes — so wp_mail is the only
 * lever. The filter is guarded by the pending mail state that
 * emifree_atomic_form_email_message() leaves behind: only a mail whose
 * body is exactly the body we built, i.e. a mail that carries one of
 * our forms' emifree_quote field, is touched — and only once.
 *
 * @param array $atts wp_mail() arguments (to/subject/message/...).
 * @return array
 */
function emifree_atomic_form_mail_subject( $atts ) {
	if ( ! is_array( $atts ) ) {
		return $atts;
	}
	$state   = &emifree_atomic_form_mail_state();
	$pending = $state['pending'];
	if ( ! is_array( $pending ) ) {
		return $atts;
	}
	$message = isset( $atts['message'] ) ? (string) $atts['message'] : '';
	if ( $message !== $pending['message'] ) {
		return $atts;
	}
	$subject = isset( $atts['subject'] ) ? (string) $atts['subject'] : '';
	if ( '' === $subject ) {
		return $atts;
	}
	$atts['subject'] = $subject . ' [' . $pending['label'] . ']';
	$state['pending'] = null;

	return $atts;
}
add_filter( 'wp_mail', 'emifree_atomic_form_mail_subject', 10, 1 );

/* -------------------------------------------------------------------------
 * Asset loading
 * ---------------------------------------------------------------------- */

/**
 * Enqueue the atomic-form helper script.
 *
 * It is a no-op on pages without one of our forms, so it is safe to load
 * it site-wide on the frontend.
 *
 * @return void
 */
function emifree_enqueue_atomic_form_script() {
	if ( is_admin() ) {
		return;
	}
	$path = get_template_directory() . '/assets/js/sections/atomic-form.js';
	if ( ! file_exists( $path ) ) {
		return;
	}
	wp_enqueue_script(
		'emifree-atomic-form',
		get_template_directory_uri() . '/assets/js/sections/atomic-form.js',
		array(),
		EMIFREE_THEME_VERSION,
		true
	);
	wp_localize_script(
		'emifree-atomic-form',
		'emifreeAtomicForm',
		array(
			'minSeconds'     => defined( 'EMIFREE_CONTACT_MIN_SECONDS' ) ? (int) EMIFREE_CONTACT_MIN_SECONDS : 3,
			// The form-name prefixes of "our" forms — the very list the
			// server-side "is this our form?" check uses
			// (emifree_atomic_form_name_prefixes()), so the client and the
			// server can never drift apart.
			'namePrefixes'    => emifree_atomic_form_name_prefixes(),
			// The ?quote= map (slug => lang => label + starter sentence) and
			// the language of the page. Both come from the server, so the
			// client can only ever prefill a slug the server accepts, and
			// it prefills the sentence of the language the visitor is on.
			'prefillMessages' => emifree_contact_prefill_messages(),
			'lang'            => emifree_get_lang(),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'emifree_enqueue_atomic_form_script' );
