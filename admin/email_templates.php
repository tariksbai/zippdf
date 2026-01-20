<?php
/**
 * ZipPDF - Gestion des templates email
 */

require_once __DIR__ . '/../config/config.php';

$page_title = 'Templates Email';

$success = '';
$error = '';

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $body = trim($_POST['body'] ?? '');

        if ($name && $subject && $body) {
            $variables = ['username', 'firstname', 'lastname', 'email', 'foldername'];
            if (create_email_template($name, $subject, $body, $variables)) {
                $success = "Template créé avec succès";
            } else {
                $error = "Erreur lors de la création";
            }
        } else {
            $error = "Tous les champs sont obligatoires";
        }
    }
    elseif ($action === 'update') {
        $template_id = $_POST['template_id'] ?? 0;
        $name = trim($_POST['name'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $body = trim($_POST['body'] ?? '');

        if ($template_id && $name && $subject && $body) {
            $variables = ['username', 'firstname', 'lastname', 'email', 'foldername'];
            if (update_email_template($template_id, $name, $subject, $body, $variables)) {
                $success = "Template mis à jour";
            } else {
                $error = "Erreur lors de la mise à jour";
            }
        }
    }
}

$templates = get_all_email_templates();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h1 class="mb-4">
            <i class="bi bi-file-text-fill me-2"></i>
            Templates Email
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

<div class="row mb-4">
    <div class="col-12">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTemplateModal">
            <i class="bi bi-plus-circle me-2"></i>
            Nouveau template
        </button>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                Templates disponibles
            </div>
            <div class="card-body">
                <?php foreach ($templates as $template): ?>
                    <div class="card mb-3">
                        <div class="card-header">
                            <strong><?php echo htmlspecialchars($template['name']); ?></strong>
                        </div>
                        <div class="card-body">
                            <p><strong>Sujet:</strong> <?php echo htmlspecialchars($template['subject']); ?></p>
                            <p><strong>Corps:</strong></p>
                            <pre class="bg-light p-3 rounded"><?php echo htmlspecialchars($template['body']); ?></pre>
                            <button class="btn btn-sm btn-warning" onclick="editTemplate(<?php echo htmlspecialchars(json_encode($template)); ?>)">
                                <i class="bi bi-pencil"></i> Modifier
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Ajouter template -->
<div class="modal fade" id="addTemplateModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Nouveau template</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nom du template *</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sujet *</label>
                        <input type="text" class="form-control" name="subject" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Corps du message *</label>
                        <textarea class="form-control" name="body" rows="10" required></textarea>
                        <div class="form-text">
                            Variables: {{username}}, {{firstname}}, {{lastname}}, {{email}}, {{foldername}}
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Créer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Modifier template -->
<div class="modal fade" id="editTemplateModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white">
                <h5 class="modal-title">Modifier le template</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="template_id" id="edit_template_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nom *</label>
                        <input type="text" class="form-control" name="name" id="edit_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sujet *</label>
                        <input type="text" class="form-control" name="subject" id="edit_subject" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Corps *</label>
                        <textarea class="form-control" name="body" id="edit_body" rows="10" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-warning">Mettre à jour</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editTemplate(template) {
    document.getElementById('edit_template_id').value = template.id;
    document.getElementById('edit_name').value = template.name;
    document.getElementById('edit_subject').value = template.subject;
    document.getElementById('edit_body').value = template.body;

    const modal = new bootstrap.Modal(document.getElementById('editTemplateModal'));
    modal.show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
