<?php

namespace OuterWhisper\Helper;

class LanguageHelper {

	public function get_current_locale(): string {
		$wpLocale = get_locale();

		// Fallback auf en_GB, falls nicht Deutsch
		$currentLocale = strpos($wpLocale, 'de_') !== false ? 'de_DE' : 'en_GB';

		return $currentLocale;
	}

	public function get_current_language(): string {
		$wpLocale = get_locale();
		$languageParts = explode('_', $wpLocale);

		return $languageParts[0];
	}

	public function load_textdomain(): bool {
		$domain = 'outerwhisper';
		$path = OUTERWHISPER_PLUGIN_PATH . 'languages/';
		$currentLocale = $this->get_current_locale();

		$mofile = $path . $domain . '-' . $currentLocale . '.mo';

		if (file_exists($mofile)) {
			return load_textdomain($domain, $mofile);
		}

		return false;
	}
}