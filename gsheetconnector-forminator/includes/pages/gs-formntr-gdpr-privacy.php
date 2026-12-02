<?php

/**
 * GDPR & Privacy Policy tab Forminator Forms.
 *
 * Lets the admin edit the GDPR notice and Privacy Policy notice shown on forms
 * connected to Google Sheets, toggle the "Powered by GSheetConnector" credit and
 * preview the result on a live form.
 *
 * @since 2.0.2
 */

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals


$gsfrmn_settings  = GS_FORMNTR_Privacy::get_settings();
$gsfrmn_privacy   = $gsfrmn_settings['privacy'];
$gsfrmn_gdpr      = $gsfrmn_settings['gdpr'];
$gsfrmn_branding  = $gsfrmn_settings['branding'];

// Until the text is customised the editor shows the default notice text.
$gsfrmn_privacy_text = '' !== trim(wp_strip_all_tags((string) $gsfrmn_privacy['text'])) ? $gsfrmn_privacy['text'] : GS_FORMNTR_Privacy::default_privacy_text();
$gsfrmn_gdpr_text    = '' !== trim(wp_strip_all_tags((string) $gsfrmn_gdpr['text'])) ? $gsfrmn_gdpr['text'] : GS_FORMNTR_Privacy::default_gdpr_text();

$gsfrmn_forms     = GS_FORMNTR_Privacy::get_forms();
$gsfrmn_first_id  = $gsfrmn_forms ? (int) array_key_first($gsfrmn_forms) : 0;

$gsfrmn_privacy_page_id  = (int) get_option('wp_page_for_privacy_policy');
$gsfrmn_privacy_page_url = $gsfrmn_privacy_page_id ? get_permalink($gsfrmn_privacy_page_id) : '';

