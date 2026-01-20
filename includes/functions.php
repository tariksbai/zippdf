<?php
/**
 * ZipPDF - Fonctions utilitaires
 *
 * @version 1.0.0
 * @date 2026-01-20
 */

// ================================================
// GESTION DES UTILISATEURS
// ================================================

/**
 * Obtenir tous les utilisateurs
 */
function get_all_users() {
    $sql = "SELECT * FROM users ORDER BY lastname, firstname";
    return db_query($sql);
}

/**
 * Obtenir un utilisateur par ID
 */
function get_user_by_id($user_id) {
    $sql = "SELECT * FROM users WHERE id = ?";
    return db_query_one($sql, [$user_id]);
}

/**
 * Créer un nouvel utilisateur
 */
function create_user($username, $firstname, $lastname, $email) {
    // Créer l'utilisateur dans la base
    $sql = "INSERT INTO users (username, firstname, lastname, email) VALUES (?, ?, ?, ?)";
    $result = db_execute($sql, [$username, $firstname, $lastname, $email]);

    if ($result) {
        $user_id = db_last_insert_id();

        // Créer le dossier pour l'utilisateur
        $user_folder = USERS_STORAGE_PATH . '/' . $user_id;
        if (!file_exists($user_folder)) {
            mkdir($user_folder, 0755, true);
        }

        // Logger l'action
        log_activity('create_user', "Utilisateur créé: $username ($firstname $lastname)");

        return $user_id;
    }

    return false;
}

/**
 * Mettre à jour un utilisateur
 */
function update_user($user_id, $username, $firstname, $lastname, $email) {
    $sql = "UPDATE users SET username = ?, firstname = ?, lastname = ?, email = ? WHERE id = ?";
    $result = db_execute($sql, [$username, $firstname, $lastname, $email, $user_id]);

    if ($result) {
        log_activity('update_user', "Utilisateur mis à jour: $username");
    }

    return $result;
}

/**
 * Supprimer un utilisateur
 */
function delete_user($user_id) {
    $user = get_user_by_id($user_id);

    if ($user) {
        $sql = "DELETE FROM users WHERE id = ?";
        $result = db_execute($sql, [$user_id]);

        if ($result) {
            // Supprimer le dossier de l'utilisateur (optionnel)
            // Note: Commenté pour garder les fichiers
            // $user_folder = USERS_STORAGE_PATH . '/' . $user_id;
            // if (file_exists($user_folder)) {
            //     delete_directory($user_folder);
            // }

            log_activity('delete_user', "Utilisateur supprimé: {$user['username']}");
        }

        return $result;
    }

    return false;
}

// ================================================
// GESTION DES PROJETS
// ================================================

/**
 * Obtenir tous les projets
 */
function get_all_projects() {
    $sql = "SELECT p.*, a.username as created_by_username
            FROM projects p
            LEFT JOIN admins a ON p.created_by = a.id
            ORDER BY p.created_at DESC";
    return db_query($sql);
}

/**
 * Obtenir un projet par ID
 */
function get_project_by_id($project_id) {
    $sql = "SELECT * FROM projects WHERE id = ?";
    return db_query_one($sql, [$project_id]);
}

/**
 * Créer un nouveau projet
 */
function create_project($name, $description = '') {
    $admin_id = $_SESSION['admin_id'];

    // Nettoyer le nom pour le dossier
    $folder_name = sanitize_filename($name);
    $folder_path = PROJECTS_STORAGE_PATH . '/' . $folder_name;

    // Créer le dossier du projet
    if (!file_exists($folder_path)) {
        mkdir($folder_path, 0755, true);
    }

    // Créer le projet dans la base
    $sql = "INSERT INTO projects (name, description, folder_path, created_by) VALUES (?, ?, ?, ?)";
    $result = db_execute($sql, [$name, $description, $folder_path, $admin_id]);

    if ($result) {
        $project_id = db_last_insert_id();
        log_activity('create_project', "Projet créé: $name");
        return $project_id;
    }

    return false;
}

/**
 * Mettre à jour un projet
 */
function update_project($project_id, $name, $description = '') {
    $sql = "UPDATE projects SET name = ?, description = ? WHERE id = ?";
    $result = db_execute($sql, [$name, $description, $project_id]);

    if ($result) {
        log_activity('update_project', "Projet mis à jour: $name");
    }

    return $result;
}

/**
 * Supprimer un projet
 */
