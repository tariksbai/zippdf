<?php
/**
 * ZipPDF - Envoi d'emails avec pièces jointes
 */

require_once __DIR__ . '/../config/config.php';

// Charger PHPMailer (si installé via composer)
$phpmailer_path = ROOT_PATH . '/vendor/autoload.php';
if (file_exists($phpmailer_path)) {
    require_once $phpmailer_path;
    use PHPMailer\PHPMailer\PHPMailer;
    use PHPMailer\PHPMailer\Exception;
}

$page_title = 'Envoi d\'emails';

$success = '';
$error = '';
$warnings = [];
$send_results = [];

// Récupérer les projets, utilisateurs et templates
$projects = get_all_projects();
$users = get_all_users();
$templates = get_all_email_templates();

// Traitement de l'envoi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_emails'])) {
    $project_id = $_POST['project_id'] ?? 0;
    $selected_users = $_POST['selected_users'] ?? [];
    $template_id = $_POST['template_id'] ?? 0;
    $custom_subject = $_POST['custom_subject'] ?? '';
    $custom_body = $_POST['custom_body'] ?? '';

    if (!$project_id) {
        $error = "Veuillez sélectionner un projet";
    } elseif (empty($selected_users)) {
        $error = "Veuillez sélectionner au moins un utilisateur";
    } else {
        $project = get_project_by_id($project_id);

        if (!$project) {
            $error = "Projet introuvable";
        } else {
            // Récupérer la configuration SMTP
            $smtp_config = get_smtp_config();

            if (!$smtp_config) {
                $error = "Configuration SMTP non trouvée. Veuillez configurer SMTP d'abord.";
            } else {
                // Template email
                $template = null;
                if ($template_id) {
                    $template = get_email_template_by_id($template_id);
                }

                // Utiliser le template ou les champs personnalisés
                $email_subject = $custom_subject ?: ($template['subject'] ?? 'Documents personnalisés');
                $email_body = $custom_body ?: ($template['body'] ?? '');

                // Envoyer pour chaque utilisateur
                foreach ($selected_users as $user_id) {
                    $user = get_user_by_id($user_id);

                    if (!$user) {
                        continue;
                    }

                    // Vérifier si l'utilisateur a des PDF générés
                    $user_pdfs = get_user_project_pdfs($user_id, $project_id);

                    if (empty($user_pdfs)) {
                        $warnings[] = "Aucun PDF généré pour {$user['firstname']} {$user['lastname']}";
                        continue;
                    }

                    // Variables pour le template
                    $variables = [
                        'username' => $user['username'],
                        'firstname' => $user['firstname'],
                        'lastname' => $user['lastname'],
                        'email' => $user['email'],
                        'foldername' => $project['name']
                    ];

                    // Remplacer les variables
                    $final_subject = replace_template_variables($email_subject, $variables);
                    $final_body = replace_template_variables($email_body, $variables);

                    // Envoyer l'email
                    $result = send_email_with_attachments(
                        $smtp_config,
                        $user['email'],
                        $final_subject,
                        $final_body,
                        $user_pdfs
                    );

                    // Enregistrer dans l'historique
                    $attachments_list = array_map(function($pdf) {
                        return $pdf['generated_filename'];
                    }, $user_pdfs);

                    if ($result['success']) {
                        log_sent_email(
                            $user_id,
                            $project_id,
                            $user['email'],
                            $final_subject,
                            $final_body,
                            $attachments_list,
                            'sent'
                        );

                        $send_results[] = [
                            'user' => $user,
                            'status' => 'success',
                            'message' => 'Email envoyé avec succès'
                        ];
                    } else {
                        log_sent_email(
                            $user_id,
                            $project_id,
                            $user['email'],
                            $final_subject,
                            $final_body,
                            $attachments_list,
                            'failed',
                            $result['error']
                        );

                        $send_results[] = [
                            'user' => $user,
                            'status' => 'error',
                            'message' => $result['error']
                        ];
                    }
                }

                $success = "Envoi terminé pour " . count($send_results) . " utilisateur(s)";
            }
        }
    }
}

/**
 * Envoyer un email avec pièces jointes
 */
