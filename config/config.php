<?php
/**
 * ZipPDF - Configuration principale
 *
 * @version 1.0.0
 * @date 2026-01-20
 */

// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ================================================
// CONFIGURATION DE BASE
// ================================================

// Chemin racine de l'application
define('ROOT_PATH', dirname(__DIR__));

// URL de base de l'application
define('BASE_URL', 'http://localhost/zippdf');

// Environnement (dev ou prod)
define('ENVIRONMENT', 'dev'); // Changer en 'prod' pour la production

// Activer l'affichage des erreurs en développement
if (ENVIRONMENT === 'dev') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// ================================================
// CONFIGURATION BASE DE DONNÉES
// ================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'zippdf');
define('DB_USER', 'root');
define('DB_PASS', ''); // Vide pour WAMP, à configurer pour Ubuntu
define('DB_CHARSET', 'utf8mb4');

// ================================================
// CONFIGURATION DES CHEMINS
// ================================================

// Dossiers de stockage
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('USERS_STORAGE_PATH', STORAGE_PATH . '/users');
define('PROJECTS_STORAGE_PATH', STORAGE_PATH . '/projects');

// Dossiers assets
define('ASSETS_PATH', ROOT_PATH . '/assets');
define('CSS_PATH', ASSETS_PATH . '/css');
define('JS_PATH', ASSETS_PATH . '/js');
define('IMAGES_PATH', ASSETS_PATH . '/images');

// Scripts
define('SCRIPTS_PATH', ROOT_PATH . '/scripts');

// ================================================
// CONFIGURATION PYTHON
// ================================================

// Chemin vers l'exécutable Python
// Windows (WAMP): 'python' ou 'C:/Python310/python.exe'
// Ubuntu: 'python3'
define('PYTHON_EXECUTABLE', 'python3');

// Script Python pour le filigrane
define('WATERMARK_SCRIPT', SCRIPTS_PATH . '/add_watermark.py');

// ================================================
// CONFIGURATION UPLOAD
// ================================================

// Taille maximale des fichiers (en octets) - 50MB
define('MAX_FILE_SIZE', 50 * 1024 * 1024);

// Extensions autorisées
define('ALLOWED_EXTENSIONS', ['pdf']);

// ================================================
// CONFIGURATION SESSION
// ================================================

define('SESSION_TIMEOUT', 3600); // 1 heure

// ================================================
// CONFIGURATION EMAIL
// ================================================

// Utiliser PHPMailer
define('USE_PHPMAILER', true);

// Timeout pour l'envoi d'emails (secondes)
define('EMAIL_TIMEOUT', 30);

// ================================================
// CONFIGURATION SÉCURITÉ
// ================================================

// Clé de chiffrement (à changer en production)
define('ENCRYPTION_KEY', 'zippdf-secret-key-2026');

// Salt pour les mots de passe (utilisé avec bcrypt)
define('PASSWORD_COST', 10);

// ================================================
// TIMEZONE
// ================================================

date_default_timezone_set('Europe/Paris');

// ================================================
// AUTOLOAD DES FICHIERS COMMUNS
// ================================================

// Inclure la connexion à la base de données
require_once ROOT_PATH . '/config/database.php';

// Inclure les fonctions utilitaires
require_once ROOT_PATH . '/includes/functions.php';

// ================================================
// CONSTANTES UTILES
// ================================================

define('APP_NAME', 'ZipPDF');
define('APP_VERSION', '1.0.0');
define('APP_AUTHOR', 'ZipPDF Team');

// ================================================
// CONFIGURATION DES LOGS
// ================================================

define('LOG_PATH', ROOT_PATH . '/logs');
define('LOG_FILE', LOG_PATH . '/app.log');

// Créer le dossier logs s'il n'existe pas
if (!file_exists(LOG_PATH)) {
    mkdir(LOG_PATH, 0755, true);
}

// ================================================
// FONCTIONS HELPERS
// ================================================

/**
 * Écrire dans le fichier de log
 */
function write_log($message, $level = 'INFO') {
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] [$level] $message" . PHP_EOL;
    file_put_contents(LOG_FILE, $log_entry, FILE_APPEND);
}

/**
 * Rediriger vers une page
 */
function redirect($url) {
    header("Location: $url");
    exit;
}

/**
 * Vérifier si l'utilisateur est connecté
 */
function is_logged_in() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

/**
 * Protéger une page (nécessite connexion)
 */
function require_login() {
    if (!is_logged_in()) {
        redirect(BASE_URL . '/admin/login.php');
    }
}

/**
 * Formater la taille d'un fichier
 */
function format_file_size($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' B';
    }
}

/**
 * Nettoyer une chaîne pour un nom de fichier
 */
function sanitize_filename($filename) {
    // Supprimer les caractères spéciaux
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    return $filename;
}

/**
 * Obtenir l'adresse IP du client
 */
function get_client_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
}
