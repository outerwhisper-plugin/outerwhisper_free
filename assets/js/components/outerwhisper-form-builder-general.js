import { config } from './outerwhisper-form-config.js';
import { __ } from './outerwhisper-i18n.js';

export function initFormBuilderGeneral(ctx = {}) {
    const { state, utils, api, outerwhisperFormBuilder } = ctx;

    if (!state) {
        console.warn("initFormBuilderGeneral: missing state context");
        return null;
    }

    const elHeaderFormTitle = document.getElementById("outerwhisper-form-title");
    const elFormName = document.getElementById("outerwhisper-setting-form-name");
    const elFormLanguage = document.getElementById("outerwhisper-setting-form-language");
    const elCustomClasses = document.getElementById("outerwhisper-setting-custom-classes");
    const elHoneypot = document.getElementById("outerwhisper-setting-honeypot");

    const elAllHint = document.getElementById("outerwhisper-general-translations-all-hint");
    const elTranslationsWrapper = document.getElementById("outerwhisper-general-translations-wrapper");
    const elTranslationsList = document.getElementById("outerwhisper-general-translations-list");
    const elAddBtn = document.getElementById("outerwhisper-btn-add-translation");
    const elPicker = document.getElementById("outerwhisper-translation-picker");
    const elPickerLang = document.getElementById("outerwhisper-translation-picker-lang");
    const elPickerForm = document.getElementById("outerwhisper-translation-picker-form");
    const elPickerEmpty = document.getElementById("outerwhisper-translation-picker-empty");
    const elPickerCancel = document.getElementById("outerwhisper-btn-cancel-translation");
    const elPickerConfirm = document.getElementById("outerwhisper-btn-confirm-translation");

    let cachedForms = null;
    let isFetchingForms = false;
    let fetchError = false;

    const getLanguages = () => (Array.isArray(config.FORM_LANGUAGES) && config.FORM_LANGUAGES.length > 0) ? config.FORM_LANGUAGES : [
        { value: 'all', code: 'ALL', label: __('admin.builder.general.form_language.all') },
        { value: 'de', code: 'DE', label: __('admin.builder.general.form_language.de') },
        { value: 'en', code: 'GB', label: __('admin.builder.general.form_language.en') },
        { value: 'fr', code: 'FR', label: __('admin.builder.general.form_language.fr') },
        { value: 'es', code: 'ES', label: __('admin.builder.general.form_language.es') },
        { value: 'it', code: 'IT', label: __('admin.builder.general.form_language.it') },
        { value: 'nl', code: 'NL', label: __('admin.builder.general.form_language.nl') }
    ];

    const getLanguageMeta = (langValue) => {
        const list = getLanguages();
        return list.find(l => l.value === langValue) || {
            value: langValue,
            code: String(langValue || '??').toUpperCase().slice(0, 2),
            label: langValue
        };
    };

    const ensureMainState = () => {
        if (!state.settings) state.settings = {};
        if (!state.settings.main) state.settings.main = {};
        if (!state.settings.main.language) state.settings.main.language = "all";
        if (state.settings.main.language === "all" || !state.settings.main.translations || typeof state.settings.main.translations !== "object" || Array.isArray(state.settings.main.translations)) {
            state.settings.main.translations = {};
        }
        return state.settings.main;
    };

    const getCurrentFormId = () => {
        const rawId = state.id || (outerwhisperFormBuilder && outerwhisperFormBuilder.formId) || 0;
        return String(rawId);
    };

    const normalizeFetchedForms = (rawData) => {
        if (!rawData) return [];
        if (Array.isArray(rawData)) {
            return rawData
                .filter(item => item && item.id !== undefined && item.id !== null)
                .map(item => ({
                    id: String(item.id),
                    title: String(item.title || item.name || __('admin.builder.general.translations.form_fallback', { id: item.id })),
                    language: item.language ? String(item.language) : null,
                    displaySubTypeName: item.displaySubTypeName ? String(item.displaySubTypeName) : null,
                }));
        }
        if (typeof rawData === "object") {
            return Object.entries(rawData).map(([id, val]) => {
                if (val && typeof val === "object") {
                    return {
                        id: String(val.id ?? id),
                        title: String(val.title || val.name || __('admin.builder.general.translations.form_fallback', { id })),
                        language: val.language ? String(val.language) : null,
                        displaySubTypeName: val.displaySubTypeName ? String(val.displaySubTypeName) : null,
                    };
                }
                return {
                    id: String(id),
                    title: String(val || __('admin.builder.general.translations.form_fallback', { id })),
                    language: null,
                    displaySubTypeName: null,
                };
            });
        }
        return [];
    };

    const fetchAvailableForms = async (force = false) => {
        if (cachedForms !== null && !force) return cachedForms;
        if (isFetchingForms) return cachedForms;

        const ajaxUrl = (outerwhisperFormBuilder && outerwhisperFormBuilder.ajaxurl) || (window.outerwhisperFormBuilder && window.outerwhisperFormBuilder.ajaxurl);
        const nonce = (outerwhisperFormBuilder && outerwhisperFormBuilder.nonce) || (window.outerwhisperFormBuilder && window.outerwhisperFormBuilder.nonce) || '';
        if (!ajaxUrl) return [];

        isFetchingForms = true;
        fetchError = false;

        try {
            const formData = new FormData();
            formData.append('action', 'outerwhisper_get_forms_for_translations');
            formData.append('nonce', nonce);

            const response = await fetch(ajaxUrl, {
                method: 'POST',
                body: formData
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const result = await response.json();
            if (result && result.success) {
                const payload = (result.data && result.data.forms !== undefined) ? result.data.forms : result.data;
                cachedForms = normalizeFetchedForms(payload);
            } else {
                fetchError = true;
            }
        } catch (err) {
            console.warn("OUTERWHISPER: Formlist for translations was not loaded:", err);
            fetchError = true;
        } finally {
            isFetchingForms = false;
            renderTranslationsList();
            if (elPicker && elPicker.style.display !== "none") {
                populatePicker();
            }
        }

        return cachedForms;
    };

    const populateLanguageSelect = () => {
        if (!elFormLanguage) return;
        const currentVal = elFormLanguage.value || ensureMainState().language || "all";
        const langs = getLanguages();

        elFormLanguage.innerHTML = "";
        langs.forEach(lang => {
            const option = document.createElement("option");
            option.value = lang.value;
            option.textContent = lang.value === "all" ? lang.label : `${lang.code} · ${lang.label}`;
            elFormLanguage.appendChild(option);
        });
        elFormLanguage.value = langs.some(l => l.value === currentVal) ? currentVal : "all";
    };

    const getAvailableTargetLanguages = () => {
        const main = ensureMainState();
        const currentLang = main.language || "all";
        const linked = main.translations || {};
        return getLanguages().filter(l => l.value !== "all" && l.value !== currentLang && !Object.prototype.hasOwnProperty.call(linked, l.value));
    };

    const getSelectableFormsForLanguage = (targetLang) => {
        if (!Array.isArray(cachedForms)) return [];
        const main = ensureMainState();
        const currentId = getCurrentFormId();
        const linkedIds = new Set(Object.values(main.translations || {}).map(id => String(id)));

        const candidates = cachedForms.filter(f => String(f.id) !== currentId && !linkedIds.has(String(f.id)));
        const matchingLang = candidates.filter(f => !f.language || f.language === targetLang || f.language === "all");
        return matchingLang.length > 0 ? matchingLang : candidates;
    };

    const populateFormSelectForLang = (targetLang) => {
        if (!elPickerForm || !elPickerConfirm || !elPickerEmpty) return;
        const forms = getSelectableFormsForLanguage(targetLang);

        elPickerForm.innerHTML = "";
        if (forms.length === 0) {
            const emptyOpt = document.createElement("option");
            emptyOpt.value = "";
            emptyOpt.textContent = isFetchingForms ? __('admin.builder.general.translations.loading_forms') : __('admin.builder.general.translations.picker.empty');
            elPickerForm.appendChild(emptyOpt);
            elPickerForm.disabled = true;
            elPickerConfirm.disabled = true;
            elPickerEmpty.style.display = isFetchingForms ? "none" : "block";
            return;
        }

        elPickerForm.disabled = false;
        elPickerConfirm.disabled = false;
        elPickerEmpty.style.display = "none";

        forms.forEach(f => {
            const opt = document.createElement("option");
            opt.value = f.id;
            const langSuffix = f.language ? ` (${getLanguageMeta(f.language).code})` : '';
            opt.textContent = `${f.title} — ID: ${f.id}${langSuffix}`;
            elPickerForm.appendChild(opt);
        });
    };

    const populatePicker = () => {
        if (!elPickerLang) return;
        const availableLangs = getAvailableTargetLanguages();
        elPickerLang.innerHTML = "";

        if (availableLangs.length === 0) {
            const opt = document.createElement("option");
            opt.value = "";
            opt.textContent = __('admin.builder.general.translations.all_linked');
            elPickerLang.appendChild(opt);
            elPickerLang.disabled = true;
            if (elPickerForm) {
                elPickerForm.innerHTML = "";
                elPickerForm.disabled = true;
            }
            if (elPickerConfirm) elPickerConfirm.disabled = true;
            return;
        }

        elPickerLang.disabled = false;
        availableLangs.forEach(lang => {
            const opt = document.createElement("option");
            opt.value = lang.value;
            opt.textContent = `${lang.code} · ${lang.label}`;
            elPickerLang.appendChild(opt);
        });

        populateFormSelectForLang(elPickerLang.value);
    };

    const createTranslationRow = ({ langCode, title, subtitle, isCurrent = false, isMissing = false, onUnlink = null }) => {
        const row = document.createElement("div");
        row.className = "outerwhisper-translation-item" + (isCurrent ? " is-current" : "") + (isMissing ? " is-missing" : "");
        row.setAttribute("role", "listitem");

        const badge = document.createElement("span");
        badge.className = "outerwhisper-translation-badge";
        badge.textContent = getLanguageMeta(langCode).code;
        row.appendChild(badge);

        const info = document.createElement("div");
        info.className = "outerwhisper-translation-info";

        const titleEl = document.createElement("div");
        titleEl.className = "outerwhisper-translation-title";
        titleEl.textContent = title;
        info.appendChild(titleEl);

        const subEl = document.createElement("div");
        subEl.className = "outerwhisper-translation-meta";
        subEl.textContent = subtitle;
        info.appendChild(subEl);

        row.appendChild(info);

        if (!isCurrent && typeof onUnlink === "function") {
            const unlinkBtn = document.createElement("button");
            unlinkBtn.type = "button";
            unlinkBtn.className = "outerwhisper-translation-unlink-btn";
            unlinkBtn.title = __('admin.builder.general.translations.unlink');
            unlinkBtn.setAttribute("aria-label", __('admin.builder.general.translations.unlink_aria', { lang: getLanguageMeta(langCode).label }));
            unlinkBtn.innerHTML = '<i class="fas fa-unlink" aria-hidden="true"></i>';
            unlinkBtn.addEventListener("click", onUnlink);
            row.appendChild(unlinkBtn);
        }

        return row;
    };

    const renderTranslationsList = () => {
        if (!elTranslationsList || !elTranslationsWrapper || !elAllHint) return;
        const main = ensureMainState();
        const currentLang = main.language || "all";

        if (currentLang === "all") {
            elAllHint.style.display = "flex";
            elTranslationsWrapper.style.display = "none";
            if (elPicker) elPicker.style.display = "none";
            return;
        }

        elAllHint.style.display = "none";
        elTranslationsWrapper.style.display = "block";
        elTranslationsList.innerHTML = "";

        const formMap = new Map((cachedForms || []).map(f => [String(f.id), f]));

        const currentTitle = (main.title && main.title.trim()) ? main.title.trim() : __('admin.builder.general.translations.current_form');
        const currentId = getCurrentFormId();
        const currentResolved = formMap.get(currentId);
        let currentSubtitle = __('admin.builder.general.translations.current_form_meta', { id: currentId });
        if (currentResolved && currentResolved.displaySubTypeName) {
            currentSubtitle += ` · ${currentResolved.displaySubTypeName}`;
        }

        elTranslationsList.appendChild(createTranslationRow({
            langCode: currentLang,
            title: currentTitle,
            subtitle: currentSubtitle,
            isCurrent: true
        }));

        const translations = main.translations || {};

        Object.entries(translations).forEach(([langKey, linkedId]) => {
            if (langKey === currentLang || linkedId === undefined || linkedId === null || linkedId === "") return;

            const idStr = String(linkedId);
            const resolvedForm = formMap.get(idStr);
            const isLoaded = cachedForms !== null && !fetchError;
            const isMissing = isLoaded && !resolvedForm;

            let titleText = resolvedForm ? resolvedForm.title : __('admin.builder.general.translations.form_fallback', { id: idStr });
            let metaText = __('admin.builder.general.translations.translation_meta', { id: idStr });
            if (resolvedForm && resolvedForm.displaySubTypeName) {
                metaText += ` · ${resolvedForm.displaySubTypeName}`;
            }

            if (isFetchingForms && cachedForms === null) {
                titleText = __('admin.builder.general.translations.loading_form_id', { id: idStr });
            } else if (isMissing) {
                titleText = __('admin.builder.general.translations.form_not_found');
                metaText = __('admin.builder.general.translations.orphaned_meta', { id: idStr });
            }

            elTranslationsList.appendChild(createTranslationRow({
                langCode: langKey,
                title: titleText,
                subtitle: metaText,
                isMissing,
                onUnlink: () => {
                    delete state.settings.main.translations[langKey];
                    if (api && typeof api.saveStateToLocalStorage === "function") {
                        api.saveStateToLocalStorage();
                    }
                    renderTranslationsList();
                    if (elPicker && elPicker.style.display !== "none") {
                        populatePicker();
                    }
                }
            }));
        });

        if (elAddBtn) {
            const hasRemainingLangs = getAvailableTargetLanguages().length > 0;
            elAddBtn.disabled = !hasRemainingLangs;
        }
    };

    const bindEvents = () => {
        if (elFormName) {
            elFormName.addEventListener("input", (e) => {
                ensureMainState().title = e.target.value;
                if (elHeaderFormTitle) elHeaderFormTitle.value = e.target.value;
                if (api && typeof api.saveStateToLocalStorage === "function") {
                    api.saveStateToLocalStorage();
                }
                renderTranslationsList();
            });
        }

        if (elHeaderFormTitle) {
            elHeaderFormTitle.addEventListener("input", (e) => {
                if (elFormName) elFormName.value = e.target.value;
                renderTranslationsList();
            });
        }

        if (elFormLanguage) {
            elFormLanguage.addEventListener("change", (e) => {
                const main = ensureMainState();
                const nextLang = e.target.value || "all";
                main.language = nextLang;

                if (nextLang === "all") {
                    main.translations = {};
                } else if (Object.prototype.hasOwnProperty.call(main.translations, nextLang)) {
                    delete main.translations[nextLang];
                }

                if (api && typeof api.saveStateToLocalStorage === "function") {
                    api.saveStateToLocalStorage();
                }

                if (nextLang !== "all") {
                    fetchAvailableForms();
                }
                renderTranslationsList();
                if (elPicker && elPicker.style.display !== "none") {
                    populatePicker();
                }
            });
        }

        if (elCustomClasses) {
            elCustomClasses.addEventListener("input", (e) => {
                ensureMainState().customClasses = e.target.value;
                if (api && typeof api.saveStateToLocalStorage === "function") {
                    api.saveStateToLocalStorage();
                }
            });
        }

        if (elHoneypot) {
            elHoneypot.addEventListener("change", (e) => {
                ensureMainState().honeypot = e.target.checked;
                if (api && typeof api.saveStateToLocalStorage === "function") {
                    api.saveStateToLocalStorage();
                }
            });
        }

        if (elAddBtn && elPicker) {
            elAddBtn.addEventListener("click", async () => {
                const isHidden = elPicker.style.display === "none";
                if (!isHidden) {
                    elPicker.style.display = "none";
                    return;
                }
                elPicker.style.display = "block";
                populatePicker();
                await fetchAvailableForms();
                populatePicker();
            });
        }

        if (elPickerLang) {
            elPickerLang.addEventListener("change", (e) => {
                populateFormSelectForLang(e.target.value);
            });
        }

        if (elPickerCancel && elPicker) {
            elPickerCancel.addEventListener("click", () => {
                elPicker.style.display = "none";
            });
        }

        if (elPickerConfirm && elPickerLang && elPickerForm) {
            elPickerConfirm.addEventListener("click", () => {
                const lang = elPickerLang.value;
                const selectedFormId = elPickerForm.value;
                if (!lang || !selectedFormId) return;

                const main = ensureMainState();
                const parsedId = /^\d+$/.test(selectedFormId) ? parseInt(selectedFormId, 10) : selectedFormId;
                main.translations[lang] = parsedId;

                if (api && typeof api.saveStateToLocalStorage === "function") {
                    api.saveStateToLocalStorage();
                }

                if (elPicker) elPicker.style.display = "none";
                renderTranslationsList();

                if (utils && typeof utils.showToast === "function") {
                    utils.showToast(__('admin.builder.general.translations.toast_linked', { lang: getLanguageMeta(lang).label }), "success");
                }
            });
        }
    };

    const syncUI = () => {
        const main = ensureMainState();
        if (elFormName) elFormName.value = main.title || "";
        if (elFormLanguage) elFormLanguage.value = main.language || "all";
        if (elCustomClasses) elCustomClasses.value = main.customClasses || "";
        if (elHoneypot) elHoneypot.checked = main.honeypot ?? true;

        if (main.language && main.language !== "all") {
            fetchAvailableForms();
        }
        renderTranslationsList();
    };

    populateLanguageSelect();
    bindEvents();
    syncUI();

    return {
        syncUI,
        refreshFormsCache: () => fetchAvailableForms(true)
    };
}
