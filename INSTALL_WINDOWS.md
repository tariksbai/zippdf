# Installation ZipPDF sur Windows 10 avec WAMP Server

## Prérequis

- Windows 10
- WAMP Server (ou XAMPP) installé
- Python 3.8+ installé
- Composer installé

## Étape 1: Télécharger et installer WAMP

1. Télécharger WAMP depuis https://www.wampserver.com/
2. Installer WAMP dans `C:/wamp64/`
3. Vérifier que les services sont démarrés (icône verte)

## Étape 2: Installer Python

1. Télécharger Python depuis https://www.python.org/downloads/
2. **Important:** Cocher "Add Python to PATH" pendant l'installation
3. Vérifier l'installation:
```cmd
python --version
pip --version
```

## Étape 3: Installer Composer

1. Télécharger depuis https://getcomposer.org/download/
2. Installer avec les options par défaut
3. Vérifier:
```cmd
composer --version
```

## Étape 4: Copier le projet

1. Copier le dossier `zippdf/` dans `C:/wamp64/www/`
2. Le chemin final devrait être: `C:/wamp64/www/zippdf/`

## Étape 5: Installer les dépendances PHP

```cmd
cd C:/wamp64/www/zippdf
composer install
```

Si erreur "composer not found", utiliser le chemin complet:
```cmd
C:/ProgramData/ComposerSetup/bin/composer.bat install
```

## Étape 6: Installer les dépendances Python

```cmd
cd C:/wamp64/www/zippdf
pip install -r requirements.txt
```

Si erreur, essayer:
```cmd
python -m pip install -r requirements.txt
```

## Étape 7: Configurer MySQL

### Option A: Via phpMyAdmin

1. Ouvrir http://localhost/phpmyadmin
2. Onglet "SQL"
3. Copier-coller le contenu de `database/schema.sql`
4. Cliquer "Exécuter"

### Option B: Via ligne de commande

```cmd
cd C:/wamp64/www/zippdf
C:/wamp64/bin/mysql/mysql8.0.X/bin/mysql.exe -u root < database/schema.sql
```

Remplacer `mysql8.0.X` par votre version MySQL.

## Étape 8: Configurer l'application

Éditer `config/config.php`:

```php
// Ligne ~23
define('BASE_URL', 'http://localhost/zippdf');

// Lignes ~42-46
define('DB_HOST', 'localhost');
define('DB_NAME', 'zippdf');
define('DB_USER', 'root');
define('DB_PASS', ''); // Vide par défaut pour WAMP

// Ligne ~59
define('PYTHON_EXECUTABLE', 'python'); // ou 'C:/Python310/python.exe'
```

## Étape 9: Configurer les permissions

Créer les dossiers manquants:
```cmd
cd C:/wamp64/www/zippdf
mkdir logs
```

## Étape 10: Tester l'installation

### Tester Apache + PHP
1. Ouvrir http://localhost/zippdf
2. Vous devriez voir la page de connexion

### Tester Python
```cmd
cd C:/wamp64/www/zippdf
python scripts/add_watermark.py
```
Devrait afficher l'usage du script.

### Tester la connexion MySQL
1. Se connecter avec admin/admin123
2. Voir le dashboard avec les statistiques

## Étape 11: Configuration SMTP (optionnel)

Via l'interface web:
1. Se connecter
2. Aller dans Configuration > SMTP
3. Configurer avec vos identifiants Gmail/Outlook

**Pour Gmail:**
- Serveur: smtp.gmail.com
- Port: 587
- Cryptage: TLS
- Username: votre.email@gmail.com
- Password: [Mot de passe d'application](https://support.google.com/accounts/answer/185833)

## Dépannage Windows

### Apache ne démarre pas
```
- Vérifier qu'aucun autre serveur n'utilise le port 80
- Nettoyer les logs: C:/wamp64/logs/
- Redémarrer WAMP en tant qu'administrateur
```

### PHP ne trouve pas les extensions
```
1. Clic gauche sur icône WAMP
2. PHP > Extensions PHP
3. Activer: mysqli, pdo_mysql, mbstring
```

### Python pas trouvé
```cmd
# Ajouter au PATH système
set PATH=%PATH%;C:\Python310;C:\Python310\Scripts

# Ou utiliser le chemin complet dans config.php
define('PYTHON_EXECUTABLE', 'C:/Python310/python.exe');
```

### Composer échoue
```cmd
# Nettoyer le cache
composer clear-cache

# Réinstaller
composer install --no-cache
```

### Erreur permissions storage/
```
Clic droit sur C:/wamp64/www/zippdf/storage
> Propriétés > Sécurité > Modifier
> Ajouter "Tout le monde" avec contrôle total
```

## Structure finale Windows

```
C:/wamp64/www/zippdf/
├── admin/
├── assets/
├── config/
├── database/
├── includes/
├── scripts/
├── storage/
│   ├── users/
│   └── projects/
├── vendor/          <- Créé par composer install
├── logs/            <- À créer manuellement
└── composer.json
```

## URLs d'accès

- Application: http://localhost/zippdf
- phpMyAdmin: http://localhost/phpmyadmin
- WAMP: http://localhost

## Identifiants par défaut

- Utilisateur: `admin`
- Mot de passe: `admin123`

⚠️ **Changez le mot de passe après la première connexion!**

## Commandes utiles

```cmd
# Démarrer les services WAMP
net start wampapache64
net start wampmysqld64

# Arrêter les services
net stop wampapache64
net stop wampmysqld64

# Vérifier Python
python --version
pip list

# Vérifier Composer
composer --version
composer show

# Logs
type C:\wamp64\logs\apache_error.log
type C:\wamp64\logs\php_error.log
```

## Migration vers Ubuntu

Voir [INSTALL_UBUNTU.md](INSTALL_UBUNTU.md) pour migrer de Windows vers Ubuntu.

---

**Support Windows**
- WAMP Forum: https://forum.wampserver.com/
- PHP Windows: https://windows.php.net/
- Python Windows: https://www.python.org/downloads/windows/
