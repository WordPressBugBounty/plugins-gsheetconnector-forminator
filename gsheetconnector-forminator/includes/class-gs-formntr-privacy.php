<?php

/**
 * GDPR notice, Privacy Policy notice and "Powered by" credit for Forminator Forms.
 *
 * - Front end: the GDPR notice and credit are printed below every Forminator
 *   form that is connected to Google Sheets; the Privacy Policy notice is
 *   printed on the site's designated Privacy Policy page.
 * - Admin: AJAX endpoints used by the "GDPR & Privacy Policy" tab to save the
 *   settings and to render a live form preview.
 *
 * @since 2.0.2
 */

if (!defined('ABSPATH')) {
	exit();
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals
class GS_FORMNTR_Privacy
{
	const OPTION = 'gs_formntr_privacy_settings';

	/**
	 * Notice types already printed during this request.
	 *
	 * @var array<string,bool>
	 */
	private static $rendered_notices = array();

	/**
	 * True while the settings tab renders its form preview.
	 *
	 * @var bool
	 */
	private static $previewing = false;

	/**
	 * Default option value (everything enabled, default texts).
	 *
	 * @return array
	 */
	public static function defaults()
	{
		return array(
			'privacy'  => array('enabled' => 0, 'text' => '', 'page_id' => 0),
			'gdpr'     => array('enabled' => 0, 'text' => '', 'page_id' => 0),
			'branding' => array('enabled' => 0, 'display' => 'visible', 'nofollow' => 1),
		);
	}

	public function __construct()
	{
		// Admin: save settings / live preview.
		add_action('wp_ajax_gsfrmn_save_privacy_setting', array($this, 'save_privacy_setting'));
		add_action('wp_ajax_gsfrmn_preview_form', array($this, 'preview_form'));

		// Admin-only front-end page that shows one form for the "Form Preview" frame.
		add_action('template_redirect', array($this, 'render_preview_page'), 1);
		add_filter('show_admin_bar', array($this, 'hide_admin_bar_in_preview'));

		// Front end: notices below connected forms + privacy page fallback.
		add_filter('forminator_render_form_markup', array($this, 'append_frontend_notices'), 20);
		add_filter('the_content', array($this, 'append_page_notice_fallback'), 20);

		add_action('template_redirect', array($this, 'render_preview_page'), 99);
	}

	/**
	 * Saved settings merged with defaults.
	 *
	 * @return array{privacy:array,gdpr:array,branding:array}
	 */
	public static function get_settings()
	{
		$defaults = self::defaults();
		$saved    = get_option(self::OPTION, array());
		$saved    = is_array($saved) ? $saved : array();

		return array(
			'privacy'  => wp_parse_args(isset($saved['privacy']) && is_array($saved['privacy']) ? $saved['privacy'] : array(), $defaults['privacy']),
			'gdpr'     => wp_parse_args(isset($saved['gdpr']) && is_array($saved['gdpr']) ? $saved['gdpr'] : array(), $defaults['gdpr']),
			'branding' => wp_parse_args(isset($saved['branding']) && is_array($saved['branding']) ? $saved['branding'] : array(), $defaults['branding']),
		);
	}

	/**
	 * Default Privacy Policy notice text.
	 *
	 * @return string
	 */
	public static function default_privacy_text()
	{
		

		$google_link = '<a href="' . esc_url('https://policies.google.com/privacy') . '" target="_blank" rel="noopener noreferrer">'
			. esc_html__('Privacy Policy', 'gsheetconnector-forminator') . '</a>';

		$gsc_link = '<a href="' . esc_url('https://www.gsheetconnector.com/privacy-policy') . '" target="_blank" rel="noopener noreferrer">'
			. esc_html__('GSheetConnector Privacy Policy', 'gsheetconnector-forminator') . '</a>';

		$html  = '<p><strong>' . esc_html__('Forminator Form Submissions and Google Sheets Integration', 'gsheetconnector-forminator') . '</strong></p>';
		$html .= '<p>' . esc_html__('When you submit an inquiry through our website\'s Forminator forms, we collect the personal information you provide, such as your name, email address, phone number, and message details, for the purpose of processing your submission, responding to your inquiry, and providing relevant support.', 'gsheetconnector-forminator') . '</p>';

		$html .= '<p><strong>' . esc_html__('Use of Third-Party Services', 'gsheetconnector-forminator') . '</strong></p>';
		$html .= '<p>' . esc_html__('To manage and process form submissions, we may use the following third-party services:', 'gsheetconnector-forminator') . '</p>';
		$html .= '<ul>';
		$html .= '<li><strong>' . esc_html__('Google Sheets (Google LLC):', 'gsheetconnector-forminator') . '</strong> '
			. esc_html__('When a form is connected to Google Sheets, the submitted information may be transmitted to and stored in the connected Google spreadsheet. This allows us to organize submissions, manage inquiries, and follow up on requests. Google\'s handling of personal information is described in its', 'gsheetconnector-forminator')
			. ' ' . $google_link . '.</li>';
		$html .= '<li><strong>' . esc_html__('GSheetConnector:', 'gsheetconnector-forminator') . '</strong> '
			. esc_html__('We use GSheetConnector to integrate supported website forms with Google Sheets. The integration facilitates the transfer of form submission data between the website and the connected Google services. For more information about GSheetConnector\'s data handling practices, please review the', 'gsheetconnector-forminator')
			. ' ' . $gsc_link . '.</li>';
		$html .= '</ul>';

		$html .= '<p><strong>' . esc_html__('Data Sharing and Retention', 'gsheetconnector-forminator') . '</strong></p>';
		$html .= '<p>' . esc_html__('We do not sell personal information collected through our Forminator forms. Access to submitted information is limited to authorized personnel and service providers as necessary for the purposes described in this policy.', 'gsheetconnector-forminator') . '</p>';
		$html .= '<p>' . esc_html__('We retain personal information only for as long as reasonably necessary to fulfill the purpose for which it was collected, provide support, maintain relevant records, or comply with applicable legal obligations. When the information is no longer required, we take appropriate steps to delete it, subject to applicable retention requirements.', 'gsheetconnector-forminator') . '</p>';

		$html .= '<p><strong>' . esc_html__('Your Privacy Rights', 'gsheetconnector-forminator') . '</strong></p>';
		$html .= '<p>' . esc_html__('Depending on your location and applicable data protection laws, you may have the right to request access to, correction of, or deletion of your personal information, or to object to or restrict certain processing activities. To exercise applicable rights or ask questions about how your information is handled, please contact us using the contact details provided on this website.', 'gsheetconnector-forminator') . '</p>';

		return $html;
	}

	/**
	 * Default GDPR notice text.
	 *
	 * @return string
	 */
	public static function default_gdpr_text()
	{
		return esc_html__('Your form submission will be securely sent to and stored in Google Sheets to help us process your request and respond to your inquiry.', 'gsheetconnector-forminator');
	}

	/**
	 * Whether a front-end form is connected to Google Sheets through an active feed.
	 *
	 * @param int $form_id Forminator form id.
	 * @return bool
	 */
	private function is_form_connected($form_id)
	{
		if ($form_id < 1 || !class_exists('GS_FORMNTR_Feed_Store')) {
			return false;
		}

		foreach (GS_FORMNTR_Feed_Store::get_for_form($form_id) as $feed) {
			if (!empty($feed['status'])) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Append the privacy notice, GDPR notice and credit below a rendered form.
	 *
	 * Hooked to `forminator_render_form_markup`, which receives the finished
	 * form HTML. Nothing is added unless the form is connected to Google Sheets
	 * (the admin live preview is the one exception so the notices can be previewed).
	 *
	 * @param mixed $form_html Rendered form markup.
	 * @return mixed
	 */
	public function append_frontend_notices($form_html)
	{
		if (!is_string($form_html) || '' === $form_html) {
			return $form_html;
		}

		// Only the plugin's own preview render may carry notices in admin.
		if (is_admin() && !self::$previewing && !wp_doing_ajax()) {
			return $form_html;
		}

		$form_id = 0;
		if (preg_match('/name=["\']form_id["\']\s+value=["\'](\d+)["\']/', $form_html, $matches)) {
			$form_id = (int) $matches[1];
		} elseif (preg_match('/data-form-id=["\'](\d+)["\']/', $form_html, $matches)) {
			$form_id = (int) $matches[1];
		}

		if (!self::$previewing && !$this->is_form_connected($form_id)) {
			return $form_html;
		}
		if (!is_admin()) {
			wp_enqueue_style(
				'gsfrmnp-frontend',
				GS_FORMNTR_URL . 'assets/css/gsfrmnp-frontend.css',
				array(),
				GS_FORMNTR_VERSION
			);
		}
		$settings = self::get_settings();

		$privacy_notice = $this->build_notice_markup($settings['privacy'], self::default_privacy_text(), 'gsfrmnp-frontend-privacy-notice', 'privacy');
		$gdpr_notice    = $this->build_notice_markup($settings['gdpr'], '<span>' . self::default_gdpr_text() . '</span>', 'gsfrmnp-frontend-gdpr-notice', 'gdpr');

		// Order: privacy notice, GDPR notice, branding credit. The builders escape their own output.
		return $form_html . $privacy_notice . $gdpr_notice . $this->get_branding_html();
	}

	/**
	 * Branding credit markup ("Powered by GSheetConnector").
	 *
	 * @return string
	 */
	public function get_branding_html()
	{
		$settings = self::get_settings();
		$branding = $settings['branding'];

		if (empty($branding['enabled']) || 'visible' !== $branding['display']) {
			return '';
		}

		$rel = !empty($branding['nofollow']) ? 'nofollow' : '';

		return '<p class="gsfrmnp-branding">'
			. esc_html__('Powered by', 'gsheetconnector-forminator') . ' '
			. '<a href="' . esc_url('https://www.gsheetconnector.com/') . '" target="_blank" rel="' . esc_attr($rel) . '">GSheetConnector</a>'
			. '</p>';
	}

	/**
	 * Build the markup for one notice block (privacy or gdpr).
	 *
	 * @param array  $settings     Saved settings for this notice ('enabled', 'text').
	 * @param string $default_text Fallback text if none has been saved.
	 * @param string $css_class    CSS class used for this notice on the front end.
	 * @param string $type         'privacy' or 'gdpr'.
	 * @return string Empty string when the notice is disabled or not applicable.
	 */
	private function build_notice_markup($settings, $default_text, $css_class, $type)
	{
		if (empty($settings['enabled']) || 1 !== (int) $settings['enabled']) {
			return '';
		}

		// The Privacy Policy notice belongs only on the site's designated
		// Privacy Policy page (Settings > Privacy), never elsewhere and never
		// in the admin form preview.
		if ('privacy' === $type) {
			if (is_admin() || !function_exists('is_privacy_policy') || !is_privacy_policy()) {
				return '';
			}
		}

		// Until the text is customised, the default notice text is shown.
		$text = (string) (isset($settings['text']) ? $settings['text'] : '');
		if ('' === trim(wp_strip_all_tags($text))) {
			$text = (string) $default_text;
		}
		if ('' === trim(wp_strip_all_tags($text))) {
			return '';
		}

		self::$rendered_notices[$type] = true;

		return sprintf(
			'<div class="%s">%s</div>',
			esc_attr($css_class),
			wp_kses_post($text)
		);
	}

	/**
	 * Append the Privacy Policy notice to the end of the Privacy Policy page's
	 * own content when no connected form already printed it.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function append_page_notice_fallback($content)
	{
		if (!is_page() || !in_the_loop() || !is_main_query()) {
			return $content;
		}
		// Already printed below a connected form on this page.
		if (!empty(self::$rendered_notices['privacy'])) {
			return $content;
		}

		$settings       = self::get_settings();
		$privacy_notice = $this->build_notice_markup($settings['privacy'], self::default_privacy_text(), 'gsfrmnp-frontend-privacy-notice', 'privacy');

		if ('' === $privacy_notice) {
			return $content;
		}
		if (!is_admin()) {
			wp_enqueue_style(
				'gsfrmnp-frontend',
				GS_FORMNTR_URL . 'assets/css/gsfrmnp-frontend.css',
				array(),
				GS_FORMNTR_VERSION
			);
		}
		return $content . $privacy_notice;
	}

	/**
	 * AJAX: save the Privacy Policy, GDPR and branding settings in one request.
	 *
	 * @return void
	 */
	public function save_privacy_setting()
	{
		check_ajax_referer('gsfrmn-privacy-setting-ajax-nonce', 'nonce');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => __('Permission denied.', 'gsheetconnector-forminator')));
		}

		$branding_display = isset($_POST['gsfrmn_branding_display'])
			? sanitize_key(wp_unslash($_POST['gsfrmn_branding_display']))
			: 'visible';

		$settings = array(
			'privacy'  => array(
				'enabled' => isset($_POST['gsfrmn_privacy_enable']) && 1 === (int) $_POST['gsfrmn_privacy_enable'] ? 1 : 0,
				'text'    => isset($_POST['gsfrmn_privacy_text']) ? wp_kses_post(wp_unslash($_POST['gsfrmn_privacy_text'])) : '',
				'page_id' => 0,
			),
			'gdpr'     => array(
				'enabled' => isset($_POST['gsfrmn_gdpr_enable']) && 1 === (int) $_POST['gsfrmn_gdpr_enable'] ? 1 : 0,
				'text'    => isset($_POST['gsfrmn_gdpr_text']) ? wp_kses_post(wp_unslash($_POST['gsfrmn_gdpr_text'])) : '',
				'page_id' => 0,
			),
			'branding' => array(
				'enabled'  => isset($_POST['gsfrmn_branding_enable']) && 1 === (int) $_POST['gsfrmn_branding_enable'] ? 1 : 0,
				'display'  => ('hidden' === $branding_display) ? 'hidden' : 'visible',
				'nofollow' => isset($_POST['gsfrmn_branding_nofollow']) && 1 === (int) $_POST['gsfrmn_branding_nofollow'] ? 1 : 0,
			),
		);

		update_option(self::OPTION, $settings);
		wp_send_json_success(array('message' => __('Privacy, GDPR & Branding settings saved successfully.', 'gsheetconnector-forminator')));
	}

	/**
	 * AJAX: render a live preview of a Forminator form for the settings tab.
	 *
	 * @return void
	 */
	public function preview_form()
	{
		check_ajax_referer('gsfrmn-privacy-setting-ajax-nonce', 'nonce');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => __('Permission denied.', 'gsheetconnector-forminator')));
		}

		$form_id = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;
		if (!$form_id) {
			wp_send_json_error(array('message' => __('Invalid form ID.', 'gsheetconnector-forminator')));
		}

		wp_send_json_success(array('html' => self::render_form_preview($form_id)));
	}

	/**
	 * Published Forminator forms (id => title) for the preview dropdown.
	 *
	 * @return array<int,string>
	 */
	public static function get_forms()
	{
		$posts = get_posts(
			array(
				'post_type'      => 'forminator_forms',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);

		$forms = array();
		foreach ($posts as $post) {
			$forms[(int) $post->ID] = '' !== (string) $post->post_title ? $post->post_title : '#' . (int) $post->ID;
		}
		return $forms;
	}

	/**
	 * URL of the front-end preview page for one form (loaded in the settings tab's frame).
	 * Same scheme as the admin page, or the browser will not let the script read the frame.
	 *
	 * @param int $form_id Forminator form id.
	 * @return string
	 */
	public static function get_preview_url($form_id)
	{
		return add_query_arg(
			array(
				'gsfrmn_preview' => (int) $form_id,
				'_wpnonce'       => wp_create_nonce('gsfrmn_preview_' . (int) $form_id),
			),
			set_url_scheme(home_url('/'))
		);
	}

	/**
	 * Hide the admin bar on the preview page.
	 *
	 * @param bool $show Whether the admin bar would be shown.
	 * @return bool
	 */
	public function hide_admin_bar_in_preview($show)
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only flag, nothing is saved.
		if (isset($_GET['gsfrmn_preview']) && current_user_can('manage_options')) {
			return false;
		}
		return $show;
	}

	/**
	 * Output a bare page holding one Forminator form (plus the notices below it)
	 * for the settings tab's "Form Preview" frame. Admins only; the form itself
	 * is not submittable there.
	 *
	 * @return void
	 */
	public function render_preview_page()
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified right below, once the id is known.
		if (empty($_GET['gsfrmn_preview'])) {
			return;
		}

		$form_id = absint(wp_unslash($_GET['gsfrmn_preview'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if (
			!$form_id
			|| !current_user_can('manage_options')
			|| !isset($_GET['_wpnonce'])
			|| !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'gsfrmn_preview_' . $form_id)
		) {
			wp_die(esc_html__('You are not allowed to preview this form.', 'gsheetconnector-forminator'), '', array('response' => 403));
		}

		// Render first: Forminator enqueues its styles/scripts while the form renders.
		$form_html = self::render_form_preview($form_id);

		// Always load the notice styles here, even if the notice was disabled when
		// the page rendered (the editor can create it live inside the frame).
		wp_enqueue_style(
			'gsfrmnp-frontend',
			GS_FORMNTR_URL . 'assets/css/gsfrmnp-frontend.css',
			array(),
			GS_FORMNTR_VERSION
		);

		nocache_headers();
		header('Content-Type: text/html; charset=' . get_option('blog_charset'));
?>
		<!doctype html>
		<html <?php language_attributes(); ?>>

		<head>
			<meta charset="<?php bloginfo('charset'); ?>">
			<meta name="viewport" content="width=device-width, initial-scale=1">
			<meta name="robots" content="noindex, nofollow">
			<title><?php esc_html_e('Form Preview', 'gsheetconnector-forminator'); ?></title>
			<?php wp_head(); ?>
			<style>
				html {
					margin-top: 0 !important;
					overflow-x: hidden;
				}

				body {
					margin: 0;
					padding: 20px 20px 0;
					background: #fff;
				}

				form {
					pointer-events: none;
				}

				.gsfrmnp-branding {
					display: none !important;
				}

				.gsfrmn-preview-page .forminator-module-edit-link,
				.gsfrmn-preview-page .forminator-button-submit {
					display: none !important;
				}
				
				.gsfrmn-preview-page .gsfrmnp-frontend-gdpr-notice {
					position: fixed;
					left: 0;
					right: 0;
					bottom: 0;
					z-index: 9999;
					box-sizing: border-box;
					margin: 0;
					padding: 12px 20px;
					background: #fff;

				}
			</style>
		</head>

		<body class="gsfrmn-preview-page">
			<?php
			if ('' === $form_html) {
				echo '<p>' . esc_html__('Unable to load form preview.', 'gsheetconnector-forminator') . '</p>';
			} else {
				// Markup is generated and escaped by Forminator; kses would strip form controls.
				echo $form_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			wp_footer();
			?>
		</body>

		</html>
<?php
		exit;
	}

	/**
	 * Rendered Forminator form HTML (with the notices appended by the filter),
	 * or an empty string if the form does not exist.
	 *
	 * @param int $form_id Forminator form id.
	 * @return string
	 */
	public static function render_form_preview($form_id)
	{
		$form = get_post((int) $form_id);
		if (!$form || 'forminator_forms' !== $form->post_type) {
			return '';
		}

		// Markup is generated and escaped by Forminator; kses would strip form controls.
		self::$previewing = true;
		try {
			$html = do_shortcode('[forminator_form id="' . (int) $form_id . '"]');
		} finally {
			self::$previewing = false;
		}

		return (string) $html;
	}
}
$GLOBALS['gs_formntr_privacy'] = new GS_FORMNTR_Privacy();
