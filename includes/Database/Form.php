<?php

namespace OuterWhisper\Database;

use OuterWhisper\Helper\FormHelper;
use OuterWhisper\Helper\StatisticService;

class Form extends Database {

	public const CACHE_GROUP = 'outerwhisper_form_db';

    private static $cache = [];

    public function __construct() {
        parent::__construct();
        $this->table_name = $this->wpdb->prefix . 'outerwhisper_form_data';
    }

	public static function clear_cache(): void {
		StatisticService::clear_cache_group(self::CACHE_GROUP);
		self::$cache = [];
	}

    public function create_table() {
        $charset_collate = $this->wpdb->get_charset_collate();
		
		$defaultFormName = esc_html__('admin.db.default_form_name', 'outerwhisper');

        $sql = "CREATE TABLE $this->table_name (
            outerwhisper_fd_id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
            outerwhisper_fd_name VARCHAR(255) NOT NULL DEFAULT '$defaultFormName',
            outerwhisper_fd_preview_data LONGTEXT NULL DEFAULT NULL,
            outerwhisper_fd_live_data LONGTEXT NULL DEFAULT NULL,
            outerwhisper_fd_status TINYINT(1) UNSIGNED NOT NULL DEFAULT '1',
            outerwhisper_fd_last_saved TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP(),
            outerwhisper_fd_last_published TIMESTAMP NULL DEFAULT NULL,
            outerwhisper_fd_created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
            outerwhisper_fd_updated TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP() ON UPDATE CURRENT_TIMESTAMP(),
            PRIMARY KEY (outerwhisper_fd_id),
            INDEX outerwhisper_fd_status (outerwhisper_fd_status),
            INDEX outerwhisper_fd_updated (outerwhisper_fd_updated)
        ) $charset_collate ENGINE=InnoDB;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

	public function get_forms($args = []) {
		$cache_key = 'ow_forms_' . md5(wp_json_encode($args));
		$cached = wp_cache_get($cache_key, self::CACHE_GROUP);
		if (false !== $cached && is_array($cached)) {
			return $cached;
		}

		$wpdb = $this->wpdb;

		$allowed_orderby = [
			'outerwhisper_fd_id'      => 'outerwhisper_fd_id',
			'outerwhisper_fd_name'    => 'outerwhisper_fd_name',
			'outerwhisper_fd_status'  => 'outerwhisper_fd_status',
			'outerwhisper_fd_updated' => 'outerwhisper_fd_updated',
			'outerwhisper_fd_created' => 'outerwhisper_fd_created',
		];

		$requested_orderby = isset($args['orderby']) && is_string($args['orderby'])
			? sanitize_sql_orderby(wp_unslash($args['orderby']))
			: 'outerwhisper_fd_updated';

		$orderby = $allowed_orderby[$requested_orderby] ?? 'outerwhisper_fd_updated';

		$order = isset($args['order']) && strtoupper($args['order']) === 'ASC'
			? 'ASC'
			: 'DESC';

		$limit = max(1, absint($args['limit'] ?? 20));
		$offset = absint($args['offset'] ?? 0);

		$status = isset($args['status'])
			? (int) $args['status']
			: null;

		if (null !== $status) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery
			$results = $wpdb->get_results(
				$wpdb->prepare(
					// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					"SELECT * FROM %i WHERE outerwhisper_fd_status = %d ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d",
					$this->table_name,
					$status,
					$limit,
					$offset
				),
				ARRAY_A
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery
			$results = $wpdb->get_results(
				$wpdb->prepare(
					// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					"SELECT * FROM %i ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d",
					$this->table_name,
					$limit,
					$offset
				),
				ARRAY_A
			);
		}

		$forms = [];
		foreach ($results ?: [] as $row) {
			$forms[] = new \OuterWhisper\Database\Entity\Form($row);
		}

		wp_cache_set($cache_key, $forms, self::CACHE_GROUP, 300);

		return $forms;
	}

    public function get_form_count() {
		$wpdb = $this->wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        return (int) $wpdb->get_var(
			$wpdb->prepare("SELECT COUNT(*) FROM %i", [
				$this->table_name
			])
		);
    }

