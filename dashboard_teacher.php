<?php
session_start();
require_once('db_config.php');

if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit(); }
$teacher_id = $_SESSION['user_id'];

if (!isset($_SESSION['nom'])) {
    $userQuery = "SELECT nom, prenom, email FROM enseignants WHERE id = $teacher_id";
    $userRes = $conn->query($userQuery);
    if ($userRes && $userRes->num_rows > 0) {
        $userData = $userRes->fetch_assoc();
        $_SESSION['nom']    = $userData['nom'];
        $_SESSION['prenom'] = $userData['prenom'];
        $_SESSION['email']  = $userData['email'];
    }
}

$page = $_GET['page'] ?? 'mes_sections';

// Statistiques globales (taux de réussite)
$statsQuery = "SELECT 
    AVG(moyenne_etudiant) as avg_note,
    COUNT(*) as total_notes,
    SUM(CASE WHEN moyenne_etudiant >= 10 THEN 1 ELSE 0 END) * 100.0 / NULLIF(COUNT(*), 0) as success_rate
    FROM (
        SELECT (COALESCE(n.note, 0) * 0.6 + COALESCE(t.td, 0) * 0.4) as moyenne_etudiant
        FROM notes n
        LEFT JOIN tds t ON n.etudiant = t.etudiant AND n.module = t.module
        JOIN enseignants_sections es ON n.module = es.module
        WHERE es.enseignant = $teacher_id
        GROUP BY n.etudiant, n.module
    ) as calcul_final";
$globalStats = $conn->query($statsQuery)->fetch_assoc();
$avg     = number_format($globalStats['avg_note']     ?? 0, 2);
$success = number_format($globalStats['success_rate'] ?? 0, 1);

// Moyenne de section spécifique
$avgSection = "0.00";
if ($page == 'notes' && isset($_GET['section'], $_GET['module_id'])) {
    $s_id = intval($_GET['section']);
    $m_id = intval($_GET['module_id']);
    $secQuery = "SELECT AVG(COALESCE(n.note, 0) * 0.6 + COALESCE(t.td, 0) * 0.4) as section_avg 
                 FROM etudiants e 
                 LEFT JOIN notes n ON e.id = n.etudiant AND n.module = $m_id
                 LEFT JOIN tds t ON e.id = t.etudiant AND t.module = $m_id
                 WHERE e.section = $s_id";
    $resSec = $conn->query($secQuery);
    if ($resSec) $avgSection = number_format($resSec->fetch_assoc()['section_avg'] ?? 0, 2);
}

$sel_section    = $_GET['section']    ?? null;
$sel_module_id  = $_GET['module_id']  ?? null;
$sel_module_nom = $_GET['module_nom'] ?? 'Module';
$sel_sec_nom    = $_GET['sec_nom']    ?? 'Section';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PROGRESS | Teacher Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <link rel="stylesheet" href="style/dashboard_teacher.css">

</head>
<body>

<!-- Mobile Topbar -->
<header class="topbar">
    <span class="topbar-logo">PROGRESS.</span>
    <button class="menu-btn" onclick="toggleSidebar()" aria-label="Menu">
        <i class="fa-solid fa-bars"></i>
    </button>
</header>

<!-- Overlay -->
<div class="sidebar-overlay" id="overlay" onclick="toggleSidebar()"></div>

