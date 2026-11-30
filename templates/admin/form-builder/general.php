<?php
if (!defined('ABSPATH')) {
	exit;
}
?>

<section class="outerwhisper-builder-view outerwhisper-config-screen-layout" id="outerwhisper-view-general" aria-label="<?php esc_attr_e('admin.builder.general.title', 'outerwhisper'); ?>">

	<div class="outerwhisper-builder-section-col">
		<!-- Header -->
		<div class="outerwhisper-builder-section-header">
			<h3 class="outerwhisper-builder-section-title"><i class="fas fa-sliders-h"></i> <?php esc_html_e('admin.builder.general.title', 'outerwhisper'); ?></h3>
		</div>

		<div class="outerwhisper-builder-section">
			<div class="outerwhisper-form-group">
				<label for="outerwhisper-setting-form-id"><?php esc_html_e('admin.builder.general.form_id.label', 'outerwhisper'); ?> <span style="color: var(--outerwhisper-text-secondary);">(<?php esc_html_e('admin.builder.general.form_id.hint', 'outerwhisper'); ?>)</span></label>
				<input type="text" id="outerwhisper-setting-form-id" class="outerwhisper-form-input" value="<?php echo (int) $formId ?>" readonly style="background-color: #f1f5f9; cursor: not-allowed;" />
				<p class="outerwhisper-settings-text"><?php echo sprintf(esc_html__('admin.builder.general.form_id.description', 'outerwhisper'), '<code id="outerwhisper-form-shortcode-template">[outerwhisper_form id="' . (int) $formId . '"]</code>'); ?></p>
			</div>

			<div class="outerwhisper-form-group">
				<label for="outerwhisper-setting-form-name"><?php esc_html_e('admin.builder.general.form_name.label', 'outerwhisper'); ?></label>
				<input type="text" id="outerwhisper-setting-form-name" class="outerwhisper-form-input" value="<?php esc_html_e('admin.builder.general.form_name.default', 'outerwhisper'); ?>" />
				<p class="outerwhisper-settings-text"><?php esc_html_e('admin.builder.general.form_name.description', 'outerwhisper'); ?></p>
			</div>

			<div class="outerwhisper-translations-card" id="outerwhisper-general-language-card">
				<h4 class="outerwhisper-translations-card-title"><?php esc_html_e('admin.builder.general.translations.title', 'outerwhisper'); ?></h4>

				<div class="outerwhisper-form-group">
					<label for="outerwhisper-setting-form-language"><?php esc_html_e('admin.builder.general.form_language.label', 'outerwhisper'); ?></label>
					<select id="outerwhisper-setting-form-language" class="outerwhisper-form-select">
						<option value="all" selected><?php esc_html_e('admin.builder.general.form_language.all', 'outerwhisper'); ?></option>
						<option value="de"><?php esc_html_e('admin.builder.general.form_language.de', 'outerwhisper'); ?></option>
						<option value="en"><?php esc_html_e('admin.builder.general.form_language.en', 'outerwhisper'); ?></option>
						<option value="fr"><?php esc_html_e('admin.builder.general.form_language.fr', 'outerwhisper'); ?></option>
						<option value="es"><?php esc_html_e('admin.builder.general.form_language.es', 'outerwhisper'); ?></option>
						<option value="it"><?php esc_html_e('admin.builder.general.form_language.it', 'outerwhisper'); ?></option>
						<option value="nl"><?php esc_html_e('admin.builder.general.form_language.nl', 'outerwhisper'); ?></option>
					</select>
					<p class="outerwhisper-settings-text"><?php esc_html_e('admin.builder.general.form_language.description', 'outerwhisper'); ?></p>
				</div>

				<div class="outerwhisper-translations-divider"></div>

				<div id="outerwhisper-general-translations-all-hint" class="outerwhisper-translations-info-hint" style="display: none;">
					<i class="fas fa-info-circle" aria-hidden="true"></i>
					<span><?php esc_html_e('admin.builder.general.translations.all_hint', 'outerwhisper'); ?></span>
				</div>

				<div id="outerwhisper-general-translations-wrapper">
					<div class="outerwhisper-translations-subhead"><?php esc_html_e('admin.builder.general.translations.linked_versions', 'outerwhisper'); ?></div>

					<div id="outerwhisper-general-translations-list" class="outerwhisper-translations-list" role="list"></div>

					<button type="button" id="outerwhisper-btn-add-translation" class="outerwhisper-translation-add-btn">
						<i class="fas fa-plus" aria-hidden="true"></i>
						<span><?php esc_html_e('admin.builder.general.translations.add_btn', 'outerwhisper'); ?></span>
					</button>

					<div id="outerwhisper-translation-picker" class="outerwhisper-translation-picker" style="display: none;" role="region" aria-label="<?php esc_attr_e('admin.builder.general.translations.picker.aria_label', 'outerwhisper'); ?>">
						<div class="outerwhisper-translation-picker-grid">
							<div class="outerwhisper-form-group">
								<label for="outerwhisper-translation-picker-lang"><?php esc_html_e('admin.builder.general.translations.picker.target_lang', 'outerwhisper'); ?></label>
								<select id="outerwhisper-translation-picker-lang" class="outerwhisper-form-select"></select>
							</div>
							<div class="outerwhisper-form-group">
								<label for="outerwhisper-translation-picker-form"><?php esc_html_e('admin.builder.general.translations.picker.select_form', 'outerwhisper'); ?></label>
								<select id="outerwhisper-translation-picker-form" class="outerwhisper-form-select"></select>
							</div>
						</div>
						<div id="outerwhisper-translation-picker-empty" class="outerwhisper-settings-text" style="display: none;">
							<?php esc_html_e('admin.builder.general.translations.picker.empty', 'outerwhisper'); ?>
						</div>
						<div class="outerwhisper-translation-picker-actions">
							<button type="button" id="outerwhisper-btn-cancel-translation" class="outerwhisper-btn"><?php esc_html_e('admin.builder.general.translations.picker.cancel', 'outerwhisper'); ?></button>
							<button type="button" id="outerwhisper-btn-confirm-translation" class="outerwhisper-btn outerwhisper-btn-primary"><?php esc_html_e('admin.builder.general.translations.picker.confirm', 'outerwhisper'); ?></button>
						</div>
					</div>
				</div>
			</div>

			<div class="outerwhisper-form-group">
				<label for="outerwhisper-setting-custom-classes"><?php esc_html_e('admin.builder.general.custom_classes.label', 'outerwhisper'); ?></label>
				<input type="text" id="outerwhisper-setting-custom-classes" class="outerwhisper-form-input" value="<?php esc_html_e('admin.builder.general.custom_classes.default', 'outerwhisper'); ?>" placeholder="<?php esc_html_e('admin.builder.general.custom_classes.placeholder', 'outerwhisper'); ?>" />
				<p class="outerwhisper-settings-text"><?php esc_html_e('admin.builder.general.custom_classes.description', 'outerwhisper'); ?></p>
			</div>

			<div class="outerwhisper-switch-group">
	      <span class="outerwhisper-switch-label">
	        <i class="fas fa-shield-alt"></i> <?php esc_html_e('admin.builder.general.honeypot.label', 'outerwhisper'); ?>
	      </span>
				<label class="outerwhisper-switch-wrapper" for="outerwhisper-setting-honeypot">
					<input type="checkbox" id="outerwhisper-setting-honeypot" checked />
					<span class="outerwhisper-switch-slider"></span>
				</label>
			</div>
		</div>

	</div>

</section>
