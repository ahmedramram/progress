<?php
session_start();
require_once('db_config.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login/etu.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$page = isset($_GET['page']) ? $_GET['page'] : 'profil';

$stmt_info = $conn->prepare("
    SELECT e.*, s.specialite as nom_specialite, sec.nom as nom_section, sec.niveau as niveau_section
    FROM etudiants e 
    LEFT JOIN specialites s ON e.specialite = s.id 
    LEFT JOIN sections sec ON e.section = sec.id
    WHERE e.id = ?");
$stmt_info->bind_param("i", $student_id);
$stmt_info->execute();
$user_data = $stmt_info->get_result()->fetch_assoc();

$niveau_etudiant = $user_data['niveau_section'] ?? '';

$stmt_notes = $conn->prepare("
    SELECT 
        m.module as nom_module, 
        m.coef,
        n.note as examen, 
        t.td,
        (COALESCE(n.note, 0) * 0.6 + COALESCE(t.td, 0) * 0.4) as moyenne_module
    FROM modules m
    LEFT JOIN notes n ON m.id = n.module AND n.etudiant = ?
    LEFT JOIN tds t ON m.id = t.module AND t.etudiant = ?
    WHERE m.specialite = ? AND m.niveau = ?
");
$stmt_notes->bind_param("iiis", $student_id, $student_id, $user_data['specialite'], $niveau_etudiant);
$stmt_notes->execute();
$all_notes = $stmt_notes->get_result()->fetch_all(MYSQLI_ASSOC);

$somme_moyennes = 0;
$total_coef = 0;
foreach ($all_notes as $n) {
    $somme_moyennes += ($n['moyenne_module'] * $n['coef']);
    $total_coef += $n['coef'];
}
$moyenne_finale = ($total_coef > 0) ? ($somme_moyennes / $total_coef) : 0;
$initials = strtoupper(substr($user_data['prenom'] ?? 'U', 0, 1) . substr($user_data['nom'] ?? 'S', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PROGRESS | Student Space</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <link rel="stylesheet" href="style/dashboard_etu.css">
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
            <div class="sidebar-logo">PROGRESS.</div>
            <p class="sidebar-sub">USTHB Student Portal</p>
        </div>

        <nav class="sidebar-nav">
            <a href="?page=profil" class="nav-link <?= $page == 'profil' ? 'active' : '' ?>">
                <i class="fa-solid fa-circle-user"></i> My Profile
            </a>
            <a href="?page=notes" class="nav-link <?= $page == 'notes' ? 'active' : '' ?>">
                <i class="fa-solid fa-graduation-cap"></i> My Grades
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="login/logout.php" class="nav-logout">
                <i class="fa-solid fa-power-off"></i> Logout
            </a>
        </div>
    </aside>

    <!-- Main -->
    <main class="main">

        <!-- ====== PROFIL PAGE ====== -->
        <?php if ($page == 'profil'): ?>
        <div class="page-header">
            <h2 class="page-title">Dashboard</h2>
        </div>

        <div class="profile-grid">
            <!-- Info card -->
            <div class="profile-card">
                <div class="avatar-row">
                    <div class="avatar"><?= $initials ?></div>
                    <div>
                        <p class="avatar-name"><?= htmlspecialchars($user_data['nom'] . ' ' . $user_data['prenom']) ?></p>
                        <p class="avatar-matric"><?= htmlspecialchars($user_data['matricule']) ?></p>
                    </div>
                </div>
                <div class="info-grid">
                    <div>
                        <p class="info-label">Specialty</p>
                        <p class="info-value"><?= htmlspecialchars($user_data['nom_specialite'] ?? 'N/A') ?></p>
                        <p class="info-value"><?= htmlspecialchars($user_data['niveau_section'] ?? 'N/A') ?></p>

                    </div>
                    <div>
                        <p class="info-label">Section</p>
                        <p class="info-value"><?= htmlspecialchars($user_data['nom_section'] ?? 'N/A') ?></p>
                    </div>
                </div>
            </div>

            <!-- Average card -->
            <div class="avg-card">
                <div>
                    <p class="avg-label">Overall Average</p>
                    <p class="avg-value"><?= number_format($moyenne_finale, 2) ?></p>
                </div>
                <div>
                    <span class="avg-badge">
                        Status: <?= $moyenne_finale >= 10 ? 'Passed ✓' : 'Failed ✗' ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- ====== NOTES PAGE ====== -->
        <?php elseif ($page == 'notes'): ?>
        <div class="page-header">
            <h2 class="page-title">My Results</h2>
            <button class="btn-pdf" onclick="downloadPDF()">
                <i class="fa-solid fa-file-pdf"></i> Download Transcript
            </button>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Module</th>
                        <th class="center">Exam</th>
                        <th class="center">TD</th>
                        <th class="right">Average</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_notes as $n): ?>
                    <tr>
                        <td>
                            <p class="td-module-name"><?= htmlspecialchars($n['nom_module']) ?></p>
                            <p class="td-coef">Coef <?= $n['coef'] ?></p>
                        </td>
                        <td class="td-center"><?= number_format($n['examen'], 2) ?></td>
                        <td class="td-center"><?= number_format($n['td'], 2) ?></td>
                        <td class="td-right">
                            <span class="avg-pill <?= $n['moyenne_module'] >= 10 ? 'pass' : 'fail' ?>">
                                <?= number_format($n['moyenne_module'], 2) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- PDF render zone (invisible) -->
        <div id="pdf-render-zone">
            <div id="pdf-content" style="padding:40px;background:white;color:black;font-family:Arial,sans-serif;">
                <div style="text-align:center;border-bottom:2px solid #2563eb;padding-bottom:20px;margin-bottom:30px;">
                    <h1 style="color:#2563eb;font-size:24px;margin:0;">ACADEMIC TRANSCRIPT</h1>
                    <p style="margin:5px 0;">USTHB - PROGRESS</p>
                </div>
                <div style="margin-bottom:30px;line-height:1.8;">
                    <p><strong>Name & Surname:</strong> <?= htmlspecialchars($user_data['nom'] . ' ' . $user_data['prenom']) ?></p>
                    <p><strong>Matricule:</strong> <?= htmlspecialchars($user_data['matricule']) ?></p>
                    <p><strong>Specialty:</strong> <?= htmlspecialchars($user_data['nom_specialite'] ?? '') ?></p>
                    <p><strong>Overall Average:</strong> <?= number_format($moyenne_finale, 2) ?>/20</p>
                    <p><strong>Decision:</strong> <?= $moyenne_finale >= 10 ? 'Passed' : 'Not Passed' ?></p>
                </div>
                <table style="width:100%;border-collapse:collapse;">
                    <thead>
                        <tr style="background:#f1f5f9;">
                            <th style="border:1px solid #ddd;padding:10px;text-align:left;">Module</th>
                            <th style="border:1px solid #ddd;padding:10px;text-align:center;">Coef</th>
                            <th style="border:1px solid #ddd;padding:10px;text-align:center;">TD</th>
                            <th style="border:1px solid #ddd;padding:10px;text-align:center;">Exam</th>
                            <th style="border:1px solid #ddd;padding:10px;text-align:center;">Average</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($all_notes as $n): ?>
                        <tr>
                            <td style="border:1px solid #ddd;padding:10px;"><?= htmlspecialchars($n['nom_module']) ?></td>
                            <td style="border:1px solid #ddd;padding:10px;text-align:center;"><?= $n['coef'] ?></td>
                            <td style="border:1px solid #ddd;padding:10px;text-align:center;"><?= $n['td'] ?></td>
                            <td style="border:1px solid #ddd;padding:10px;text-align:center;"><?= $n['examen'] ?></td>
                            <td style="border:1px solid #ddd;padding:10px;text-align:center;font-weight:bold;"><?= number_format($n['moyenne_module'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

    </main>
</div>

<script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('open');
        document.getElementById('overlay').classList.toggle('open');
    }

    /* Close sidebar on nav click (mobile) */
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth <= 768) toggleSidebar();
        });
    });

    function downloadPDF() {
        const element = document.getElementById('pdf-content');
        if (!element) return;
        document.getElementById('pdf-render-zone').style.display = 'block';
        const opt = {
            margin: 10,
            filename: 'Releve_<?= htmlspecialchars($user_data['matricule']) ?>.pdf',
            image: { type: 'jpeg', quality: 0.98 },
            html2canvas: { scale: 2 },
            jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
        };
        html2pdf().set(opt).from(element).save().then(() => {
            document.getElementById('pdf-render-zone').style.display = 'none';
        });
    }
</script>

</body>
</html>