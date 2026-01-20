# Installation ZipPDF sur Ubuntu 24 LTS

## Prérequis

- Ubuntu 24.04 LTS (Desktop ou Server)
- Accès root/sudo
- Connexion Internet

## Installation complète automatique

```bash
# Télécharger et exécuter le script d'installation
curl -O https://raw.githubusercontent.com/votre-repo/zippdf/main/install-ubuntu.sh
chmod +x install-ubuntu.sh
sudo ./install-ubuntu.sh
```

## Installation manuelle

### Étape 1: Mise à jour du système

```bash
sudo apt update
sudo apt upgrade -y
```

### Étape 2: Installer Apache2

```bash
sudo apt install apache2 -y
sudo systemctl start apache2
sudo systemctl enable apache2

# Vérifier
sudo systemctl status apache2
```

### Étape 3: Installer PHP 8.1+

```bash
sudo apt install php php-cli php-fpm php-mysql php-xml php-mbstring php-curl php-zip php-gd -y

# Vérifier
php --version
```

### Étape 4: Installer MySQL 8.0+

```bash
sudo apt install mysql-server -y
sudo systemctl start mysql
sudo systemctl enable mysql

# Sécuriser MySQL
sudo mysql_secure_installation
```

Répondez aux questions:
- Remove anonymous users? **Y**
- Disallow root login remotely? **Y**
- Remove test database? **Y**
- Reload privilege tables? **Y**

### Étape 5: Installer Python 3 et pip

```bash
sudo apt install python3 python3-pip python3-venv -y

# Vérifier
python3 --version
pip3 --version
```

### Étape 6: Installer Composer

```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
sudo chmod +x /usr/local/bin/composer

# Vérifier
composer --version
```

### Étape 7: Cloner/copier le projet

```bash
cd /var/www/html
sudo git clone https://github.com/votre-repo/zippdf.git zippdf
# OU copier le dossier si vous l'avez déjà
sudo cp -r /chemin/vers/zippdf /var/www/html/

cd /var/www/html/zippdf
```

### Étape 8: Installer les dépendances

#### Dépendances PHP (Composer)
```bash
cd /var/www/html/zippdf
sudo composer install --no-dev --optimize-autoloader
```

#### Dépendances Python
```bash
sudo pip3 install -r requirements.txt
```

### Étape 9: Créer la base de données

```bash
# Se connecter à MySQL
sudo mysql

# Dans le prompt MySQL:
CREATE DATABASE zippdf CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'zippdf_user'@'localhost' IDENTIFIED BY 'votre_mot_de_passe_secure';
GRANT ALL PRIVILEGES ON zippdf.* TO 'zippdf_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;

# Importer le schéma
sudo mysql zippdf < /var/www/html/zippdf/database/schema.sql
```

### Étape 10: Configurer l'application

```bash
sudo nano /var/www/html/zippdf/config/config.php
```

Modifier les lignes suivantes:

```php
// Ligne ~23
define('BASE_URL', 'http://votre-domaine.com/zippdf');
// OU pour localhost:
define('BASE_URL', 'http://localhost/zippdf');

// Lignes ~42-46
define('DB_HOST', 'localhost');
define('DB_NAME', 'zippdf');
define('DB_USER', 'zippdf_user');
define('DB_PASS', 'votre_mot_de_passe_secure');

// Ligne ~59
define('PYTHON_EXECUTABLE', 'python3');
```

Sauvegarder: `Ctrl+X` puis `Y` puis `Entrée`

### Étape 11: Configurer les permissions

```bash
cd /var/www/html/zippdf

# Propriétaire
sudo chown -R www-data:www-data /var/www/html/zippdf

# Permissions de base
sudo chmod -R 755 /var/www/html/zippdf

# Permissions spéciales pour les dossiers d'écriture
sudo chmod -R 775 storage/
sudo chmod -R 775 logs/

# Créer le dossier logs s'il n'existe pas
sudo mkdir -p logs
sudo chown www-data:www-data logs
sudo chmod 775 logs
```

### Étape 12: Configurer Apache

#### Option A: Sous-dossier (plus simple)

L'application est accessible via http://localhost/zippdf

Aucune configuration supplémentaire nécessaire.

#### Option B: VirtualHost (recommandé pour production)

```bash
sudo nano /etc/apache2/sites-available/zippdf.conf
```

Ajouter:

```apache
<VirtualHost *:80>
    ServerName zippdf.local
    ServerAlias www.zippdf.local
    DocumentRoot /var/www/html/zippdf

    <Directory /var/www/html/zippdf>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/zippdf_error.log
    CustomLog ${APACHE_LOG_DIR}/zippdf_access.log combined
</VirtualHost>
```

Activer le site:

```bash
sudo a2ensite zippdf.conf
sudo a2enmod rewrite
sudo systemctl restart apache2

# Ajouter au fichier hosts
sudo nano /etc/hosts
# Ajouter: 127.0.0.1 zippdf.local
```

### Étape 13: Tester l'installation

