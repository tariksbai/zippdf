<?php
/**
 * ZipPDF - Gestion des projets/dossiers
 */

require_once __DIR__ . '/../config/config.php';

$page_title = 'Gestion des projets';

$success = '';
$error = '';

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($name) {
            $project_id = create_project($name, $description);
            if ($project_id) {
                $success = "Projet créé avec succès (ID: $project_id)";
            } else {
                $error = "Erreur lors de la création du projet (peut-être existe-t-il déjà)";
            }
        } else {
            $error = "Le nom du projet est obligatoire";
        }
    }
    elseif ($action === 'update') {
        $project_id = $_POST['project_id'] ?? 0;
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($project_id && $name) {
            if (update_project($project_id, $name, $description)) {
                $success = "Projet mis à jour avec succès";
            } else {
                $error = "Erreur lors de la mise à jour";
            }
        } else {
            $error = "Le nom du projet est obligatoire";
        }
    }
    elseif ($action === 'delete') {
        $project_id = $_POST['project_id'] ?? 0;
        if ($project_id) {
            if (delete_project($project_id)) {
                $success = "Projet supprimé avec succès";
            } else {
                $error = "Erreur lors de la suppression";
            }
        }
    }
}

// Récupérer tous les projets
$projects = get_all_projects();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h1 class="mb-4">
            <i class="bi bi-folder-fill me-2"></i>
            Gestion des projets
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

<div class="row mb-4">
    <div class="col-12">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProjectModal">
            <i class="bi bi-folder-plus me-2"></i>
            Créer un projet
        </button>
    </div>
</div>

<!-- Tableau des projets -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-success text-white">
                <i class="bi bi-list-ul me-2"></i>
                Liste des projets (<?php echo count($projects); ?>)
            </div>
            <div class="card-body">
                <?php if (empty($projects)): ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        Aucun projet créé
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($projects as $project): ?>
                            <?php
                            // Compter les fichiers du projet
                            $files = get_project_files($project['id']);
                            $file_count = count($files);
                            ?>
                            <div class="col-md-4 mb-4">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <h5 class="card-title">
                                            <i class="bi bi-folder-fill text-warning me-2"></i>
                                            <?php echo htmlspecialchars($project['name']); ?>
                                        </h5>
                                        <p class="card-text text-muted">
                                            <?php echo htmlspecialchars($project['description']) ?: 'Aucune description'; ?>
                                        </p>
                                        <ul class="list-unstyled">
                                            <li>
                                                <i class="bi bi-file-earmark-pdf me-1"></i>
                                                <strong><?php echo $file_count; ?></strong> fichier(s)
                                            </li>
                                            <li>
                                                <i class="bi bi-person me-1"></i>
                                                Créé par: <?php echo htmlspecialchars($project['created_by_username']); ?>
                                            </li>
                                            <li>
                                                <i class="bi bi-calendar me-1"></i>
                                                <?php echo date('d/m/Y H:i', strtotime($project['created_at'])); ?>
                                            </li>
                                        </ul>
                                    </div>
                                    <div class="card-footer">
                                        <div class="btn-group w-100" role="group">
                                            <a href="upload.php?project_id=<?php echo $project['id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="bi bi-cloud-upload"></i> Upload
                                            </a>
                                            <button class="btn btn-sm btn-warning" onclick="editProject(<?php echo htmlspecialchars(json_encode($project)); ?>)">
                                                <i class="bi bi-pencil"></i> Modifier
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="confirmDelete(<?php echo $project['id']; ?>, '<?php echo htmlspecialchars($project['name']); ?>')">
                                                <i class="bi bi-trash"></i> Supprimer
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Ajouter projet -->
<div class="modal fade" id="addProjectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="bi bi-folder-plus me-2"></i>
                    Créer un nouveau projet
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">Nom du projet *</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                        <div class="form-text">Ex: Reunion122, ProjetAlpha, etc.</div>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-2"></i>
                        Créer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Modifier projet -->
<div class="modal fade" id="editProjectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white">
                <h5 class="modal-title">
                    <i class="bi bi-pencil-fill me-2"></i>
                    Modifier le projet
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="project_id" id="edit_project_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Nom du projet *</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_description" class="form-label">Description</label>
                        <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-save me-2"></i>
                        Mettre à jour
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Supprimer projet -->
<div class="modal fade" id="deleteProjectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="bi bi-trash-fill me-2"></i>
                    Confirmer la suppression
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="project_id" id="delete_project_id">
                <div class="modal-body">
                    <p>Êtes-vous sûr de vouloir supprimer le projet <strong id="delete_project_name"></strong> ?</p>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        Attention: Les fichiers associés seront également supprimés de la base de données.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash-fill me-2"></i>
                        Supprimer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editProject(project) {
    document.getElementById('edit_project_id').value = project.id;
    document.getElementById('edit_name').value = project.name;
    document.getElementById('edit_description').value = project.description || '';

    const modal = new bootstrap.Modal(document.getElementById('editProjectModal'));
    modal.show();
}

function confirmDelete(projectId, projectName) {
    document.getElementById('delete_project_id').value = projectId;
    document.getElementById('delete_project_name').textContent = projectName;

    const modal = new bootstrap.Modal(document.getElementById('deleteProjectModal'));
    modal.show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