    public function get_form($id) {
        if (is_numeric($id) === false) {
            return null;
        }

		$wpdb = $this->wpdb;

        $id = (int) $id;

        if (isset(self::$cache[$id])) {
            return self::$cache[$id];
        }

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM %i WHERE outerwhisper_fd_id = %d",
            $this->table_name,
            $id
        ), ARRAY_A);

        $form = $row ? new \OuterWhisper\Database\Entity\Form($row) : null;
        
        if ($form) {
            self::$cache[$id] = $form;
        }

        return $form;
    }

    public function update_form_data($id, $data, $field = 'preview', $name = '') {
        if (empty($name)) {
            $name = esc_html__('admin.db.default_new_form_name', 'outerwhisper');
        }
        $update_data = [];
        $formats = [];

        // Extrahiere den Namen aus den JSON-Daten, falls vorhanden
        $decoded_data = json_decode($data, true);

        if (is_array($decoded_data)) {
            $form_helper = new FormHelper();
            $decoded_data = $form_helper->clean_form_data_for_storage($decoded_data);

			if (!empty($decoded_data['settings']['main']['title'])) {
				$name = sanitize_text_field($decoded_data['settings']['main']['title']);
			}
		}

        if ($id !== 0 && is_array($decoded_data)) {
            $decoded_data['id'] = $id;
        }

        $encoded_data = json_encode($decoded_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($field === 'live') {
            $update_data['outerwhisper_fd_live_data'] = $encoded_data;
            $update_data['outerwhisper_fd_preview_data'] = $encoded_data;
            $update_data['outerwhisper_fd_last_published'] = current_time('mysql');
            $formats[] = '%s';
            $formats[] = '%s';
            $formats[] = '%s';
        } else {
            $update_data['outerwhisper_fd_preview_data'] = $encoded_data;
			$update_data['outerwhisper_fd_status'] = $decoded_data['status'];
            $update_data['outerwhisper_fd_last_saved'] = current_time('mysql');
            $formats[] = '%s';
            $formats[] = '%s';
			$formats[] = '%s';
        }
        
        // Name immer aktualisieren, um Synchronität mit JSON zu wahren
        $update_data['outerwhisper_fd_name'] = $name;
        $formats[] = '%s';

        if ($id === 0) {
            $success = $this->wpdb->insert(
                $this->table_name,
                $update_data,
                $formats
            );

            if (!$success) {
                return false;
            }

            $new_id = $this->wpdb->insert_id;

            // ID auch im JSON speichern
            if (is_array($decoded_data)) {
                $decoded_data['id'] = $new_id;
                $updated_json = json_encode($decoded_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                
                $this->wpdb->update(
                    $this->table_name,
                    ['outerwhisper_fd_preview_data' => $updated_json],
                    ['outerwhisper_fd_id' => $new_id],
                    ['%s'],
                    ['%d']
                );
            }

            self::clear_cache();

            return $new_id;
        }

        $success = $this->wpdb->update(
            $this->table_name,
            $update_data,
            ['outerwhisper_fd_id' => $id],
            $formats,
            ['%d']
        );

        if ($success !== false) {
            self::clear_cache();
        }

        return $success;
    }

    public function update_form_status($id, $status) {
        $status = (int) $status;
        $id = (int) $id;

        $success = $this->wpdb->update(
            $this->table_name,
            ['outerwhisper_fd_status' => $status],
            ['outerwhisper_fd_id' => $id],
            ['%d'],
            ['%d']
        );

        // update status also in json status
        if ($success !== false) {
            self::clear_cache();
            $this->update_form_json_status($id, $status);
        }

        return $success;
    }

    /**
     * Dupliziert ein Formular. Nur die Preview-Daten werden übernommen.
     * 
     * @param int $id Die ID des zu duplizierenden Formulars.
     * @return int|bool Die neue ID oder false bei Fehler.
     */
    public function duplicate_form($id) {
        if (is_numeric($id) === false) {
            return false;
        }

        $original = $this->get_form($id);
        if (!$original) {
            return false;
        }

        $preview_data = $original->getPreviewData();
        $name = $original->getName();

        // JSON dekodieren, um den Titel anzupassen
        $decoded_data = json_decode($preview_data, true);
        if (is_array($decoded_data)) {
            $name = ($decoded_data['settings']['main']['title'] ?? $name) . ' (' . esc_html__('admin.form.duplicate_suffix', 'outerwhisper') . ')';
            $decoded_data['settings']['main']['title'] = $name;
            // Status im JSON auf 1 (Vorschau) setzen
            $decoded_data['status'] = 1;
            $preview_data = json_encode($decoded_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } else {
            $name .= ' (' . esc_html__('admin.form.duplicate_suffix', 'outerwhisper') . ')';
        }

        // Neues Formular erstellen (ID 0 triggert Insert)
        return $this->update_form_data(0, $preview_data, 'preview', $name);
    }

    /**
     * Löscht ein Formular und alle zugehörigen Feedbacks.
     * 
     * @param int $id Die ID des zu löschenden Formulars.
     * @return bool True bei Erfolg, false bei Fehler.
     */
    public function delete_form($id) {
        if (is_numeric($id) === false) {
            return false;
        }

        $id = (int) $id;
        
        // Feedbacks löschen (falls ON DELETE CASCADE nicht greift oder zur Sicherheit)
        $this->wpdb->delete($this->wpdb->prefix . 'outerwhisper_form_feedback', ['outerwhisper_ff_fd_id' => $id], ['%d']);
        
        // Formular löschen
        $success = $this->wpdb->delete($this->table_name, ['outerwhisper_fd_id' => $id], ['%d']);

        if ($success !== false) {
            self::clear_cache();
        }
        
        return $success !== false;
    }

    private function update_form_json_status($id, $status) {
        if (is_numeric($id) === false) {
            return false;
        }

		$wpdb = $this->wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT outerwhisper_fd_preview_data, outerwhisper_fd_live_data FROM %i WHERE outerwhisper_fd_id = %d",
            $this->table_name,
            $id
        ), ARRAY_A);

        if (!$row) {
            return false;
        }

        $update_data = [];
        $formats = [];

        foreach (['outerwhisper_fd_preview_data', 'outerwhisper_fd_live_data'] as $field) {
            if (!empty($row[$field])) {
                $json = json_decode($row[$field], true);

                if (is_array($json)) {
                    $json['status'] = $status;
                    $update_data[$field] = json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    $formats[] = '%s';
                }
            }
        }

        if (!empty($update_data)) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
            $wpdb->update(
                $this->table_name,
                $update_data,
                ['outerwhisper_fd_id' => $id],
                $formats,
                ['%d']
            );
        }

        return true;
    }

    /**
     * Erstellt die Initial-Formulare mit default settings aus der config.
     * 
     * @return void
     */
    public function create_initial_forms() {
        $formHelper = new FormHelper();

        $initialFormData = $formHelper->generate_initial_form_data();
        if (empty($initialFormData)) {
            return;
        }

        foreach ($initialFormData as $form_data) {
            // Wir nutzen update_form_data mit ID 0, um ein neues Formular anzulegen.
            // Der Name wird automatisch aus $form_data['title'] extrahiert.
            $this->update_form_data(0, json_encode($form_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'preview');
        }
    }
}