function delete_project($project_id) {
    $project = get_project_by_id($project_id);

    if ($project) {
        $sql = "DELETE FROM projects WHERE id = ?";
        $result = db_execute($sql, [$project_id]);

        if ($result) {
            log_activity('delete_project', "Projet supprimé: {$project['name']}");
        }

        return $result;
    }

    return false;
}

// ================================================
// GESTION DES FICHIERS
// ================================================

/**
 * Obtenir tous les fichiers d'un projet
 */
function get_project_files($project_id) {
    $sql = "SELECT uf.*, a.username as uploaded_by_username
            FROM uploaded_files uf
            LEFT JOIN admins a ON uf.uploaded_by = a.id
            WHERE uf.project_id = ?
            ORDER BY uf.uploaded_at DESC";
    return db_query($sql, [$project_id]);
}

/**
 * Obtenir un fichier par ID
 */
function get_file_by_id($file_id) {
    $sql = "SELECT * FROM uploaded_files WHERE id = ?";
    return db_query_one($sql, [$file_id]);
}

/**
 * Enregistrer un fichier uploadé
 */
function save_uploaded_file($project_id, $original_filename, $file_path, $file_size) {
    $admin_id = $_SESSION['admin_id'];

    $sql = "INSERT INTO uploaded_files (project_id, original_filename, file_path, file_size, uploaded_by)
            VALUES (?, ?, ?, ?, ?)";
    $result = db_execute($sql, [$project_id, $original_filename, $file_path, $file_size, $admin_id]);

    if ($result) {
        $file_id = db_last_insert_id();
        log_activity('upload_file', "Fichier uploadé: $original_filename dans projet #$project_id");
        return $file_id;
    }

    return false;
}

/**
 * Obtenir les PDF générés pour un fichier
 */
function get_generated_pdfs($uploaded_file_id) {
    $sql = "SELECT gp.*, u.username, u.firstname, u.lastname, u.email
            FROM generated_pdfs gp
            LEFT JOIN users u ON gp.user_id = u.id
            WHERE gp.uploaded_file_id = ?
            ORDER BY u.lastname, u.firstname";
    return db_query($sql, [$uploaded_file_id]);
}

/**
 * Enregistrer un PDF généré
 */
function save_generated_pdf($uploaded_file_id, $user_id, $project_id, $filename, $file_path, $file_size, $watermark_text) {
    $sql = "INSERT INTO generated_pdfs (uploaded_file_id, user_id, project_id, generated_filename, file_path, file_size, watermark_text)
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $result = db_execute($sql, [$uploaded_file_id, $user_id, $project_id, $filename, $file_path, $file_size, $watermark_text]);

    if ($result) {
        return db_last_insert_id();
    }

    return false;
}

/**
 * Vérifier si un PDF a été généré pour un utilisateur
 */
function has_generated_pdf($project_id, $user_id) {
    $sql = "SELECT COUNT(*) as count FROM generated_pdfs WHERE project_id = ? AND user_id = ?";
    $result = db_query_one($sql, [$project_id, $user_id]);
    return $result['count'] > 0;
}

/**
 * Obtenir les PDFs générés pour un utilisateur dans un projet
 */
function get_user_project_pdfs($user_id, $project_id) {
    $sql = "SELECT * FROM generated_pdfs WHERE user_id = ? AND project_id = ? ORDER BY generated_at DESC";
    return db_query($sql, [$user_id, $project_id]);
}

// ================================================
// GESTION DES TEMPLATES EMAIL
// ================================================

/**
 * Obtenir tous les templates email
 */
function get_all_email_templates() {
    $sql = "SELECT * FROM email_templates ORDER BY name";
    return db_query($sql);
}

/**
 * Obtenir un template par ID
 */
function get_email_template_by_id($template_id) {
    $sql = "SELECT * FROM email_templates WHERE id = ?";
    return db_query_one($sql, [$template_id]);
}

/**
 * Créer un template email
 */
function create_email_template($name, $subject, $body, $variables = []) {
    $variables_json = json_encode($variables);
    $sql = "INSERT INTO email_templates (name, subject, body, variables) VALUES (?, ?, ?, ?)";
    $result = db_execute($sql, [$name, $subject, $body, $variables_json]);

    if ($result) {
        return db_last_insert_id();
    }

    return false;
}

/**
 * Mettre à jour un template email
 */
function update_email_template($template_id, $name, $subject, $body, $variables = []) {
    $variables_json = json_encode($variables);
    $sql = "UPDATE email_templates SET name = ?, subject = ?, body = ?, variables = ? WHERE id = ?";
    return db_execute($sql, [$name, $subject, $body, $variables_json, $template_id]);
}

