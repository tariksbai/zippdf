<?php
/**
 * ZipPDF - Upload PDF et génération automatique
 */

require_once __DIR__ . '/../config/config.php';

$page_title = 'Upload PDF';

$success = '';
$error = '';
$generation_results = [];

// Récupérer tous les projets et utilisateurs
$projects = get_all_projects();
$users = get_all_users();

// Traitement de l'upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['pdf_file'])) {
    $project_id = $_POST['project_id'] ?? 0;
    $selected_users = $_POST['selected_users'] ?? [];

    if (!$project_id) {
        $error = "Veuillez sélectionner un projet";
    } elseif (empty($selected_users)) {
        $error = "Veuillez sélectionner au moins un utilisateur";
    } elseif (!isset($_FILES['pdf_file']) || $_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK) {
        $error = "Erreur lors de l'upload du fichier";
    } else {
        $file = $_FILES['pdf_file'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        // Vérifier l'extension
        if ($file_ext !== 'pdf') {
            $error = "Seuls les fichiers PDF sont autorisés";
        } elseif ($file['size'] > MAX_FILE_SIZE) {
            $error = "Le fichier est trop volumineux (max: " . format_file_size(MAX_FILE_SIZE) . ")";
        } else {
            // Récupérer le projet
            $project = get_project_by_id($project_id);

            if (!$project) {
                $error = "Projet introuvable";
            } else {
                // Créer le nom du fichier
                $original_filename = $file['name'];
                $safe_filename = sanitize_filename(pathinfo($original_filename, PATHINFO_FILENAME));
                $timestamp = time();
                $uploaded_filename = $safe_filename . '_' . $timestamp . '.pdf';

                // Chemin de destination
                $upload_path = $project['folder_path'] . '/' . $uploaded_filename;

                // Déplacer le fichier
                if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                    // Enregistrer dans la base
                    $file_id = save_uploaded_file($project_id, $original_filename, $upload_path, $file['size']);

                    if ($file_id) {
                        $success = "Fichier uploadé avec succès. Génération des PDF en cours...";

                        // Générer les PDF personnalisés pour chaque utilisateur
                        foreach ($selected_users as $user_id) {
                            $user = get_user_by_id($user_id);

                            if ($user) {
                                // Créer le dossier utilisateur/projet
                                $user_project_folder = create_user_project_folder($user_id, $project['name']);

                                // Nom du fichier généré
                                $generated_filename = $safe_filename . '_' . $user['username'] . '.pdf';
                                $output_path = $user_project_folder . '/' . $generated_filename;

                                // Texte du filigrane
                                $watermark_text = $user['username'] . "\n" . $user['firstname'] . " " . $user['lastname'] . "\n" . $user['email'];

                                // Appel au script Python
                                $python_cmd = escapeshellcmd(PYTHON_EXECUTABLE) . ' ' .
                                             escapeshellarg(WATERMARK_SCRIPT) . ' ' .
                                             escapeshellarg($upload_path) . ' ' .
                                             escapeshellarg($output_path) . ' ' .
                                             escapeshellarg($watermark_text);

                                exec($python_cmd . ' 2>&1', $output, $return_code);

                                if ($return_code === 0 && file_exists($output_path)) {
                                    // Enregistrer le PDF généré
                                    $generated_size = filesize($output_path);
                                    $generated_id = save_generated_pdf(
                                        $file_id,
                                        $user_id,
                                        $project_id,
                                        $generated_filename,
                                        $output_path,
                                        $generated_size,
                                        $watermark_text
                                    );

                                    $generation_results[] = [
                                        'user' => $user,
                                        'status' => 'success',
                                        'filename' => $generated_filename
                                    ];

                                    log_activity('generate_pdf', "PDF généré pour {$user['username']} dans projet #{$project_id}");
                                } else {
                                    $generation_results[] = [
                                        'user' => $user,
                                        'status' => 'error',
                                        'message' => 'Erreur lors de la génération: ' . implode("\n", $output)
                                    ];
                                }
                            }
                        }

                        $success .= " " . count($generation_results) . " PDF générés.";
                    } else {
                        $error = "Erreur lors de l'enregistrement du fichier";
                    }
                } else {
                    $error = "Erreur lors du déplacement du fichier";
                }
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h1 class="mb-4">
            <i class="bi bi-cloud-upload-fill me-2"></i>
            Upload et génération de PDF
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

<?php if (!empty($generation_results)): ?>
    <div class="card mb-4">
        <div class="card-header bg-info text-white">
            <i class="bi bi-info-circle me-2"></i>
            Résultats de la génération
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Utilisateur</th>
                            <th>Statut</th>
                            <th>Détails</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($generation_results as $result): ?>
                            <tr>
                                <td>
                                    <?php echo htmlspecialchars($result['user']['firstname'] . ' ' . $result['user']['lastname']); ?>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars($result['user']['username']); ?></small>
                                </td>
                                <td>
                                    <?php if ($result['status'] === 'success'): ?>
                                        <span class="badge bg-success">
                                            <i class="bi bi-check-circle me-1"></i> Réussi
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">
                                            <i class="bi bi-x-circle me-1"></i> Échec
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($result['status'] === 'success'): ?>
                                        <code><?php echo htmlspecialchars($result['filename']); ?></code>
                                    <?php else: ?>
                                        <small class="text-danger"><?php echo htmlspecialchars($result['message']); ?></small>
                                    <?php endif; ?>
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
                <i class="bi bi-upload me-2"></i>
                Étape 1 : Upload du fichier PDF
            </div>
            <div class="card-body">
                <form method="POST" action="" enctype="multipart/form-data" id="uploadForm">
                    <!-- Sélection du projet -->
                    <div class="mb-4">
                        <label for="project_id" class="form-label">
                            <i class="bi bi-folder me-1"></i>
                            Sélectionner le projet *
                        </label>
                        <?php if (empty($projects)): ?>
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                Aucun projet disponible.
                                <a href="projects.php" class="alert-link">Créer un projet</a>
                            </div>
                        <?php else: ?>
                            <select class="form-select form-select-lg" id="project_id" name="project_id" required>
                                <option value="">-- Choisir un projet --</option>
                                <?php foreach ($projects as $project): ?>
                                    <option value="<?php echo $project['id']; ?>"
                                            <?php echo (isset($_GET['project_id']) && $_GET['project_id'] == $project['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($project['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>

                    <!-- Sélection des utilisateurs -->
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="bi bi-people me-1"></i>
                            Étape 2 : Sélectionner les utilisateurs *
                        </label>

                        <?php if (empty($users)): ?>
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                Aucun utilisateur disponible.
                                <a href="users.php" class="alert-link">Créer des utilisateurs</a>
                            </div>
                        <?php else: ?>
                            <div class="card">
                                <div class="card-header bg-light">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="selectAll" onclick="toggleAll()">
                                        <label class="form-check-label fw-bold" for="selectAll">
                                            Sélectionner tous les utilisateurs
                                        </label>
                                    </div>
                                </div>
                                <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                                    <?php foreach ($users as $user): ?>
                                        <div class="form-check">
                                            <input class="form-check-input user-checkbox" type="checkbox"
                                                   name="selected_users[]" value="<?php echo $user['id']; ?>"
                                                   id="user_<?php echo $user['id']; ?>">
                                            <label class="form-check-label" for="user_<?php echo $user['id']; ?>">
                                                <strong><?php echo htmlspecialchars($user['firstname'] . ' ' . $user['lastname']); ?></strong>
                                                <br>
                                                <small class="text-muted">
                                                    @<?php echo htmlspecialchars($user['username']); ?> -
                                                    <?php echo htmlspecialchars($user['email']); ?>
                                                </small>
                                            </label>
                                        </div>
                                        <hr>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Upload du fichier -->
                    <div class="mb-4">
                        <label for="pdf_file" class="form-label">
                            <i class="bi bi-file-earmark-pdf me-1"></i>
                            Fichier PDF *
                        </label>
                        <input type="file" class="form-control form-control-lg" id="pdf_file" name="pdf_file"
                               accept=".pdf" required onchange="showFileInfo()">
                        <div class="form-text">
                            Taille maximale: <?php echo format_file_size(MAX_FILE_SIZE); ?>
                        </div>
                        <div id="fileInfo" class="mt-2"></div>
                    </div>

                    <!-- Bouton submit -->
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg"
                                <?php echo (empty($projects) || empty($users)) ? 'disabled' : ''; ?>>
                            <i class="bi bi-cloud-upload-fill me-2"></i>
                            Uploader et générer les PDF personnalisés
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
                Comment ça marche ?
            </div>
            <div class="card-body">
                <ol>
                    <li class="mb-3">
                        <strong>Sélectionnez un projet</strong><br>
                        <small class="text-muted">Le dossier où stocker les fichiers</small>
                    </li>
                    <li class="mb-3">
                        <strong>Sélectionnez les utilisateurs</strong><br>
                        <small class="text-muted">Les destinataires des PDF personnalisés</small>
                    </li>
                    <li class="mb-3">
                        <strong>Uploadez votre PDF</strong><br>
                        <small class="text-muted">Le fichier source à personnaliser</small>
                    </li>
                    <li class="mb-3">
                        <strong>Génération automatique</strong><br>
                        <small class="text-muted">Un PDF avec filigrane sera créé pour chaque utilisateur</small>
                    </li>
                </ol>

                <div class="alert alert-warning">
                    <strong>Note:</strong> Le filigrane contiendra:
                    <ul class="mb-0 mt-2">
                        <li>Nom d'utilisateur</li>
                        <li>Prénom et Nom</li>
                        <li>Email</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="card mt-3 border-success">
            <div class="card-header bg-success text-white">
                <i class="bi bi-diagram-3 me-2"></i>
                Architecture des dossiers
            </div>
            <div class="card-body">
                <pre class="mb-0"><code>/storage/
  /projects/
    /Reunion122/
      fichier_original.pdf
  /users/
    /user1/
      /Reunion122/
        fichier_user1.pdf
    /user2/
      /Reunion122/
        fichier_user2.pdf</code></pre>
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

function showFileInfo() {
    const fileInput = document.getElementById('pdf_file');
    const fileInfo = document.getElementById('fileInfo');

    if (fileInput.files.length > 0) {
        const file = fileInput.files[0];
        const size = file.size;
        const sizeText = formatBytes(size);

        fileInfo.innerHTML = `
            <div class="alert alert-info">
                <strong>Fichier sélectionné:</strong> ${file.name}<br>
                <strong>Taille:</strong> ${sizeText}
            </div>
        `;
    }
}

function formatBytes(bytes) {
    if (bytes >= 1073741824) {
        return (bytes / 1073741824).toFixed(2) + ' GB';
    } else if (bytes >= 1048576) {
        return (bytes / 1048576).toFixed(2) + ' MB';
    } else if (bytes >= 1024) {
        return (bytes / 1024).toFixed(2) + ' KB';
    } else {
        return bytes + ' bytes';
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
