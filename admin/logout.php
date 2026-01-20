<?php
/**
 * ZipPDF - Déconnexion
 */

require_once __DIR__ . '/../config/config.php';

// Logger la déconnexion
log_activity('logout', "Déconnexion");

// Détruire la session
session_destroy();

// Rediriger vers la page de login
redirect(BASE_URL . '/admin/login.php');