<div class="layout">
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-logo">PROGRESS. <span class="sidebar-sub">Teacher Pro</span></div>
        </div>
        <nav class="sidebar-nav">
            <a href="?page=mes_sections" class="nav-link <?= $page == 'mes_sections' ? 'active' : '' ?>">
                <i class="fa-solid fa-table-cells-large"></i> My Sections
            </a>
            <a href="?page=notes" class="nav-link <?= $page == 'notes' ? 'active' : '' ?>">
                <i class="fa-solid fa-pen-to-square"></i> Enter Grades
            </a>
        </nav>
        <hr class="nav-divider">
        <a href="login/logout.php" class="nav-logout">
            <i class="fa-solid fa-power-off"></i> Logout
        </a>
    </aside>

    <!-- Main -->
    <main class="main">

        <!-- ====== MES SECTIONS ====== -->
        <?php if ($page == 'mes_sections'): ?>

        <div class="section-header">
            <h2 class="section-title"><?= htmlspecialchars($_SESSION['nom']) ?></h2>
            <p class="section-sub">Performance of your sections (USTHB)</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <p class="stat-label">Success Rate</p>
                <h3 class="stat-value <?= $success >= 50 ? 'green' : 'orange' ?>"><?= $success ?>%</h3>
                <div class="progress-bg">
                    <div class="progress-fill" style="width:<?= min($success, 100) ?>%"></div>
                </div>
            </div>
            <div class="stat-card">
                <p class="stat-label">Overall Average</p>
                <h3 class="stat-value"><?= $avg ?></h3>
            </div>
            <div class="stat-card purple">
                <p class="stat-label">Total Students</p>
                <h3 class="stat-value"><?= $globalStats['total_notes'] ?></h3>
            </div>
        </div>

        <h3 class="modules-title">Module Management</h3>
        <div class="modules-grid">
            <?php
            $sql = "SELECT es.*, m.id as module_id, m.module as module_nom, s.nom as sec_nom, s.niveau,
                    (SELECT COUNT(*) FROM etudiants WHERE section = s.id) as student_count
                    FROM enseignants_sections es
                    JOIN modules m ON es.module = m.id
                    JOIN sections s ON es.section = s.id
                    WHERE es.enseignant = $teacher_id";
            $res = $conn->query($sql);
            while ($row = $res->fetch_assoc()): ?>
            <div class="module-card">
                <span class="module-badge"><?= $row['niveau'] ?></span>
                <h3 class="module-name"><?= htmlspecialchars($row['module_nom']) ?></h3>
                <p class="module-meta">Section <?= htmlspecialchars($row['sec_nom']) ?> &bull; <?= $row['student_count'] ?> Students</p>
                <a href="?page=notes&section=<?= $row['section'] ?>&module_id=<?= $row['module_id'] ?>&module_nom=<?= urlencode($row['module_nom']) ?>&sec_nom=<?= urlencode($row['sec_nom']) ?>" class="btn-enter">
                    Enter Grades & TD
                </a>
            </div>
            <?php endwhile; ?>
        </div>

        <!-- ====== NOTES PAGE ====== -->
        <?php elseif ($page == 'notes'): ?>

            <?php if ($sel_section): ?>

            <div class="notes-header">
                <div>
                    <h2 class="notes-title"><?= htmlspecialchars($sel_module_nom) ?></h2>
                    <div class="notes-meta">
                        <span style="color:var(--gray-500);font-size:.875rem;">Section <?= htmlspecialchars($sel_sec_nom) ?></span>
                        <span class="avg-pill">Average: <?= $avgSection ?>/20</span>
                    </div>
                </div>
                <div class="notes-actions">
                    <button onclick="downloadPDF()" class="btn-pdf">
                        <i class="fa-solid fa-file-pdf"></i> Grades Report PDF
                    </button>
                    <button onclick="saveAll()" class="btn-save">
                        <i class="fa-solid fa-floppy-disk"></i> Save
                    </button>
                </div>
            </div>

            <div class="table-wrap">
                <form id="combinedForm" method="POST">
                    <input type="hidden" name="module_id"  value="<?= $sel_module_id ?>">
                    <input type="hidden" name="section_id" value="<?= $sel_section ?>">
                    <table>
                        <thead>
                            <tr>
                                <th>Matricule</th>
                                <th>Name</th>
                                <th class="center">TD (40%)</th>
                                <th class="center">Exam (60%)</th>
                                <th class="center">Average</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT e.*, n.note, t.td FROM etudiants e 
                                    LEFT JOIN notes n ON e.id = n.etudiant AND n.module = $sel_module_id
                                    LEFT JOIN tds t ON e.id = t.etudiant AND t.module = $sel_module_id
                                    WHERE e.section = $sel_section ORDER BY e.nom ASC";
                            $students = $conn->query($sql);
                            $st_array = [];
                            while ($st = $students->fetch_assoc()):
                                $st_array[] = $st;
                                $current_moy = ($st['note'] * 0.6) + ($st['td'] * 0.4);
                            ?>
                            <tr>
                                <td class="td-matric"><?= htmlspecialchars($st['matricule']) ?></td>
                                <td class="td-name"><?= htmlspecialchars($st['nom'] . ' ' . $st['prenom']) ?></td>
                                <td class="td-center">
                                    <input type="number" step="0.25" min="0" max="20"
                                           name="tds[<?= $st['id'] ?>]"
                                           value="<?= $st['td'] ?>"
                                           class="grade-input">
                                </td>
                                <td class="td-center">
                                    <input type="number" step="0.25" min="0" max="20"
                                           name="notes[<?= $st['id'] ?>]"
                                           value="<?= $st['note'] ?>"
                                           class="grade-input exam">
                                </td>
                                <td class="td-center">
                                    <span class="moy-display <?= $current_moy >= 10 ? 'pass' : 'fail' ?>">
                                        <?= number_format($current_moy, 2) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </form>
            </div>

            <!-- PDF zone (hidden) -->
            <div id="pdf-render-zone">
                <div id="pdf-content" style="padding:40px;background:white;color:black;font-family:Arial,sans-serif;">
                    <div style="border-bottom:2px solid #7C3AED;padding-bottom:16px;margin-bottom:24px;">
                        <h1 style="color:#7C3AED;font-size:20px;margin:0;">GRADES REPORT</h1>
                        <p style="margin:4px 0;font-size:13px;">USTHB - PROGRESS</p>
                    </div>
                    <div style="margin-bottom:24px;line-height:1.8;font-size:13px;">
                        <p><strong>Module:</strong> <?= htmlspecialchars($sel_module_nom) ?></p>
                        <p><strong>Section:</strong> <?= htmlspecialchars($sel_sec_nom) ?></p>
                        <p><strong>Teacher:</strong> <?= htmlspecialchars($_SESSION['nom'] . ' ' . $_SESSION['prenom']) ?></p>
                        <p><strong>Email:</strong> <?= htmlspecialchars($_SESSION['email']) ?></p>
                        <p><strong>Section Average:</strong> <?= $avgSection ?>/20</p>
                    </div>
                    <table style="width:100%;border-collapse:collapse;font-size:12px;">
                        <thead>
                            <tr style="background:#f0f0f0;">
                                <th style="border:1px solid #ccc;padding:8px;text-align:left;">Matricule</th>
                                <th style="border:1px solid #ccc;padding:8px;text-align:left;">Name & Surname</th>
                                <th style="border:1px solid #ccc;padding:8px;text-align:center;">TD</th>
                                <th style="border:1px solid #ccc;padding:8px;text-align:center;">Exam</th>
                                <th style="border:1px solid #ccc;padding:8px;text-align:center;">Average</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($st_array as $row):
                                $moy = ($row['note'] * 0.6) + ($row['td'] * 0.4); ?>
                            <tr>
                                <td style="border:1px solid #ccc;padding:8px;"><?= htmlspecialchars($row['matricule']) ?></td>
                                <td style="border:1px solid #ccc;padding:8px;"><?= htmlspecialchars($row['nom'] . ' ' . $row['prenom']) ?></td>
                                <td style="border:1px solid #ccc;padding:8px;text-align:center;"><?= $row['td'] ?? '--' ?></td>
                                <td style="border:1px solid #ccc;padding:8px;text-align:center;"><?= $row['note'] ?? '--' ?></td>
                                <td style="border:1px solid #ccc;padding:8px;text-align:center;font-weight:bold;"><?= number_format($moy, 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php else: ?>
            <div class="empty-state">
                <p>Please select a section from <a href="?page=mes_sections" style="color:var(--purple);font-weight:700;">My Sections</a>.</p>
            </div>
            <?php endif; ?>

        <?php endif; ?>
    </main>
</div>

<script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('open');
        document.getElementById('overlay').classList.toggle('open');
    }

    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth <= 768) toggleSidebar();
        });
    });

    async function saveAll() {
        const formData = new FormData(document.getElementById('combinedForm'));
        await fetch('actions/process_notes.php', { method: 'POST', body: formData });
        await fetch('actions/process_tds.php',   { method: 'POST', body: formData });
        alert('Grades and TDs saved successfully!');
        window.location.reload();
    }

    function downloadPDF() {
        const element = document.getElementById('pdf-content');
        document.getElementById('pdf-render-zone').style.display = 'block';
        html2pdf().from(element).set({
            margin: 10,
            filename: 'PV_<?= rawurlencode($sel_module_nom) ?>.pdf',
            html2canvas: { scale: 2 },
            jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
        }).save().then(() => {
            document.getElementById('pdf-render-zone').style.display = 'none';
        });
    }
</script>
</body>
</html>