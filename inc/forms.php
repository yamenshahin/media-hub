<?php
/**
 * Forms that send.
 *
 * The theme draws its own forms (the request sheet, the form band) and keeps their look and their states. What
 * stands behind them is a form of the Contact Form 7 plugin, named on each form in the admin ("Receiving form"):
 * the script posts the fields to that form's own REST address, and the plugin validates them, sends the
 * notification and, with Flamingo active, keeps the entry. The plugin's own markup, script and stylesheet are
 * not used.
 *
 * A theme form posts these names (the receiving form's tags must carry the same names):
 *   request sheet   client_name, mobile, request_type (key), request_type_label, summary, reference, sent_from
 *   form band       first_name, last_name, email, phone, method[], files[], details, sent_from
 *
 * Spam guard, on every submission the plugin receives: a field people never see must come back empty, and a token
 * the script fetches when the visitor first touches the form must be present, genuine and neither too fresh nor too
 * old. A submission that fails is marked as spam by the plugin: no notification, and Flamingo files it under Spam
 * with the reason.
 */

if (!defined('ABSPATH')) {
	exit;
}

const MH_FORM_TRAP = 'company_site';   // the field people never see
const MH_FORM_TOKEN = 'mh_form_token'; // the signed time the form was first touched
const MH_FORM_MIN_AGE = 3;             // seconds between first touch and sending
const MH_FORM_MAX_AGE = DAY_IN_SECONDS;

/** Whether the form plugin is there to receive. */
function mh_forms_ready(): bool
{
	return function_exists('wpcf7_contact_form');
}

/** The address a theme form posts to ('' when it has no receiving form). */
function mh_form_endpoint($form_id): string
{
	$form_id = (int) $form_id;
	if (!$form_id || !mh_forms_ready() || !wpcf7_contact_form($form_id)) {
		return '';
	}

	return rest_url('contact-form-7/v1/contact-forms/' . $form_id . '/feedback');
}

/** The attributes that make a theme form send: where to post and where to fetch its token. Safe to print. */
function mh_form_attrs($form_id): string
{
	$endpoint = mh_form_endpoint($form_id);
	if ($endpoint === '') {
		return 'data-send=""';
	}

	return 'data-send="' . esc_url($endpoint) . '" data-token-url="' . esc_url(rest_url('media-hub/v1/form-token')) . '"';
}

/**
 * The fields a theme form carries besides the ones people see: what the receiving form needs to accept the post,
 * the page it was sent from, the trap and the (still empty) token. Goes inside the <form>.
 */
function mh_form_fields($form_id): void
{
	$form_id = (int) $form_id;
	if (mh_form_endpoint($form_id) === '') {
		return;
	}
	$hidden = [
		'_wpcf7' => $form_id,
		'_wpcf7_version' => defined('WPCF7_VERSION') ? WPCF7_VERSION : '',
		'_wpcf7_locale' => determine_locale(),
		'_wpcf7_unit_tag' => 'wpcf7-f' . $form_id . '-o1',
		'_wpcf7_container_post' => 0,
		'sent_from' => (string) get_permalink(get_queried_object_id()),
		MH_FORM_TOKEN => '',
	];
	foreach ($hidden as $name => $value) {
		printf('<input type="hidden" name="%s" value="%s">', esc_attr($name), esc_attr($value));
	}
	// The trap: a text field kept off the screen and out of the tab order. People leave it empty.
	printf(
		'<div class="sr-only" aria-hidden="true"><label>%1$s <input type="text" name="%2$s" value="" tabindex="-1" autocomplete="off"></label></div>',
		esc_html__('Leave this field empty', 'media-hub'),
		esc_attr(MH_FORM_TRAP)
	);
}

/** A token for now: the time and its signature. */
function mh_form_token(?int $time = null): string
{
	$time = $time ?? time();

	return $time . '.' . hash_hmac('sha256', (string) $time, wp_salt('nonce'));
}

/** Why a token is refused ('' when it is good). */
function mh_form_token_fault(string $token): string
{
	[$time, $signature] = array_pad(explode('.', $token, 2), 2, '');
	if ($time === '' || !ctype_digit($time) || !hash_equals(hash_hmac('sha256', $time, wp_salt('nonce')), $signature)) {
		return 'The form token is missing or not genuine.';
	}
	$age = time() - (int) $time;
	if ($age < MH_FORM_MIN_AGE) {
		return 'The form was sent sooner after it was first touched than a person can fill it in.';
	}
	if ($age > MH_FORM_MAX_AGE) {
		return 'The form token is too old.';
	}

	return '';
}

// The token: fetched by the script when the visitor first touches a form, never printed into the page, so a cached
// page does not hand out a stale one.
add_action('rest_api_init', function () {
	register_rest_route('media-hub/v1', '/form-token', [
		'methods' => 'GET',
		'permission_callback' => '__return_true',
		'callback' => function () {
			$response = rest_ensure_response(['token' => mh_form_token()]);
			$response->header('Cache-Control', 'no-store, max-age=0');

			return $response;
		},
	]);
});

// The guard itself. It covers every submission the plugin receives, because the theme's forms are the site's forms;
// a form that is sent another way can opt out with the filter.
add_filter('wpcf7_spam', function ($spam, $submission = null) {
	if ($spam || !apply_filters('media_hub_form_guard', true, $submission)) {
		return $spam;
	}
	// phpcs:disable WordPress.Security.NonceVerification -- a public form: the token below is its proof.
	$trap = isset($_POST[MH_FORM_TRAP]) ? trim((string) wp_unslash($_POST[MH_FORM_TRAP])) : null;
	$token = isset($_POST[MH_FORM_TOKEN]) ? sanitize_text_field(wp_unslash($_POST[MH_FORM_TOKEN])) : '';
	// phpcs:enable

	$fault = '';
	if ($trap === null) {
		$fault = 'The hidden field is missing: the form was not sent from the page.';
	} elseif ($trap !== '') {
		$fault = 'The hidden field people never see was filled in.';
	} else {
		$fault = mh_form_token_fault($token);
	}
	if ($fault === '') {
		return $spam;
	}
	if (is_object($submission) && method_exists($submission, 'add_spam_log')) {
		$submission->add_spam_log(['agent' => 'media-hub', 'reason' => $fault]);
	}

	return true;
}, 10, 2);

// The plugin's own script and stylesheet are for its own markup, which the theme does not print.
add_filter('wpcf7_load_js', '__return_false');
add_filter('wpcf7_load_css', '__return_false');