/**
 * Remplacer les variables dans un template
 */
function replace_template_variables($text, $variables) {
    foreach ($variables as $key => $value) {
        $text = str_replace('{{' . $key . '}}', $value, $text);
    }
    return $text;
}

// ================================================
// GESTION DES EMAILS
// ================================================

/**
 * Obtenir la configuration SMTP
 */
function get_smtp_config() {
    $sql = "SELECT * FROM smtp_config WHERE is_active = 1 ORDER BY id DESC LIMIT 1";
    return db_query_one($sql);
}

/**
 * Mettre à jour la configuration SMTP
 */
function update_smtp_config($host, $port, $encryption, $username, $password, $from_email, $from_name) {
    // Désactiver toutes les configurations existantes
    db_execute("UPDATE smtp_config SET is_active = 0");

    // Créer une nouvelle configuration
    $sql = "INSERT INTO smtp_config (host, port, encryption, username, password, from_email, from_name, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, 1)";
    return db_execute($sql, [$host, $port, $encryption, $username, $password, $from_email, $from_name]);
}

/**
 * Enregistrer un email envoyé
 */
function log_sent_email($user_id, $project_id, $recipient_email, $subject, $body, $attachments, $status = 'sent', $error_message = null) {
    $admin_id = $_SESSION['admin_id'];
    $attachments_json = json_encode($attachments);

    $sql = "INSERT INTO sent_emails (user_id, project_id, recipient_email, subject, body, attachments, sent_by, status, error_message)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    return db_execute($sql, [$user_id, $project_id, $recipient_email, $subject, $body, $attachments_json, $admin_id, $status, $error_message]);
}

/**
 * Obtenir l'historique des emails
 */
function get_email_history($limit = 100) {
    $sql = "SELECT se.*, u.username, u.firstname, u.lastname, p.name as project_name, a.username as sent_by_username
            FROM sent_emails se
            LEFT JOIN users u ON se.user_id = u.id
            LEFT JOIN projects p ON se.project_id = p.id
            LEFT JOIN admins a ON se.sent_by = a.id
            ORDER BY se.sent_at DESC
            LIMIT ?";
    return db_query($sql, [$limit]);
}

// ================================================
// JOURNALISATION
// ================================================

/**
 * Logger une activité
 */
function log_activity($action_type, $description, $metadata = []) {
    $admin_id = $_SESSION['admin_id'] ?? null;
    $ip_address = get_client_ip();
    $metadata_json = json_encode($metadata);

    $sql = "INSERT INTO activity_log (admin_id, action_type, description, metadata, ip_address)
            VALUES (?, ?, ?, ?, ?)";
    return db_execute($sql, [$admin_id, $action_type, $description, $metadata_json, $ip_address]);
}

/**
 * Obtenir l'historique des activités
 */
function get_activity_log($limit = 100) {
    $sql = "SELECT al.*, a.username as admin_username
            FROM activity_log al
            LEFT JOIN admins a ON al.admin_id = a.id
            ORDER BY al.created_at DESC
            LIMIT ?";
    return db_query($sql, [$limit]);
}

// ================================================
// STATISTIQUES
// ================================================

/**
 * Obtenir les statistiques du dashboard
 */
function get_dashboard_stats() {
    $sql = "SELECT * FROM dashboard_stats";
    return db_query_one($sql);
}

// ================================================
// UTILITAIRES FICHIERS
// ================================================

/**
 * Supprimer un dossier et son contenu
 */
function delete_directory($dir) {
    if (!file_exists($dir)) {
        return true;
    }

    if (!is_dir($dir)) {
        return unlink($dir);
    }

    foreach (scandir($dir) as $item) {
        if ($item == '.' || $item == '..') {
            continue;
        }

        if (!delete_directory($dir . DIRECTORY_SEPARATOR . $item)) {
            return false;
        }
    }

    return rmdir($dir);
}

/**
 * Créer le dossier d'un utilisateur dans un projet
 */
function create_user_project_folder($user_id, $project_name) {
    $user_folder = USERS_STORAGE_PATH . '/' . $user_id;
    $project_folder = $user_folder . '/' . sanitize_filename($project_name);

    if (!file_exists($user_folder)) {
        mkdir($user_folder, 0755, true);
    }

    if (!file_exists($project_folder)) {
        mkdir($project_folder, 0755, true);
    }

    return $project_folder;
}
