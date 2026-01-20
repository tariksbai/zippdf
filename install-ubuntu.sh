#!/bin/bash
###############################################################################
# ZipPDF - Script d'installation automatique pour Ubuntu 24 LTS
# Version: 1.0.0
# Date: 2026-01-20
###############################################################################

set -e

echo "======================================"
echo "  ZipPDF - Installation Ubuntu 24"
echo "======================================"
echo ""

# Vérifier si root
if [ "$EUID" -ne 0 ]; then
    echo "Erreur: Ce script doit être exécuté en tant que root (sudo)"
    exit 1
fi

# Variables
DB_NAME="zippdf"
DB_USER="zippdf_user"
DB_PASS=$(openssl rand -base64 12)
INSTALL_DIR="/var/www/html/zippdf"
CURRENT_DIR=$(pwd)

echo "Configuration:"
echo "  - Dossier: $INSTALL_DIR"
echo "  - Base de données: $DB_NAME"
echo "  - Utilisateur DB: $DB_USER"
echo "  - Mot de passe DB: $DB_PASS (sera sauvegardé dans credentials.txt)"
echo ""

read -p "Continuer l'installation? (y/n) " -n 1 -r
echo
if [[ ! $REPLY =~ ^[Yy]$ ]]; then
    exit 1
fi

# Mise à jour système
echo "[1/10] Mise à jour du système..."
apt update -qq
apt upgrade -y -qq

# Installation Apache
echo "[2/10] Installation d'Apache2..."
apt install apache2 -y -qq
systemctl start apache2
systemctl enable apache2

# Installation PHP
echo "[3/10] Installation de PHP 8.1+..."
apt install php php-cli php-fpm php-mysql php-xml php-mbstring php-curl php-zip php-gd -y -qq

# Installation MySQL
echo "[4/10] Installation de MySQL..."
apt install mysql-server -y -qq
systemctl start mysql
systemctl enable mysql

# Installation Python
echo "[5/10] Installation de Python3..."
apt install python3 python3-pip python3-venv -y -qq

# Installation Composer
echo "[6/10] Installation de Composer..."
if [ ! -f /usr/local/bin/composer ]; then
    curl -sS https://getcomposer.org/installer | php
    mv composer.phar /usr/local/bin/composer
    chmod +x /usr/local/bin/composer
fi

# Copier les fichiers
echo "[7/10] Installation des fichiers de l'application..."
if [ "$CURRENT_DIR" != "$INSTALL_DIR" ]; then
    mkdir -p /var/www/html
    cp -r "$CURRENT_DIR" "$INSTALL_DIR"
fi

cd "$INSTALL_DIR"

# Installer dépendances
echo "[8/10] Installation des dépendances..."
composer install --no-dev --optimize-autoloader -q
pip3 install -r requirements.txt -q

# Configuration base de données
echo "[9/10] Configuration de la base de données..."
mysql <<MYSQL_SCRIPT
CREATE DATABASE IF NOT EXISTS $DB_NAME CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON $DB_NAME.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;
MYSQL_SCRIPT

# Importer le schéma
mysql "$DB_NAME" < "$INSTALL_DIR/database/schema.sql"

# Configuration de l'application
echo "[10/10] Configuration de l'application..."

# Mettre à jour config.php
sed -i "s/define('DB_USER', 'root');/define('DB_USER', '$DB_USER');/" "$INSTALL_DIR/config/config.php"
sed -i "s/define('DB_PASS', '');/define('DB_PASS', '$DB_PASS');/" "$INSTALL_DIR/config/config.php"

# Permissions
chown -R www-data:www-data "$INSTALL_DIR"
chmod -R 755 "$INSTALL_DIR"
chmod -R 775 "$INSTALL_DIR/storage"
chmod -R 775 "$INSTALL_DIR/logs"

# Créer dossiers manquants
mkdir -p "$INSTALL_DIR/logs"
chown www-data:www-data "$INSTALL_DIR/logs"

# Sauvegarder les identifiants
cat > "$INSTALL_DIR/credentials.txt" <<EOF
====================================
ZipPDF - Identifiants d'installation
====================================

Base de données MySQL:
  - Nom: $DB_NAME
  - Utilisateur: $DB_USER
  - Mot de passe: $DB_PASS
  - Host: localhost

Application Web:
  - URL: http://localhost/zippdf
  - Utilisateur admin: admin
  - Mot de passe admin: admin123

IMPORTANT:
  1. Changez le mot de passe admin après la première connexion
  2. Supprimez ce fichier après avoir noté les identifiants
  3. Configurez SMTP via l'interface web

Installation terminée le: $(date)
====================================
EOF

chmod 600 "$INSTALL_DIR/credentials.txt"

# Redémarrer Apache
systemctl restart apache2

echo ""
echo "======================================"
echo "  Installation terminée avec succès!"
echo "======================================"
echo ""
echo "Accès à l'application:"
echo "  URL: http://localhost/zippdf"
echo "  Utilisateur: admin"
echo "  Mot de passe: admin123"
echo ""
echo "Identifiants sauvegardés dans: $INSTALL_DIR/credentials.txt"
echo ""
echo "Prochaines étapes:"
echo "  1. Ouvrir http://localhost/zippdf"
echo "  2. Se connecter avec admin/admin123"
echo "  3. CHANGER le mot de passe admin"
echo "  4. Configurer SMTP (Configuration > SMTP)"
echo "  5. Supprimer le fichier credentials.txt"
echo ""
echo "Documentation:"
echo "  - README.md"
echo "  - INSTALL_UBUNTU.md"
echo ""
