<?php
/**
 * ZipPDF - Tableau de bord administrateur
 */

require_once __DIR__ . '/../config/config.php';

$page_title = 'Tableau de bord';

// Obtenir les statistiques
$stats = get_dashboard_stats();

// Activités récentes
$recent_activities = get_activity_log(10);

// Derniers emails envoyés
$recent_emails = get_email_history(5);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h1 class="mb-4">
            <i class="bi bi-speedometer2 me-2"></i>
            Tableau de bord
        </h1>
    </div>
</div>

<!-- Statistiques -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-white bg-primary mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-0">Utilisateurs</h5>
                        <h2 class="mt-2 mb-0"><?php echo $stats['total_users']; ?></h2>
                    </div>
                    <div>
                        <i class="bi bi-people-fill" style="font-size: 3rem; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-primary bg-opacity-75">
                <a href="users.php" class="text-white text-decoration-none">
                    Gérer les utilisateurs <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card text-white bg-success mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-0">Projets</h5>
                        <h2 class="mt-2 mb-0"><?php echo $stats['total_projects']; ?></h2>
                    </div>
                    <div>
                        <i class="bi bi-folder-fill" style="font-size: 3rem; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-success bg-opacity-75">
                <a href="projects.php" class="text-white text-decoration-none">
                    Gérer les projets <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card text-white bg-info mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-0">PDF générés</h5>
                        <h2 class="mt-2 mb-0"><?php echo $stats['total_generated_pdfs']; ?></h2>
                    </div>
                    <div>
                        <i class="bi bi-file-earmark-pdf-fill" style="font-size: 3rem; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-info bg-opacity-75">
                <small class="text-white">
                    <?php echo $stats['total_uploaded_files']; ?> fichiers uploadés
                </small>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card text-white bg-warning mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-0">Emails envoyés</h5>
                        <h2 class="mt-2 mb-0"><?php echo $stats['total_emails_sent']; ?></h2>
                    </div>
                    <div>
                        <i class="bi bi-envelope-fill" style="font-size: 3rem; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-warning bg-opacity-75">
                <small class="text-white">
                    <?php echo $stats['total_emails_failed']; ?> échecs
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Actions rapides -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-lightning-fill me-2"></i>
                Actions rapides
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <a href="upload.php" class="btn btn-primary w-100 p-3">
                            <i class="bi bi-cloud-upload-fill d-block mb-2" style="font-size: 2rem;"></i>
                            Uploader un PDF
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="users.php" class="btn btn-success w-100 p-3">
                            <i class="bi bi-person-plus-fill d-block mb-2" style="font-size: 2rem;"></i>
                            Ajouter un utilisateur
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="projects.php" class="btn btn-info w-100 p-3">
                            <i class="bi bi-folder-plus d-block mb-2" style="font-size: 2rem;"></i>
                            Créer un projet
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="send_emails.php" class="btn btn-warning w-100 p-3">
                            <i class="bi bi-send-fill d-block mb-2" style="font-size: 2rem;"></i>
                            Envoyer des emails
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Activités récentes -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                <span>
                    <i class="bi bi-clock-history me-2"></i>
                    Activités récentes
                </span>
                <a href="history.php" class="btn btn-sm btn-light">Voir tout</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recent_activities)): ?>
                    <div class="p-3 text-center text-muted">
                        Aucune activité récente
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_activities as $activity): ?>
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1">
                                        <?php
                                        $icon = match($activity['action_type']) {
                                            'login' => 'box-arrow-in-right',
                                            'upload_file' => 'cloud-upload',
                                            'create_project' => 'folder-plus',
                                            'create_user' => 'person-plus',
                                            'send_email' => 'envelope',
                                            default => 'info-circle'
                                        };
                                        ?>
                                        <i class="bi bi-<?php echo $icon; ?> me-1"></i>
                                        <?php echo htmlspecialchars($activity['description']); ?>
                                    </h6>
                                    <small><?php echo date('d/m/Y H:i', strtotime($activity['created_at'])); ?></small>
                                </div>
                                <small class="text-muted">
                                    Par: <?php echo htmlspecialchars($activity['admin_username'] ?? 'Système'); ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Derniers emails -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                <span>
                    <i class="bi bi-envelope-fill me-2"></i>
                    Derniers emails envoyés
                </span>
                <a href="history.php" class="btn btn-sm btn-light">Voir tout</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recent_emails)): ?>
                    <div class="p-3 text-center text-muted">
                        Aucun email envoyé
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_emails as $email): ?>
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1">
                                        <?php if ($email['status'] === 'sent'): ?>
                                            <i class="bi bi-check-circle-fill text-success me-1"></i>
                                        <?php else: ?>
                                            <i class="bi bi-x-circle-fill text-danger me-1"></i>
                                        <?php endif; ?>
                                        <?php echo htmlspecialchars($email['recipient_email']); ?>
                                    </h6>
                                    <small><?php echo date('d/m/Y H:i', strtotime($email['sent_at'])); ?></small>
                                </div>
                                <small class="text-muted">
                                    Projet: <?php echo htmlspecialchars($email['project_name']); ?> |
                                    Utilisateur: <?php echo htmlspecialchars($email['firstname'] . ' ' . $email['lastname']); ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
