<?php
/**
 * ZipPDF - Configuration SMTP
 */

require_once __DIR__ . '/../config/config.php';

$page_title = 'Configuration SMTP';

$success = '';
$error = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = trim($_POST['host'] ?? '');
    $port = intval($_POST['port'] ?? 587);
    $encryption = $_POST['encryption'] ?? 'tls';
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $from_email = trim($_POST['from_email'] ?? '');
    $from_name = trim($_POST['from_name'] ?? '');

    if ($host && $port && $username && $password && $from_email && $from_name) {
        if (update_smtp_config($host, $port, $encryption, $username, $password, $from_email, $from_name)) {
            $success = "Configuration SMTP enregistrée avec succès";
            log_activity('smtp_config', "Configuration SMTP mise à jour");
        } else {
            $error = "Erreur lors de l'enregistrement de la configuration";
        }
    } else {
        $error = "Tous les champs sont obligatoires";
    }
}

// Récupérer la configuration actuelle
$smtp_config = get_smtp_config();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h1 class="mb-4">
            <i class="bi bi-envelope-at-fill me-2"></i>
            Configuration SMTP
        </h1>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle-fill me-2"></i>
        <?php echo htmlspecialchars($success); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-gear me-2"></i>
                Paramètres SMTP
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="host" class="form-label">Serveur SMTP *</label>
                            <input type="text" class="form-control" id="host" name="host"
                                   value="<?php echo htmlspecialchars($smtp_config['host'] ?? 'smtp.gmail.com'); ?>" required>
                            <div class="form-text">Ex: smtp.gmail.com, smtp.office365.com</div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="port" class="form-label">Port *</label>
                            <input type="number" class="form-control" id="port" name="port"
                                   value="<?php echo $smtp_config['port'] ?? 587; ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="encryption" class="form-label">Type de cryptage *</label>
                        <select class="form-select" id="encryption" name="encryption" required>
                            <option value="tls" <?php echo ($smtp_config['encryption'] ?? 'tls') === 'tls' ? 'selected' : ''; ?>>TLS (recommandé pour port 587)</option>
                            <option value="ssl" <?php echo ($smtp_config['encryption'] ?? '') === 'ssl' ? 'selected' : ''; ?>>SSL (pour port 465)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="username" class="form-label">Nom d'utilisateur SMTP *</label>
                        <input type="text" class="form-control" id="username" name="username"
                               value="<?php echo htmlspecialchars($smtp_config['username'] ?? ''); ?>" required>
                        <div class="form-text">Généralement votre adresse email complète</div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Mot de passe SMTP *</label>
                        <input type="password" class="form-control" id="password" name="password"
                               value="<?php echo htmlspecialchars($smtp_config['password'] ?? ''); ?>" required>
                        <div class="form-text">Pour Gmail, utilisez un "mot de passe d'application"</div>
                    </div>

                    <hr class="my-4">

                    <div class="mb-3">
                        <label for="from_email" class="form-label">Email expéditeur *</label>
                        <input type="email" class="form-control" id="from_email" name="from_email"
                               value="<?php echo htmlspecialchars($smtp_config['from_email'] ?? ''); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="from_name" class="form-label">Nom expéditeur *</label>
                        <input type="text" class="form-control" id="from_name" name="from_name"
                               value="<?php echo htmlspecialchars($smtp_config['from_name'] ?? 'ZipPDF System'); ?>" required>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-save me-2"></i>
                            Enregistrer la configuration
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-info">
            <div class="card-header bg-info text-white">
                <i class="bi bi-info-circle me-2"></i>
                Configurations courantes
            </div>
            <div class="card-body">
                <h6>Gmail</h6>
                <ul>
                    <li>Serveur: smtp.gmail.com</li>
                    <li>Port: 587</li>
                    <li>Cryptage: TLS</li>
                </ul>

                <h6>Outlook/Office365</h6>
                <ul>
                    <li>Serveur: smtp.office365.com</li>
                    <li>Port: 587</li>
                    <li>Cryptage: TLS</li>
                </ul>

                <div class="alert alert-warning mt-3">
                    <strong>Gmail:</strong> Activez l'authentification à deux facteurs et créez un "mot de passe d'application"
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