#### Tester Apache
```bash
curl http://localhost/zippdf
```

#### Tester Python
```bash
python3 /var/www/html/zippdf/scripts/add_watermark.py
# Devrait afficher l'usage
```

#### Tester MySQL
```bash
mysql -u zippdf_user -p zippdf -e "SHOW TABLES;"
```

### Étape 14: Accéder à l'application

Ouvrir dans un navigateur:
- http://localhost/zippdf (sous-dossier)
- OU http://zippdf.local (VirtualHost)

**Identifiants:**
- Utilisateur: `admin`
- Mot de passe: `admin123`

### Étape 15: Configuration SMTP

Via l'interface web:
1. Configuration > SMTP
2. Entrer les identifiants de votre serveur SMTP

## Configuration firewall (optionnel)

```bash
sudo ufw allow 'Apache Full'
sudo ufw enable
sudo ufw status
```

## Sécurité production

### 1. Changer le mot de passe admin

Via l'interface ou en base:
```bash
mysql -u zippdf_user -p zippdf
UPDATE admins SET password = '$2y$10$NOUVEAU_HASH' WHERE username = 'admin';
```

Générer le hash en PHP:
```php
<?php echo password_hash('nouveau_mdp', PASSWORD_BCRYPT); ?>
```

### 2. Désactiver l'affichage des erreurs

Dans `config/config.php`:
```php
define('ENVIRONMENT', 'prod');
```

### 3. HTTPS avec Let's Encrypt

```bash
sudo apt install certbot python3-certbot-apache -y
sudo certbot --apache -d votre-domaine.com
```

### 4. Sauvegardes automatiques

```bash
sudo nano /etc/cron.daily/backup-zippdf
```

```bash
#!/bin/bash
mysqldump -u zippdf_user -p'mot_de_passe' zippdf | gzip > /backup/zippdf_$(date +%Y%m%d).sql.gz
tar -czf /backup/zippdf_files_$(date +%Y%m%d).tar.gz /var/www/html/zippdf/storage
find /backup -name "zippdf_*" -mtime +30 -delete
```

```bash
sudo chmod +x /etc/cron.daily/backup-zippdf
```

## Dépannage Ubuntu

### Apache ne démarre pas
```bash
sudo systemctl status apache2
sudo journalctl -xe

# Vérifier la syntaxe
sudo apache2ctl configtest

# Vérifier les ports
sudo netstat -tulpn | grep :80
```

### Erreur "permission denied" sur storage/
```bash
sudo chown -R www-data:www-data /var/www/html/zippdf
sudo chmod -R 775 /var/www/html/zippdf/storage
sudo chmod -R 775 /var/www/html/zippdf/logs
```

### Python script échoue
```bash
# Vérifier les modules
pip3 list

# Réinstaller
sudo pip3 install --upgrade -r requirements.txt

# Tester manuellement
python3 /var/www/html/zippdf/scripts/add_watermark.py
```

### Erreur MySQL "Access denied"
```bash
sudo mysql
ALTER USER 'zippdf_user'@'localhost' IDENTIFIED WITH mysql_native_password BY 'nouveau_mdp';
FLUSH PRIVILEGES;
EXIT;
```

### PHPMailer ne fonctionne pas
```bash
# Vérifier Composer
cd /var/www/html/zippdf
composer install

# Vérifier vendor/
ls -la vendor/phpmailer/
```

## Commandes utiles

```bash
# Services
sudo systemctl restart apache2
sudo systemctl restart mysql
sudo systemctl status apache2

# Logs
sudo tail -f /var/log/apache2/error.log
sudo tail -f /var/www/html/zippdf/logs/app.log

# Permissions rapides
sudo chown -R www-data:www-data /var/www/html/zippdf
sudo chmod -R 755 /var/www/html/zippdf
sudo chmod -R 775 /var/www/html/zippdf/storage

# MySQL
mysql -u zippdf_user -p zippdf
sudo mysql -e "SHOW DATABASES;"

# Python
python3 --version
pip3 list | grep -i pdf
```

## Performance

### Activer OPcache
```bash
sudo nano /etc/php/8.1/apache2/php.ini
```

Décommenter/ajouter:
```ini
opcache.enable=1
opcache.memory_consumption=128
opcache.max_accelerated_files=4000
opcache.revalidate_freq=60
```

```bash
sudo systemctl restart apache2
```

### Optimiser MySQL
```bash
sudo nano /etc/mysql/mysql.conf.d/mysqld.cnf
```

Ajouter:
```ini
[mysqld]
innodb_buffer_pool_size = 256M
max_connections = 100
```

```bash
sudo systemctl restart mysql
```

## Migration depuis Windows

1. Exporter la base depuis Windows (phpMyAdmin > Export)
2. Copier le dossier `storage/` complet
3. Importer la base sur Ubuntu
4. Ajuster les permissions

---

**Support Ubuntu**
- Forum Ubuntu: https://ubuntuforums.org/
- Documentation: https://help.ubuntu.com/