function send_email_with_attachments($smtp_config, $to_email, $subject, $body, $pdf_files) {
    try {
        // Vérifier si PHPMailer est disponible
        if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            return [
                'success' => false,
                'error' => 'PHPMailer non installé. Exécutez: composer install'
            ];
        }

        $mail = new PHPMailer(true);

        // Configuration SMTP
        $mail->isSMTP();
        $mail->Host = $smtp_config['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $smtp_config['username'];
        $mail->Password = $smtp_config['password'];
        $mail->SMTPSecure = $smtp_config['encryption'] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $smtp_config['port'];
        $mail->CharSet = 'UTF-8';

        // Expéditeur
        $mail->setFrom($smtp_config['from_email'], $smtp_config['from_name']);

        // Destinataire
        $mail->addAddress($to_email);

        // Contenu
        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body = $body;

        // Pièces jointes
        foreach ($pdf_files as $pdf) {
            if (file_exists($pdf['file_path'])) {
                $mail->addAttachment($pdf['file_path'], $pdf['generated_filename']);
            }
        }

        // Envoyer
        $mail->send();

        return ['success' => true];

    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h1 class="mb-4">
            <i class="bi bi-envelope-fill me-2"></i>
            Envoi d'emails
        </h1>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>
        <?php echo htmlspecialchars($success); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($warnings)): ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <strong>Avertissements:</strong>
        <ul class="mb-0 mt-2">
            <?php foreach ($warnings as $warning): ?>
                <li><?php echo htmlspecialchars($warning); ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($send_results)): ?>
    <div class="card mb-4">
        <div class="card-header bg-info text-white">
            <i class="bi bi-list-check me-2"></i>
            Résultats de l'envoi
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Utilisateur</th>
                            <th>Email</th>
                            <th>Statut</th>
                            <th>Message</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($send_results as $result): ?>
                            <tr>
                                <td>
                                    <?php echo htmlspecialchars($result['user']['firstname'] . ' ' . $result['user']['lastname']); ?>
                                </td>
                                <td>
                                    <i class="bi bi-envelope me-1"></i>
                                    <?php echo htmlspecialchars($result['user']['email']); ?>
                                </td>
                                <td>
                                    <?php if ($result['status'] === 'success'): ?>
                                        <span class="badge bg-success">
                                            <i class="bi bi-check-circle me-1"></i> Envoyé
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">
                                            <i class="bi bi-x-circle me-1"></i> Échec
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="<?php echo $result['status'] === 'success' ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo htmlspecialchars($result['message']); ?>
                                    </small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-send me-2"></i>
                Préparer l'envoi
            </div>
            <div class="card-body">
                <form method="POST" action="" id="emailForm">
                    <input type="hidden" name="send_emails" value="1">

                    <!-- Sélection du projet -->
                    <div class="mb-4">
                        <label for="project_id" class="form-label">
                            <i class="bi bi-folder me-1"></i>
                            Sélectionner le projet *
                        </label>
                        <select class="form-select form-select-lg" id="project_id" name="project_id" required onchange="checkUserPDFs()">
                            <option value="">-- Choisir un projet --</option>
                            <?php foreach ($projects as $project): ?>
                                <option value="<?php echo $project['id']; ?>">
                                    <?php echo htmlspecialchars($project['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Sélection des utilisateurs -->
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="bi bi-people me-1"></i>
                            Sélectionner les destinataires *
                        </label>

                        <div class="card">
                            <div class="card-header bg-light">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="selectAll" onclick="toggleAll()">
                                    <label class="form-check-label fw-bold" for="selectAll">
                                        Sélectionner tous les utilisateurs
                                    </label>
                                </div>
                            </div>
                            <div class="card-body" style="max-height: 250px; overflow-y: auto;">
                                <?php foreach ($users as $user): ?>
                                    <div class="form-check">
                                        <input class="form-check-input user-checkbox" type="checkbox"
                                               name="selected_users[]" value="<?php echo $user['id']; ?>"
                                               id="user_<?php echo $user['id']; ?>"
                                               data-user-id="<?php echo $user['id']; ?>">
                                        <label class="form-check-label" for="user_<?php echo $user['id']; ?>">
                                            <strong><?php echo htmlspecialchars($user['firstname'] . ' ' . $user['lastname']); ?></strong>
                                            <br>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($user['email']); ?>
                                            </small>
                                            <span class="pdf-status badge bg-secondary ms-2" id="status_<?php echo $user['id']; ?>">
                                                -
                                            </span>
                                        </label>
                                    </div>
                                    <hr>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div id="missingPDFsWarning" class="alert alert-warning mt-3" style="display: none;">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <strong>Attention:</strong> Certains utilisateurs sélectionnés n'ont pas de PDF généré pour ce projet.
                        </div>
                    </div>

                    <!-- Template email -->
                    <div class="mb-4">
                        <label for="template_id" class="form-label">
                            <i class="bi bi-file-text me-1"></i>
                            Template email (optionnel)
                        </label>
                        <select class="form-select" id="template_id" name="template_id" onchange="loadTemplate()">
                            <option value="">-- Utiliser les champs personnalisés --</option>
                            <?php foreach ($templates as $template): ?>
                                <option value="<?php echo $template['id']; ?>"
                                        data-subject="<?php echo htmlspecialchars($template['subject']); ?>"
                                        data-body="<?php echo htmlspecialchars($template['body']); ?>">
                                    <?php echo htmlspecialchars($template['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">
                            Variables disponibles: {{username}}, {{firstname}}, {{lastname}}, {{email}}, {{foldername}}
                        </div>
                    </div>

                    <!-- Sujet personnalisé -->
                    <div class="mb-4">
                        <label for="custom_subject" class="form-label">
                            Sujet de l'email
                        </label>
                        <input type="text" class="form-control" id="custom_subject" name="custom_subject"
                               placeholder="Documents personnalisés - {{foldername}}">
                    </div>

                    <!-- Corps personnalisé -->
                    <div class="mb-4">
                        <label for="custom_body" class="form-label">
                            Corps de l'email
                        </label>
                        <textarea class="form-control" id="custom_body" name="custom_body" rows="6"
                                  placeholder="Bonjour {{firstname}},&#10;&#10;Veuillez trouver ci-joint..."></textarea>
                    </div>

                    <!-- Bouton submit -->
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-send-fill me-2"></i>
                            Envoyer les emails
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Aide -->
    <div class="col-md-4">
        <div class="card border-info">
            <div class="card-header bg-info text-white">
                <i class="bi bi-info-circle me-2"></i>
                Instructions
            </div>
            <div class="card-body">
                <ol>
                    <li class="mb-2">Sélectionnez un projet</li>
                    <li class="mb-2">Sélectionnez les destinataires</li>
                    <li class="mb-2">Choisissez un template ou utilisez les champs personnalisés</li>
                    <li class="mb-2">Cliquez sur "Envoyer"</li>
                </ol>

                <div class="alert alert-warning mt-3">
                    <strong>Important:</strong> Seuls les utilisateurs ayant des PDF générés recevront l'email.
                </div>
            </div>
        </div>

        <div class="card mt-3 border-warning">
            <div class="card-header bg-warning text-white">
                <i class="bi bi-gear me-2"></i>
                Configuration SMTP
            </div>
            <div class="card-body">
                <p>Avant d'envoyer des emails, assurez-vous d'avoir configuré SMTP.</p>
                <a href="smtp_config.php" class="btn btn-warning w-100">
                    <i class="bi bi-gear-fill me-2"></i>
                    Configurer SMTP
                </a>
            </div>
        </div>
    </div>
</div>

<script>
function toggleAll() {
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.user-checkbox');
    checkboxes.forEach(cb => cb.checked = selectAll.checked);
}

function loadTemplate() {
    const select = document.getElementById('template_id');
    const option = select.options[select.selectedIndex];

    if (option.value) {
        document.getElementById('custom_subject').value = option.dataset.subject || '';
        document.getElementById('custom_body').value = option.dataset.body || '';
    }
}

// Vérifier les PDF générés pour le projet sélectionné (nécessite AJAX - simplifié ici)
function checkUserPDFs() {
    // Cette fonction pourrait faire un appel AJAX pour vérifier les PDF
    // Pour simplifier, nous affichons juste un message
    const projectId = document.getElementById('project_id').value;
    if (projectId) {
        // TODO: Implémenter la vérification AJAX
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
