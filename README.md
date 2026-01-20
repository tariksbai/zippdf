# ZipPDF - Application de Génération de PDF Personnalisés

![Version](https://img.shields.io/badge/version-1.0.0-blue.svg)
![PHP](https://img.shields.io/badge/PHP-8.0%2B-purple.svg)
![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-orange.svg)
![Python](https://img.shields.io/badge/Python-3.8%2B-green.svg)
![License](https://img.shields.io/badge/license-MIT-green.svg)

## 📋 Description

ZipPDF est une application web professionnelle permettant de générer automatiquement des PDF personnalisés avec filigranes pour chaque utilisateur. L'application gère l'upload de fichiers PDF, la génération automatique de versions personnalisées avec filigrane en mosaïque, et l'envoi automatisé par email.

## ✨ Fonctionnalités principales

### 🚀 Gestion des projets
- Création de dossiers/projets
- Organisation hiérarchique des fichiers
- CRUD complet

### 👥 Gestion des utilisateurs
- CRUD utilisateurs
- Création automatique des dossiers utilisateurs
- Stockage organisé par utilisateur et projet

### 📄 Génération de PDF
- Upload de fichiers PDF
- Génération automatique de PDF personnalisés
- Filigrane en mosaïque diagonal contenant:
  - Nom d'utilisateur
  - Prénom et nom
  - Email
- Stockage dans `/storage/users/userID/ProjectName/`

### 📧 Envoi d'emails
- Templates d'emails personnalisables
- Variables dynamiques ({{username}}, {{firstname}}, etc.)
- Configuration SMTP flexible
- Pièces jointes automatiques
- Historique complet des envois

### 📊 Tableau de bord
- Statistiques en temps réel
- Activités récentes
- Vue d'ensemble complète

### 📝 Historique et logs
- Journal des activités
- Historique des emails
- Traçabilité complète

## 🛠️ Technologies utilisées

### Backend
- **PHP 8+** - Langage serveur
- **MySQL 8+** - Base de données
- **Python 3.8+** - Traitement PDF et filigranes

### Frontend
- **HTML5 / CSS3** - Structure et style
- **Bootstrap 5** - Framework CSS responsive
- **JavaScript** - Interactions dynamiques

### Bibliothèques
- **PHPMailer** - Envoi d'emails SMTP
- **PyPDF2** - Manipulation de PDF
- **ReportLab** - Génération de filigranes

## 📁 Architecture du projet

```
zippdf/
├── admin/                  # Interface administrateur
│   ├── dashboard.php       # Tableau de bord
│   ├── users.php           # Gestion utilisateurs
│   ├── projects.php        # Gestion projets
│   ├── upload.php          # Upload et génération PDF
│   ├── send_emails.php     # Envoi d'emails
│   ├── smtp_config.php     # Configuration SMTP
│   ├── email_templates.php # Templates emails
│   ├── history.php         # Historique
│   ├── login.php           # Authentification
│   └── logout.php          # Déconnexion
├── assets/                 # Ressources statiques
│   ├── css/style.css       # Styles personnalisés
│   ├── js/app.js          # Scripts JavaScript
│   └── images/
├── config/                 # Configuration
│   ├── config.php          # Configuration principale
│   └── database.php        # Connexion base de données
├── database/               # Scripts SQL
│   └── schema.sql          # Schéma complet de la BD
├── includes/               # Fichiers inclus
│   ├── functions.php       # Fonctions utilitaires
│   ├── header.php          # En-tête des pages
│   └── footer.php          # Pied de page
├── scripts/                # Scripts Python
│   └── add_watermark.py    # Ajout de filigrane
├── storage/                # Stockage des fichiers
│   ├── users/              # Dossiers utilisateurs
│   └── projects/           # Dossiers projets
├── vendor/                 # Dépendances Composer
├── composer.json           # Dépendances PHP
├── requirements.txt        # Dépendances Python
├── index.php               # Page d'accueil
└── README.md               # Documentation
```

## 📥 Installation rapide

### Windows (WAMP)

```bash
# 1. Copier dans C:/wamp64/www/zippdf
# 2. Installer dépendances
composer install
pip install -r requirements.txt

# 3. Créer la base
mysql -u root < database/schema.sql

# 4. Configurer config/config.php
# 5. Accéder: http://localhost/zippdf
```

### Ubuntu 24 LTS

```bash
# 1. Installer dépendances
sudo apt update && sudo apt install apache2 php8.1 php8.1-mysql mysql-server python3 python3-pip composer

# 2. Cloner et installer
cd /var/www/html
sudo git clone <url> zippdf
cd zippdf
composer install
pip3 install -r requirements.txt

# 3. Base de données
sudo mysql < database/schema.sql

# 4. Permissions
sudo chown -R www-data:www-data .
sudo chmod -R 755 .
sudo chmod -R 775 storage/

# 5. Accéder: http://localhost/zippdf
```

## 🎯 Utilisation

### Connexion
- URL: http://localhost/zippdf
- User: `admin`
- Pass: `admin123`

### Workflow
1. **Créer des utilisateurs** → Utilisateurs → Ajouter
2. **Créer un projet** → Projets → Créer
3. **Uploader PDF** → Upload PDF → Sélectionner projet + utilisateurs + fichier
4. **Envoyer emails** → Envoi Emails → Sélectionner + Envoyer

### Variables de template
- `{{username}}` - Nom d'utilisateur
- `{{firstname}}` - Prénom
- `{{lastname}}` - Nom
- `{{email}}` - Email
- `{{foldername}}` - Nom du projet

## 🔧 Configuration

### Base de données
Éditer `config/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'zippdf');
define('DB_USER', 'root');
define('DB_PASS', 'votre_mdp');
```

### SMTP
Via l'interface: Configuration > SMTP

**Gmail:**
- smtp.gmail.com:587 (TLS)
- Utiliser un mot de passe d'application

## 🐛 Dépannage

```bash
# Python ne marche pas
python3 --version
pip3 install -r requirements.txt

# Permissions Ubuntu
sudo chmod -R 775 storage/
sudo chown -R www-data:www-data .

# PHPMailer manquant
composer install
```

## 📊 Base de données

Tables: admins, users, projects, uploaded_files, generated_pdfs, email_templates, sent_emails, smtp_config, activity_log

## 🔒 Sécurité

⚠️ **Application pour environnement INTERNE LOCAL**
- Pas d'exposition Internet recommandée
- Sécurité basique (auth simple)
- HTTP local uniquement

## 📄 Licence

MIT - Libre d'utilisation

---

**ZipPDF v1.0.0** - 2026