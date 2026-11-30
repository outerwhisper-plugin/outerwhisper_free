/**
 * Config definitions, options, and templates for OuterWhisper FormBuilder
 */

import { __ } from './outerwhisper-i18n.js';

let fieldTypesConfig = '';
let formTemplates = '';
let upgradeUrl = 'https://outerwhisper.de';
let locale = 'en_GB';
if (typeof outerwhisperFormBuilder !== "undefined") {
    fieldTypesConfig = outerwhisperFormBuilder.fieldTypesConfig || '';
    formTemplates = outerwhisperFormBuilder.formTemplates || '';
    locale = outerwhisperFormBuilder.locale || 'en_GB';
}

if (typeof outerwhisperAdmin !== "undefined") {
    locale = outerwhisperAdmin.locale || 'en_GB';
}

export const config = {
    upgradeUrl: upgradeUrl,
    locale: locale,
    localeV2: locale.replace('_', '-'),
    CONTEXT: {
        get currentUrl() { return window.location.pathname; },
        get currentPostType() { return (typeof outerwhisperFormFrontend !== "undefined" && outerwhisperFormFrontend.postType) ? outerwhisperFormFrontend.postType : ''; },
        get currentDevice() { return window.matchMedia("(max-width: 767px)").matches ? 'mobile' : 'desktop'; },
        get isFrontpage() { return !!(typeof outerwhisperFormFrontend !== "undefined" && outerwhisperFormFrontend.isFrontpage); }
    },
    FIELD_TYPES_CONFIG: fieldTypesConfig,
    SHADOW_PRESETS: {
        none: 'none',
        low: 'rgba(0, 0, 0, 0.05) 0px 5px 15px',
        medium: 'rgba(0, 0, 0, 0.05) 0px 10px 30px',
        strong: 'rgba(0, 0, 0, 0.05) 0px 20px 60px'
    },
    FORM_TEMPLATES: formTemplates,
    FORM_LANGUAGES: [
        { value: 'all', code: 'ALL', label: __('admin.builder.general.form_language.all') },
        { value: 'de', code: 'DE', label: __('admin.builder.general.form_language.de') },
        { value: 'en', code: 'GB', label: __('admin.builder.general.form_language.en') },
        { value: 'fr', code: 'FR', label: __('admin.builder.general.form_language.fr') },
        { value: 'es', code: 'ES', label: __('admin.builder.general.form_language.es') },
        { value: 'it', code: 'IT', label: __('admin.builder.general.form_language.it') },
        { value: 'nl', code: 'NL', label: __('admin.builder.general.form_language.nl') }
    ],
};
