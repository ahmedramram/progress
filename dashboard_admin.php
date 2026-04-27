<?php
session_start();
require_once('db_config.php');

$page = isset($_GET['page']) ? $_GET['page'] : 'stats';
$msg = isset($_GET['msg']) ? $_GET['msg'] : null;

$countStudents = $conn->query("SELECT COUNT(*) FROM etudiants")->fetch_row()[0];
$countTeachers = $conn->query("SELECT COUNT(*) FROM enseignants")->fetch_row()[0];
$countModules  = $conn->query("SELECT COUNT(*) FROM modules")->fetch_row()[0];
$countSections = $conn->query("SELECT COUNT(*) FROM sections")->fetch_row()[0];
$recentStudents = $conn->query("SELECT nom, prenom, created_at FROM etudiants ORDER BY created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PROGRESS | Admin Panel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style/dashboard_admin.css">

</head>
<body>

<!-- Mobile Topbar -->
<header class="topbar">
    <span class="topbar-logo">PROGRESS.</span>
    <button class="menu-btn" onclick="toggleSidebar()" aria-label="Menu">
        <i class="fa-solid fa-bars"></i>
    </button>
</header>

<!-- Sidebar Overlay -->
<div class="sidebar-overlay" id="overlay" onclick="toggleSidebar()"></div>

<div class="layout">
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-logo">PROGRESS.</div>
        <nav class="sidebar-nav">
            <a href="?page=stats"       class="nav-link <?= $page=='stats'       ? 'active' : '' ?>">
                <i class="fa-solid fa-chart-pie"></i> Dashboard
            </a>
            <a href="?page=etudiants"   class="nav-link <?= $page=='etudiants'   ? 'active' : '' ?>">
                <i class="fa-solid fa-user-graduate"></i> Étudiants
            </a>
            <a href="?page=enseignants" class="nav-link <?= $page=='enseignants' ? 'active' : '' ?>">
                <i class="fa-solid fa-chalkboard-user"></i> Enseignants
            </a>
            <a href="?page=modules"     class="nav-link <?= $page=='modules'     ? 'active' : '' ?>">
                <i class="fa-solid fa-book"></i> Modules
            </a>
            <a href="?page=affectations" class="nav-link <?= $page=='affectations' ? 'active' : '' ?>">
                <i class="fa-solid fa-link"></i> Affectations
            </a>
            <hr class="nav-divider">
            <a href="login/logout.php" class="nav-logout">
                <i class="fa-solid fa-power-off"></i> Déconnexion
            </a>
        </nav>
    </aside>

    <!-- Main -->
    <main class="main">
        <div class="page-header">
            <h2 class="page-title"><?= $page ?></h2>
            <?php if($page != 'stats'): ?>
                <button class="btn-add" onclick="openModal('modal<?= ucfirst(substr($page,0,-1)) ?>')">+ Ajouter</button>
            <?php endif; ?>
        </div>

        <!-- ====== STATS PAGE ====== -->
        <?php if($page == 'stats'): ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div>
                    <p class="stat-label">Étudiants</p>
                    <h3 class="stat-value"><?= $countStudents ?></h3>
                </div>
                <div class="stat-icon icon-blue"><i class="fa-solid fa-user-graduate"></i></div>
            </div>
            <div class="stat-card">
                <div>
                    <p class="stat-label">Enseignants</p>
                    <h3 class="stat-value"><?= $countTeachers ?></h3>
                </div>
                <div class="stat-icon icon-purple"><i class="fa-solid fa-chalkboard-user"></i></div>
            </div>
            <div class="stat-card">
                <div>
                    <p class="stat-label">Modules</p>
                    <h3 class="stat-value"><?= $countModules ?></h3>
                </div>
                <div class="stat-icon icon-orange"><i class="fa-solid fa-book"></i></div>
            </div>
            <div class="stat-card">
                <div>
                    <p class="stat-label">Sections</p>
                    <h3 class="stat-value"><?= $countSections ?></h3>
                </div>
                <div class="stat-icon icon-green"><i class="fa-solid fa-layer-group"></i></div>
            </div>
        </div>

        <div class="bottom-grid">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Inscriptions Récentes</h4>
                    <a href="?page=etudiants" class="card-link">Voir tout →</a>
                </div>
                <?php while($s = $recentStudents->fetch_assoc()): ?>
                <div class="student-row">
                    <div class="student-info">
                        <div class="student-avatar"><?= strtoupper($s['nom'][0]) ?></div>
                        <div>
                            <p class="student-name"><?= $s['nom'].' '.$s['prenom'] ?></p>
                            <p class="student-date"><?= date('d M Y, H:i', strtotime($s['created_at'])) ?></p>
                        </div>
                    </div>
                    <span class="badge-new">Nouveau</span>
                </div>
                <?php endwhile; ?>
            </div>


        </div>

        <!-- ====== ETUDIANTS PAGE ====== -->
        <?php elseif($page == 'etudiants'): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nom</th><th>Matricule</th><th>Section</th><th>Niveau</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $res = $conn->query("SELECT e.*, s.nom as section_nom, s.niveau FROM etudiants e JOIN sections s ON e.section = s.id");
                    while($row = $res->fetch_assoc()): ?>
                    <tr>
                        <td class="td-name"><?= $row['nom'].' '.$row['prenom'] ?></td>
                        <td class="td-mono"><?= $row['matricule'] ?></td>
                        <td>Section <?= $row['section_nom'] ?></td>
                        <td><span class="badge badge-blue"><?= $row['niveau'] ?></span></td>
                        <td class="td-actions">
                            <button onclick="editItem('etudiant', <?= htmlspecialchars(json_encode($row)) ?>)" class="btn-icon edit"><i class="fa-solid fa-pen-to-square"></i></button>
                            <a href="actions/process_delete.php?target=etudiant&id=<?= $row['id'] ?>" onclick="return //confirm('Supprimer cet étudiant ?')" class="btn-icon del"><i class="fa-solid fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- ====== ENSEIGNANTS PAGE ====== -->
        <?php elseif($page == 'enseignants'): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Nom & Prénom</th><th>Email</th><th></th></tr>
                </thead>
                <tbody>
                    <?php 
                    $res = $conn->query("SELECT * FROM enseignants");
                    while($row = $res->fetch_assoc()): ?>
                    <tr>
                        <td class="td-name"><?= $row['nom'].' '.$row['prenom'] ?></td>
                        <td class="td-email"><?= $row['email'] ?></td>
                        <td class="td-actions">
                            <button onclick="editItem('enseignant', <?= htmlspecialchars(json_encode($row)) ?>)" class="btn-icon edit"><i class="fa-solid fa-pen-to-square"></i></button>
                            <a href="actions/process_delete.php?target=enseignant&id=<?= $row['id'] ?>" onclick="return //confirm('Supprimer cet enseignant ?')" class="btn-icon del"><i class="fa-solid fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- ====== MODULES PAGE ====== -->
        <?php elseif($page == 'modules'): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Module</th><th>Coef</th><th>Spécialité</th><th>Niveau</th><th></th></tr>
                </thead>
                <tbody>
                    <?php 
                    $res = $conn->query("SELECT m.*, s.specialite as spec_nom FROM modules m JOIN specialites s ON m.specialite = s.id");
                    while($row = $res->fetch_assoc()): ?>
                    <tr>
                        <td class="td-name"><?= $row['module'] ?></td>
                        <td><?= $row['coef'] ?></td>
                        <td><?= $row['spec_nom'] ?></td>
                        <td><span class="badge badge-green"><?= $row['niveau'] ?></span></td>
                        <td class="td-actions">
                            <button onclick="editItem('module', <?= htmlspecialchars(json_encode($row)) ?>)" class="btn-icon edit"><i class="fa-solid fa-pen-to-square"></i></button>
                            <a href="actions/process_delete.php?target=module&id=<?= $row['id'] ?>" onclick="return //confirm('Supprimer ce module ?')" class="btn-icon del"><i class="fa-solid fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- ====== AFFECTATIONS PAGE ====== -->
        <?php elseif($page == 'affectations'): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Enseignant</th><th>Spécialité</th><th>Module</th><th>Section</th><th></th></tr>
                </thead>
                <tbody>
                    <?php 
                    $sql = "SELECT es.*, e.nom, e.prenom, e.email, m.module, m.id as module_id, sp.specialite, sp.id as specialite_id, s.nom as sec_nom, s.niveau 
                            FROM enseignants_sections es
                            JOIN enseignants e ON es.enseignant = e.id
                            JOIN specialites sp ON es.specialite = sp.id
                            JOIN modules m ON es.module = m.id
                            JOIN sections s ON es.section = s.id";
                    $res = $conn->query($sql);
                    while($row = $res->fetch_assoc()): 
                        // Create clean data object with IDs for form population
                        $editData = [
                            'id' => $row['id'],
                            'enseignant' => $row['enseignant'],
                            'specialite' => $row['specialite_id'],
                            'section' => $row['section'],
                            'module' => $row['module_id']
                        ];
                    ?>
                    <tr>
                        <td class="td-name">
                            <?= $row['nom'].' '.$row['prenom'] ?> <br>
                            <?= $row['email'] ?>
                        </td>

                        <td><?= $row['specialite'] ?></td>
                        <td style="color:var(--blue);font-weight:600"><?= $row['module'] ?></td>
                        <td>Section <?= $row['sec_nom'] ?> (<?= $row['niveau'] ?>)</td>
                        <td class="td-actions">
                            <button onclick="editItem('affectation', <?= htmlspecialchars(json_encode($editData)) ?>)" class="btn-icon edit"><i class="fa-solid fa-pen-to-square"></i></button>
                            <a href="actions/process_delete.php?target=affectation&id=<?= $row['id'] ?>" onclick="return //confirm('Supprimer cette affectation ?')" class="btn-icon del"><i class="fa-solid fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

    </main>
</div>

<!-- ====== MODAL: ÉTUDIANT ====== -->
<?php
// On récupère les données
$selected_spec = $_POST['specialite'] ?? '';
$nom           = $_POST['nom'] ?? '';
$prenom        = $_POST['prenom'] ?? '';
$matricule     = $_POST['matricule'] ?? '';

// SOLUTION : On vérifie si "from_modal" existe. 
// Si "from_modal" est égal à "affectation", on n'ouvre PAS le modal étudiant.
$is_from_affectation = (isset($_POST['from_modal']) && $_POST['from_modal'] === 'affectation');

$modal_style = (!empty($selected_spec) && !$is_from_affectation) ? 'style="display: flex;"' : '';
?>
<div id="modalEtudiant" class="modal-backdrop" <?= $modal_style ?>>
    <div class="modal-box">
        <h3 class="modal-title">Ajouter Étudiant</h3>
        
        <!-- Action vide par défaut pour le filtrage SQL sur la même page -->
        <form id="formEtudiant" method="POST" action="" class="form-group">
            
            <div class="form-row">
                <input type="text" name="nom" placeholder="Nom" 
                       value="<?= htmlspecialchars($nom) ?>" class="form-input" required>
                <input type="text" name="prenom" placeholder="Prénom" 
                       value="<?= htmlspecialchars($prenom) ?>" class="form-input" required>
            </div>
            
            <!-- Matricule : garde sa valeur grâce au PHP -->
            <input type="text" name="matricule" placeholder="Matricule" 
                   value="<?= htmlspecialchars($matricule) ?>" class="form-input" required>
            
            

            <!-- Relation : Spécialité -->
            <select name="specialite" class="form-select" required 
                    onchange="this.form.action=''; this.form.submit();">
                <option value="">-- Sélectionnez une Spécialité --</option>
                <?php 
                $specs = $conn->query("SELECT * FROM specialites");
                while($s = $specs->fetch_assoc()) {
                    $sel = ($selected_spec == $s['id']) ? 'selected' : '';
                    echo "<option value='{$s['id']}' $sel>{$s['specialite']}</option>";
                }
                ?>
            </select>

            <!-- Relation : Section filtrée par SQL -->
            <select name="section" class="form-select" required>
                <?php if (!$selected_spec): ?>
                    <option value="">-- Sélectionnez d'abord une Spécialité --</option>
                <?php else: ?>
                    <option value="">-- Sélectionnez une Section --</option>
                    <?php 
                    // SQL : On filtre les sections qui appartiennent à la spécialité choisie
                    $stmt = $conn->prepare("SELECT * FROM sections WHERE specialite = ?");
                    $stmt->bind_param("i", $selected_spec);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    while($s = $result->fetch_assoc()) {
                        echo "<option value='{$s['id']}'>Section {$s['nom']} ({$s['niveau']})</option>";
                    }
                    ?>
                <?php endif; ?>
            </select>

            <!-- Mot de passe -->
            <input type="password" name="password" placeholder="Mot de passe" 
                   class="form-input" required>

            <!-- Boutons -->
            <button type="submit" 
                    onclick="document.getElementById('formEtudiant').action='actions/process_add.php?target=etudiant';" 
                    class="btn-submit">Enregistrer</button>
            <button type="button" onclick="closeModal('modalEtudiant')" class="btn-cancel">Annuler</button>
        </form>
    </div>
</div>

<!-- ====== MODAL: ENSEIGNANT ====== -->
<div id="modalEnseignant" class="modal-backdrop">
    <div class="modal-box">
        <h3 class="modal-title">Ajouter Enseignant</h3>
        <form action="actions/process_add.php?target=enseignant" method="POST" class="form-group">
            <div class="form-row">
                <input type="text" name="nom" placeholder="Nom" class="form-input" required>
                <input type="text" name="prenom" placeholder="Prénom" class="form-input" required>
            </div>
            <input type="email" name="email" placeholder="Email USTHB" class="form-input" required>
            <input type="password" name="password" placeholder="Mot de passe" class="form-input" required>
            <button type="submit" class="btn-submit dark">Enregistrer</button>
            <button type="button" onclick="closeModal('modalEnseignant')" class="btn-cancel">Annuler</button>
        </form>
    </div>
</div>

<!-- ====== MODAL: MODULE ====== -->
<div id="modalModule" class="modal-backdrop">
    <div class="modal-box">
        <h3 class="modal-title">Nouveau Module</h3>
        <form action="actions/process_add.php?target=module" method="POST" class="form-group">
            <input type="text" name="module" placeholder="Nom du module" class="form-input" required>
            <input type="number" name="coef" placeholder="Coefficient" class="form-input" required>
            <select name="specialite" class="form-select" required>
                <option value="">-- Sélectionnez une Spécialité --</option>
                <?php 
                $specs = $conn->query("SELECT * FROM specialites");
                while($s = $specs->fetch_assoc()) echo "<option value='{$s['id']}'>{$s['specialite']}</option>";
                ?>
            </select>
            <select name="niveau" class="form-select" required>
                <option value="">-- Sélectionnez un Niveau --</option>
                <option value="L1">L1</option><option value="L2">L2</option>
                <option value="L3">L3</option><option value="M1">M1</option><option value="M2">M2</option>
            </select>
            <button type="submit" class="btn-submit">Enregistrer</button>
            <button type="button" onclick="closeModal('modalModule')" class="btn-cancel">Annuler</button>
        </form>
    </div>
</div>

<!-- ====== MODAL: AFFECTATION ====== -->
<?php
// On vérifie si ce modal précis est actif via un champ caché
$is_aff_request = (isset($_POST['from_modal']) && $_POST['from_modal'] === 'affectation');

$sel_ens_aff  = $is_aff_request ? ($_POST['enseignant'] ?? '') : '';
$sel_spec_aff = $is_aff_request ? ($_POST['specialite'] ?? '') : ''; // On utilise le nom standard

$modal_aff_style = $is_aff_request ? 'style="display: flex;"' : '';
?>

<div id="modalAffectation" class="modal-backdrop" <?= $modal_aff_style ?>>
    <div class="modal-box">
        <h3 class="modal-title">Affecter Enseignant</h3>
        
        <form id="formAffectation" method="POST" action="" class="form-group">
            <!-- CE CHAMP EMPÊCHE LE MODAL ÉTUDIANT DE S'OUVRIR -->
            <input type="hidden" name="from_modal" value="affectation">
            
            <div>
                <select name="enseignant" class="form-select">
                    <option value="">-- Sélectionnez un Enseignant --</option>
                    <?php 
                    $prof = $conn->query("SELECT id, nom, prenom FROM enseignants");
                    while($p = $prof->fetch_assoc()) {
                        $sel = ($sel_ens_aff == $p['id']) ? 'selected' : '';
                        echo "<option value='{$p['id']}' $sel>{$p['nom']} {$p['prenom']}</option>";
                    }
                    ?>
                </select>
            </div>

            <div>
                <!-- On remet le nom 'specialite' pour que process_add.php le trouve -->
                <select id="selectSpecialite" name="specialite" class="form-select" 
                        onchange="this.form.action=''; this.form.submit();">
                    <option value="">-- Sélectionnez une Spécialité --</option>
                    <?php 
                    $specs = $conn->query("SELECT * FROM specialites");
                    while($s = $specs->fetch_assoc()) {
                        $sel = ($sel_spec_aff == $s['id']) ? 'selected' : '';
                        echo "<option value='{$s['id']}' $sel>{$s['specialite']}</option>";
                    }
                    ?>
                </select>
            </div>

            <div>
                <select id="selectSection" name="section" class="form-select">
                    <?php if (!$sel_spec_aff): ?>
                        <option value="">-- Sélectionnez d'abord une Spécialité --</option>
                    <?php else: ?>
                        <option value="">-- Sélectionnez une Section --</option>
                        <?php 
                        $stmt = $conn->prepare("SELECT * FROM sections WHERE specialite = ?");
                        $stmt->bind_param("i", $sel_spec_aff);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        while($s = $result->fetch_assoc()) {
                            echo "<option value='{$s['id']}'>Section {$s['nom']} ({$s['niveau']})</option>";
                        }
                        ?>
                    <?php endif; ?>
                </select>
            </div>

            <div>
                <select id="selectModule" name="module" class="form-select">
                    <option value="">-- Sélectionnez un Module --</option>
                    <?php 
                    $mods = $conn->query("SELECT id, module FROM modules");
                    while($m = $mods->fetch_assoc()) {
                        echo "<option value='{$m['id']}'>{$m['module']}</option>";
                    }
                    ?>
                </select>
            </div>

            <button type="submit" 
                    onclick="document.getElementById('formAffectation').action='actions/process_add.php?target=affectation';" 
                    class="btn-submit dark">Confirmer l'affectation</button>
            <button type="button" onclick="closeModal('modalAffectation')" class="btn-cancel">Annuler</button>
        </form>
    </div>
</div>

<script>
    /* Sidebar toggle (mobile) */
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('open');
        document.getElementById('overlay').classList.toggle('open');
    }

    /* Modal helpers */
    function openModal(id) {
        document.getElementById(id).classList.add('open');
        document.body.style.overflow = 'hidden';
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        modal.classList.remove('open');
        document.body.style.overflow = '';
        resetModalForm(id);
    }

    function resetModalForm(id) {
        const modal = document.getElementById(id);
        const form = modal.querySelector('form');
        if (form) {
            form.reset();
            // Clear all input values explicitly
            form.querySelectorAll('input, select, textarea').forEach(field => {
                field.value = '';
            });
            
            const target = id.replace('modal', '').toLowerCase();
            form.action = 'actions/process_add.php?target=' + target;
            const title = modal.querySelector('.modal-title');
            const map = { etudiant: 'Ajouter Étudiant', enseignant: 'Ajouter Enseignant', module: 'Nouveau Module', affectation: 'Affecter Enseignant' };
            if (title && map[target]) title.innerText = map[target];
        }
    }

    /* Close modal on backdrop click */
    document.querySelectorAll('.modal-backdrop').forEach(el => {
        el.addEventListener('click', function(e) {
            if (e.target === this) closeModal(this.id);
        });
    });

    /* Edit mode */
    function editItem(type, data) {
        const modalId = 'modal' + type.charAt(0).toUpperCase() + type.slice(1);
        const modal = document.getElementById(modalId);
        if (!modal) return;
        
        const form = modal.querySelector('form');
        const title = modal.querySelector('.modal-title');
        
        if (title) title.innerText = 'Modifier ' + type;
        form.action = 'actions/process_update.php?target=' + type + '&id=' + data.id;
        
        // Populate form fields with the data
        Object.keys(data).forEach(key => {
            const input = form.querySelector('[name="' + key + '"]');
            if (input) {
                // Convert value to string for comparison
                const valueStr = String(data[key]);
                
                if (input.tagName === 'SELECT') {
                    // For select elements, find and select the correct option
                    for (let option of input.options) {
                        if (String(option.value) === valueStr) {
                            option.selected = true;
                            break;
                        }
                    }
                } else {
                    // For input fields
                    input.value = valueStr;
                }
            }
        });
        
        openModal(modalId);
    }

    /* Close sidebar when nav link clicked on mobile */
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth <= 768) toggleSidebar();
        });
    });

    /* ===== CASCADING SELECTS FOR AFFECTATION ===== */
    
    // Store original options for reset
    let originalSections = [];
    let originalModules = [];
    
    // On page load, save original options
    document.addEventListener('DOMContentLoaded', function() {
        const sectionSelect = document.getElementById('selectSection');
        const moduleSelect = document.getElementById('selectModule');
        
        if (sectionSelect) {
            originalSections = Array.from(sectionSelect.options).map(opt => ({
                value: opt.value,
                text: opt.text
            }));
        }
        
        if (moduleSelect) {
            originalModules = Array.from(moduleSelect.options).map(opt => ({
                value: opt.value,
                text: opt.text
            }));
        }
    });
    
    // Quand la spécialité change
    document.getElementById('selectSpecialite')?.addEventListener('change', function() {
        const specialiteId = this.value;
        const sectionSelect = document.getElementById('selectSection');
        const moduleSelect = document.getElementById('selectModule');
        
        if (!specialiteId) {
            // Restaure TOUTES les sections et modules
            sectionSelect.innerHTML = '';
            originalSections.forEach(opt => {
                const optionEl = document.createElement('option');
                optionEl.value = opt.value;
                optionEl.text = opt.text;
                sectionSelect.appendChild(optionEl);
            });
            
            moduleSelect.innerHTML = '';
            originalModules.forEach(opt => {
                const optionEl = document.createElement('option');
                optionEl.value = opt.value;
                optionEl.text = opt.text;
                moduleSelect.appendChild(optionEl);
            });
            return;
        }
        
        // Récupère les sections pour cette spécialité
        fetch('api_get_sections.php?specialite_id=' + specialiteId)
            .then(response => response.json())
            .then(sections => {
                sectionSelect.innerHTML = '<option value="">-- Sélectionnez une Section --</option>';
                sections.forEach(section => {
                    const option = document.createElement('option');
                    option.value = section.id;
                    option.text = 'Section ' + section.nom + ' (' + section.niveau + ')';
                    sectionSelect.appendChild(option);
                });
            })
            .catch(error => console.error('Erreur:', error));
        
        // Récupère les modules pour cette spécialité
        fetch('api_get_modules.php?specialite_id=' + specialiteId)
            .then(response => response.json())
            .then(modules => {
                moduleSelect.innerHTML = '<option value="">-- Sélectionnez un Module --</option>';
                modules.forEach(module => {
                    const option = document.createElement('option');
                    option.value = module.id;
                    option.text = module.module;
                    moduleSelect.appendChild(option);
                });
            })
            .catch(error => console.error('Erreur:', error));
    });
</script>
</body>
</html>