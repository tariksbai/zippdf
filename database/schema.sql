-- ================================================
-- ZipPDF - Base de données complète
-- ================================================
-- Date: 2026-01-20
-- Description: Schema complet pour l'application ZipPDF
-- ================================================

-- Créer la base de données
CREATE DATABASE IF NOT EXISTS zippdf CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE zippdf;

-- ================================================
-- Table: admins
-- Description: Gestion des administrateurs
-- ================================================
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin par défaut: admin / admin123
-- Password: admin123 (hashé en bcrypt)
INSERT INTO admins (username, password, email) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@zippdf.local');

-- ================================================
-- Table: users
-- Description: Liste des utilisateurs destinataires
-- ================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    firstname VARCHAR(100) NOT NULL,
    lastname VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Utilisateurs de test
INSERT INTO users (username, firstname, lastname, email) VALUES
('jdupont', 'Jean', 'Dupont', 'jean.dupont@example.com'),
('mmartin', 'Marie', 'Martin', 'marie.martin@example.com'),
('pdurand', 'Pierre', 'Durand', 'pierre.durand@example.com'),
('sleblanc', 'Sophie', 'Leblanc', 'sophie.leblanc@example.com'),
('lmoreau', 'Luc', 'Moreau', 'luc.moreau@example.com');

-- ================================================
-- Table: projects
-- Description: Dossiers/Projets créés par l'admin
-- ================================================
CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL UNIQUE,
    description TEXT,
    folder_path VARCHAR(500) NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- Table: uploaded_files
-- Description: Fichiers PDF uploadés par l'admin
-- ================================================
CREATE TABLE IF NOT EXISTS uploaded_files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT NOT NULL,
    uploaded_by INT NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_project (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- Table: generated_pdfs
-- Description: PDF générés avec filigrane pour chaque utilisateur
-- ================================================
CREATE TABLE IF NOT EXISTS generated_pdfs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uploaded_file_id INT NOT NULL,
    user_id INT NOT NULL,
    project_id INT NOT NULL,
    generated_filename VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT NOT NULL,
    watermark_text TEXT,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_file_id) REFERENCES uploaded_files(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_project (project_id),
    INDEX idx_uploaded_file (uploaded_file_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- Table: email_templates
-- Description: Templates d'emails personnalisables
-- ================================================
CREATE TABLE IF NOT EXISTS email_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    subject VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    variables TEXT COMMENT 'JSON: liste des variables disponibles',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Template par défaut
INSERT INTO email_templates (name, subject, body, variables) VALUES
('default',
 'Documents personnalisés - {{foldername}}',
 'Bonjour {{firstname}} {{lastname}},\n\nVeuillez trouver ci-joint le dossier {{foldername}} avec vos documents personnalisés.\n\nCordialement,\nL\'équipe ZipPDF',
 '["username", "firstname", "lastname", "email", "foldername"]');

-- ================================================
-- Table: sent_emails
-- Description: Historique des emails envoyés
-- ================================================
CREATE TABLE IF NOT EXISTS sent_emails (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    project_id INT NOT NULL,
    recipient_email VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    attachments TEXT COMMENT 'JSON: liste des fichiers attachés',
    sent_by INT NOT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('sent', 'failed') DEFAULT 'sent',
    error_message TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (sent_by) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_project (project_id),
    INDEX idx_sent_at (sent_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- Table: smtp_config
-- Description: Configuration SMTP pour l'envoi d'emails
-- ================================================
CREATE TABLE IF NOT EXISTS smtp_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    host VARCHAR(255) NOT NULL,
    port INT NOT NULL DEFAULT 587,
    encryption VARCHAR(10) NOT NULL DEFAULT 'tls' COMMENT 'tls ou ssl',
    username VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL,
    from_email VARCHAR(255) NOT NULL,
    from_name VARCHAR(255) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Configuration SMTP par défaut (à modifier)
INSERT INTO smtp_config (host, port, encryption, username, password, from_email, from_name) VALUES
('smtp.gmail.com', 587, 'tls', 'votre-email@gmail.com', 'votre-mot-de-passe', 'noreply@zippdf.local', 'ZipPDF System');

-- ================================================
-- Table: activity_log
-- Description: Journalisation de toutes les actions
-- ================================================
CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT,
    action_type VARCHAR(100) NOT NULL COMMENT 'upload, generate, send_email, create_project, etc.',
    description TEXT NOT NULL,
    metadata TEXT COMMENT 'JSON: données supplémentaires',
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL,
    INDEX idx_action_type (action_type),
    INDEX idx_created_at (created_at),
    INDEX idx_admin (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- Vue: dashboard_stats
-- Description: Statistiques pour le tableau de bord
-- ================================================
CREATE OR REPLACE VIEW dashboard_stats AS
SELECT
    (SELECT COUNT(*) FROM users) as total_users,
    (SELECT COUNT(*) FROM projects) as total_projects,
    (SELECT COUNT(*) FROM uploaded_files) as total_uploaded_files,
    (SELECT COUNT(*) FROM generated_pdfs) as total_generated_pdfs,
    (SELECT COUNT(*) FROM sent_emails WHERE status = 'sent') as total_emails_sent,
    (SELECT COUNT(*) FROM sent_emails WHERE status = 'failed') as total_emails_failed;

-- ================================================
-- Fin du script
-- ================================================
