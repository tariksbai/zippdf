<?php
/**
 * ZipPDF - Historique des activités et emails
 */

require_once __DIR__ . '/../config/config.php';

$page_title = 'Historique';

// Récupérer l'historique
$activities = get_activity_log(50);
$emails = get_email_history(50);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h1 class="mb-4">
            <i class="bi bi-clock-history me-2"></i>
            Historique
        </h1>
    </div>
</div>

<!-- Onglets -->
<ul class="nav nav-tabs mb-4" id="historyTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="activities-tab" data-bs-toggle="tab" data-bs-target="#activities" type="button">
            <i class="bi bi-activity me-1"></i> Activités
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="emails-tab" data-bs-toggle="tab" data-bs-target="#emails" type="button">
            <i class="bi bi-envelope me-1"></i> Emails envoyés
        </button>
    </li>
</ul>

<div class="tab-content" id="historyTabsContent">
    <!-- Onglet Activités -->
    <div class="tab-pane fade show active" id="activities" role="tabpanel">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-list-ul me-2"></i>
                Journal des activités
            </div>
            <div class="card-body">
                <?php if (empty($activities)): ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        Aucune activité enregistrée
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Date/Heure</th>
                                    <th>Type</th>
                                    <th>Description</th>
                                    <th>Administrateur</th>
                                    <th>IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($activities as $activity): ?>
                                    <tr>
                                        <td>
                                            <i class="bi bi-calendar me-1"></i>
                                            <?php echo date('d/m/Y H:i:s', strtotime($activity['created_at'])); ?>
                                        </td>
                                        <td>
                                            <?php
                                            $badge_class = match($activity['action_type']) {
                                                'login' => 'bg-success',
                                                'logout' => 'bg-secondary',
                                                'upload_file' => 'bg-info',
                                                'create_project' => 'bg-primary',
                                                'create_user' => 'bg-primary',
                                                'generate_pdf' => 'bg-warning',
                                                'send_email' => 'bg-danger',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $badge_class; ?>">
                                                <?php echo htmlspecialchars($activity['action_type']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($activity['description']); ?></td>
                                        <td><?php echo htmlspecialchars($activity['admin_username'] ?? 'Système'); ?></td>
                                        <td><code><?php echo htmlspecialchars($activity['ip_address']); ?></code></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Onglet Emails -->
    <div class="tab-pane fade" id="emails" role="tabpanel">
        <div class="card">
            <div class="card-header bg-success text-white">
                <i class="bi bi-envelope-fill me-2"></i>
                Historique des emails
            </div>
            <div class="card-body">
                <?php if (empty($emails)): ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        Aucun email envoyé
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Destinataire</th>
                                    <th>Utilisateur</th>
                                    <th>Projet</th>
                                    <th>Sujet</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($emails as $email): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y H:i', strtotime($email['sent_at'])); ?></td>
                                        <td>
                                            <i class="bi bi-envelope me-1"></i>
                                            <?php echo htmlspecialchars($email['recipient_email']); ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($email['firstname'] . ' ' . $email['lastname']); ?>
                                        </td>
                                        <td>
                                            <i class="bi bi-folder me-1"></i>
                                            <?php echo htmlspecialchars($email['project_name']); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($email['subject']); ?></td>
                                        <td>
                                            <?php if ($email['status'] === 'sent'): ?>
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
                                            <button class="btn btn-sm btn-info" onclick="viewEmail(<?php echo htmlspecialchars(json_encode($email)); ?>)">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Voir email -->
<div class="modal fade" id="viewEmailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">Détails de l'email</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <strong>Destinataire:</strong>
                    <p id="view_recipient"></p>
                </div>
                <div class="mb-3">
                    <strong>Sujet:</strong>
                    <p id="view_subject"></p>
                </div>
                <div class="mb-3">
                    <strong>Corps du message:</strong>
                    <pre class="bg-light p-3 rounded" id="view_body"></pre>
                </div>
                <div class="mb-3">
                    <strong>Pièces jointes:</strong>
                    <p id="view_attachments"></p>
                </div>
                <div class="mb-3">
                    <strong>Date d'envoi:</strong>
                    <p id="view_sent_at"></p>
                </div>
                <div id="view_error" class="mb-3" style="display: none;">
                    <strong>Erreur:</strong>
                    <p class="text-danger" id="view_error_msg"></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function viewEmail(email) {
    document.getElementById('view_recipient').textContent = email.recipient_email;
    document.getElementById('view_subject').textContent = email.subject;
    document.getElementById('view_body').textContent = email.body;

    // Pièces jointes
    let attachments = '';
    try {
        const attachList = JSON.parse(email.attachments);
        attachments = attachList.join(', ');
    } catch (e) {
        attachments = 'N/A';
    }
    document.getElementById('view_attachments').textContent = attachments;

    document.getElementById('view_sent_at').textContent = email.sent_at;

    // Erreur si présente
    if (email.error_message) {
        document.getElementById('view_error').style.display = 'block';
        document.getElementById('view_error_msg').textContent = email.error_message;
    } else {
        document.getElementById('view_error').style.display = 'none';
    }

    const modal = new bootstrap.Modal(document.getElementById('viewEmailModal'));
    modal.show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