$gsfrmn_editor_args = array(
	'media_buttons' => false,
	'teeny'         => false,
	'quicktags'     => false,
	'textarea_rows' => 6,
	'tinymce'       => array(
		'toolbar1' => 'bold,italic,underline,link,unlink',
		'toolbar2' => '',
	),
);
?>
<div class="wrap w-100 m-0">
	<div class="system-general_setting inner-wrap w-100 bg-white p-40" id="googlesheet">
		<div class="gs-form">
			<div class="gsc-access-wrapper">
				<div>
					<div class="heading mt-0">
						<?php esc_html_e('GDPR & Privacy Policy', 'gsheetconnector-forminator'); ?>
					</div>
					<p><?php esc_html_e('Manage the notices displayed on your connected forms and your website’s Privacy Policy page. Customize the messages to explain how submitted information may be used and stored.', 'gsheetconnector-forminator'); ?></p>

					<!-- GDPR notice -->
					<div class="gsc-setting-text justify-between align-center pt-15 pb-15 mt-30 bg-white">
						<div class="d-flex justify-between">
							<div>
								<div class="systemifo fw-600 text-dark">
									<?php esc_html_e('Enable GDPR Notice', 'gsheetconnector-forminator'); ?>
								</div>
								<label for="gsfrmn_gdpr_enable" class="fw-400">
									<?php esc_html_e('Display a notice below Forminator forms connected to Google Sheets through GSheetConnector.', 'gsheetconnector-forminator'); ?>
								</label>
							</div>
							<div>
								<div class="custom-check">
									<input type="checkbox" class="check-toggle" id="gsfrmn_gdpr_enable" name="gsfrmn_gdpr_enable" value="1" <?php checked((int) $gsfrmn_gdpr['enabled'], 1); ?>>
									<label for="gsfrmn_gdpr_enable" class="button-toggle"></label>
								</div>
							</div>
						</div>
						<div class="gdpr-section">
							<div class="mb-30 mt-30">
								<?php
								wp_editor($gsfrmn_gdpr_text, 'gsfrmngdprtext', array_merge($gsfrmn_editor_args, array('textarea_name' => 'gsfrmn_gdpr_text')));
								?>
								<p class="gsc-hint mt-10">
									<?php esc_html_e('You can customize this message using the text editor above. The notice is displayed only when this setting is enabled.', 'gsheetconnector-forminator'); ?>
								</p>
							</div>
						</div>
					</div>

					<!-- Branding credit -->
					<div class="gsc-setting-text justify-between align-center pt-15 pb-15 mt-30 bg-white">
						<div class="d-flex justify-between">
							<div>
								<div class="systemifo fw-600 text-dark">
									<?php esc_html_e('Enable “Powered by GSheetConnector” credit', 'gsheetconnector-forminator'); ?>
								</div>
								<label for="gsfrmn_branding_enable" class="fw-400">
									<?php esc_html_e('Show a small credit link below your Forminator forms.', 'gsheetconnector-forminator'); ?>
								</label>
							</div>
							<div>
								<div class="custom-check">
									<input type="checkbox" class="check-toggle" id="gsfrmn_branding_enable" name="gsfrmn_branding_enable" value="1" <?php checked((int) $gsfrmn_branding['enabled'], 1); ?>>
									<label for="gsfrmn_branding_enable" class="button-toggle"></label>
								</div>
							</div>
						</div>

						<div class="gsc-branding-section <?php echo empty($gsfrmn_branding['enabled']) ? 'd-none' : ''; ?>">
							<div class="mb-30 mt-30 msg-inner gs-info-box-blue text-dark fw-600 mt-10 mb-10">
								<div class="gsc-branding-preview">
									<?php esc_html_e('Powered by', 'gsheetconnector-forminator'); ?>
									<a href="https://www.gsheetconnector.com/" target="_blank" rel="noopener noreferrer">GSheetConnector ↗</a>
								</div>
								<p class="gsc-hint mt-10 mb-0">
									<?php esc_html_e('Preview of the branding credit', 'gsheetconnector-forminator'); ?>
								</p>
							</div>

							<div class="mb-30 mt-30">
								<div class="systemifo fw-600 text-dark mb-10">
									<?php esc_html_e('Display', 'gsheetconnector-forminator'); ?>
								</div>
								<label class="d-block mb-10">
									<input type="radio" name="gsfrmn_branding_display" value="visible" <?php checked($gsfrmn_branding['display'], 'visible'); ?>>
									<?php esc_html_e('Visible beneath the form notice', 'gsheetconnector-forminator'); ?>
								</label>
								<label class="d-block">
									<input type="radio" name="gsfrmn_branding_display" value="hidden" <?php checked($gsfrmn_branding['display'], 'hidden'); ?>>
									<?php esc_html_e('Hidden', 'gsheetconnector-forminator'); ?>
								</label>
							</div>

							<div class="mb-30 mt-30">
								<label class="d-block">
									<input type="checkbox" name="gsfrmn_branding_nofollow" value="1" <?php checked((int) $gsfrmn_branding['nofollow'], 1); ?>>
									<?php esc_html_e('Add rel="nofollow" to the branding link', 'gsheetconnector-forminator'); ?>
								</label>
							</div>
						</div>
					</div>

					<!-- Privacy Policy notice -->
					<div class="gsc-setting-text justify-between align-center pt-15 pb-15 mt-30 bg-white">
						<div class="d-flex justify-between">
							<div>
								<div class="systemifo fw-600 text-dark">
									<?php esc_html_e('Enable Privacy Policy Notice', 'gsheetconnector-forminator'); ?>
								</div>
								<label for="gsfrmn_privacy_enable" class="fw-400">
									<?php esc_html_e('Choose where to display a privacy notice on your website’s designated Privacy Policy page.', 'gsheetconnector-forminator'); ?>
								</label>
							</div>
							<div>
								<div class="custom-check">
									<input type="checkbox" class="check-toggle" id="gsfrmn_privacy_enable" name="gsfrmn_privacy_enable" value="1" <?php checked((int) $gsfrmn_privacy['enabled'], 1); ?>>
									<label for="gsfrmn_privacy_enable" class="button-toggle"></label>
								</div>
							</div>
						</div>
						<div class="gdpr-privacy-section">
							<div class="mb-30 mt-30">
								<div class="gsc-privacy-policy-display">
									<div class="systemifo fw-600 text-dark mb-10">
										<?php esc_html_e('Display On', 'gsheetconnector-forminator'); ?>
									</div>
									<?php if ($gsfrmn_privacy_page_url) : ?>
										<div class="d-flex justify-between">
											<p class="gsc-description">
												<?php esc_html_e('Shown on your website’s designated Privacy Policy page.', 'gsheetconnector-forminator'); ?>
											</p>
											<a href="<?php echo esc_url($gsfrmn_privacy_page_url); ?>" target="_blank" rel="noopener noreferrer" class="gsc-privacy-policy-link">
												<?php esc_html_e('View Privacy Policy Page', 'gsheetconnector-forminator'); ?>
											</a>
										</div>
									<?php else : ?>
										<p class="gsc-description">
											<?php esc_html_e('No Privacy Policy page has been selected. Please configure one in Settings → Privacy.', 'gsheetconnector-forminator'); ?>
										</p>
									<?php endif; ?>
								</div>
							</div>
							<div class="mb-30 mt-30">
								<?php
								wp_editor($gsfrmn_privacy_text, 'gsfrmnprivacytext', array_merge($gsfrmn_editor_args, array('textarea_name' => 'gsfrmn_privacy_text')));
								?>
								<p class="gsc-hint mt-10">
									<?php esc_html_e('Customize this message to match your website’s data practices. The notice is displayed according to the setting selected above.', 'gsheetconnector-forminator'); ?>
								</p>
							</div>
						</div>
					</div>
				</div>

				<div class="gsc-access-info">
					<div class="para-heading fw-700 mb-20"><?php esc_html_e('GDPR Notices', 'gsheetconnector-forminator'); ?></div>
					<div class="gsc-preview-wrap">
						<div class="mb-10">
							<label class="mb-10" for="gsfrmn_preview_form">
								<?php esc_html_e('Form Preview', 'gsheetconnector-forminator'); ?>
							</label>
							<select id="gsfrmn_preview_form" class="gsc-select">
								<?php if (!empty($gsfrmn_forms)) : ?>
									<?php foreach ($gsfrmn_forms as $gsfrmn_form_id => $gsfrmn_form_title) : ?>
										<option value="<?php echo esc_attr($gsfrmn_form_id); ?>" data-url="<?php echo esc_url(GS_FORMNTR_Privacy::get_preview_url($gsfrmn_form_id)); ?>" <?php selected($gsfrmn_first_id, $gsfrmn_form_id); ?>>
											<?php echo esc_html($gsfrmn_form_title); ?>
										</option>
									<?php endforeach; ?>
								<?php else : ?>
									<option value=""><?php esc_html_e('No forms found', 'gsheetconnector-forminator'); ?></option>
								<?php endif; ?>
							</select>
						</div>
						<div id="gsfrmn_form_preview">
							<?php
							if ($gsfrmn_first_id) {
								// The form is shown as its own page in a frame, so it looks exactly as on the site;
								// the GDPR text under it is updated live inside the frame (gsfrmn-gdpr.js).
							?>
								<div id="gsfrmn-preview-frame-wrap" class="is-loading" data-error-text="<?php esc_attr_e('Unable to load form preview.', 'gsheetconnector-forminator'); ?>">
									<div id="gsfrmn-preview-loader" role="status" aria-live="polite">
										<span class="gsfrmn-preview-spinner" aria-hidden="true"></span>
										<span><?php esc_html_e('Loading form preview…', 'gsheetconnector-forminator'); ?></span>
									</div>
									<iframe id="gsfrmn-preview-frame" title="<?php esc_attr_e('Form Preview', 'gsheetconnector-forminator'); ?>" referrerpolicy="same-origin"></iframe>
								</div>
							<?php
							} else {
							?>
								<p><?php esc_html_e('No Forminator forms found.', 'gsheetconnector-forminator'); ?></p>
							<?php
							}
							?>
						</div>
					</div>
				</div>
			</div>

			<div class="text-right mt-30">
				<span class="gsfrmn_privacy_loder"></span>
				<input type="button" class="btn btn-primary" name="gsfrmn_privacy_save" id="gsfrmn_privacy_save" value="<?php echo esc_attr__('Save Settings', 'gsheetconnector-forminator'); ?>" />
				<div id="gsfrmn-privacy-popup" class="gsc-msg gsc-success d-none fw-400 text-dark text-center pt-10 pb-10 manual-margin">
					<?php esc_html_e('Settings saved successfully.', 'gsheetconnector-forminator'); ?>
				</div>
			</div>
			<input type="hidden" name="gsfrmn-privacy-setting-ajax-nonce" id="gsfrmn-privacy-setting-ajax-nonce" value="<?php echo esc_attr(wp_create_nonce('gsfrmn-privacy-setting-ajax-nonce')); ?>" />
		</div>
	</div>
</div>