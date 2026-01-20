<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF']);
$rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : '';
$sirket_adi = isset($_SESSION['sirket_adi']) ? $_SESSION['sirket_adi'] : 'Şirket'; // Varsayılan
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mechlo - Akıllı Makine Yönetimi</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="<?php echo !isset($_SESSION['kullanici_id']) ? 'login-body' : ''; ?>">

<?php if (isset($_SESSION['kullanici_id'])): ?>

    <nav class="sidebar">
        <div class="brand">
            <i class="bi bi-cpu-fill"></i> Mechlo
        </div>
        <ul>
            
            <li>
                <?php if ($rol == 'Teknisyen'): ?>
                    <a href="teknisyen.php" class="<?php echo $current_page == 'teknisyen.php' ? 'active' : ''; ?>">
                        <i class="bi bi-clipboard-check"></i> İş Emirlerim
                    </a>
                <?php else: ?>
                    <a href="dashboard.php" class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="bi bi-speedometer2"></i> Ana Panel
                    </a>
                <?php endif; ?>
            </li>

            <?php if ($rol != 'Teknisyen'): ?>
            <li>
                <a href="makineler.php" class="<?php echo $current_page == 'makineler.php' ? 'active' : ''; ?>">
                    <i class="bi bi-hdd-rack"></i> Makineler
                </a>
            </li>
            <?php endif; ?>

            <?php if ($rol == 'ServisAdmin'): ?>
            <li>
                <a href="parcalar.php" class="<?php echo $current_page == 'parcalar.php' ? 'active' : ''; ?>">
                    <i class="bi bi-box-seam"></i> Depo & Stok
                </a>
            </li>
            <li>
                <a href="personeller.php" class="<?php echo $current_page == 'personeller.php' ? 'active' : ''; ?>">
                    <i class="bi bi-people-fill"></i> Personeller
                </a>
            </li>
            <li>
                <a href="loglar.php" class="<?php echo $current_page == 'loglar.php' ? 'active' : ''; ?>">
                    <i class="bi bi-shield-lock"></i> Sistem Logları
                </a>
            </li>
            <?php endif; ?>

            <li>
                <a href="takvim.php" class="<?php echo $current_page == 'takvim.php' ? 'active' : ''; ?>">
                    <i class="bi bi-calendar-week"></i> Bakım Takvimi
                </a>
            </li>

            <?php if ($rol != 'Teknisyen'): ?>
            <li>
                <a href="raporlar.php" class="<?php echo $current_page == 'raporlar.php' ? 'active' : ''; ?>">
                    <i class="bi bi-file-earmark-bar-graph"></i> Raporlar
                </a>
            </li>
            <?php endif; ?>

        </ul>
    </nav>

    <div class="main-content">
        
        <div class="topbar">
            <div class="user-profile dropdown">
                <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle text-dark" id="userDropdown" data-bs-toggle="dropdown">
                    
                    <div class="d-flex flex-column text-end me-3 lh-1">
                        <span class="fw-bold text-dark" style="font-size: 0.9rem;"><?php echo htmlspecialchars($sirket_adi); ?></span>
                        <span class="text-muted small" style="font-size: 0.75rem;"><?php echo htmlspecialchars($_SESSION['ad_soyad']); ?></span>
                    </div>

                    <div class="">
                        <?php if (isset($_SESSION['resim']) && !empty($_SESSION['resim']) && file_exists("img/avatars/" . $_SESSION['resim'])): ?>
                            <img src="img/avatars/<?php echo $_SESSION['resim']; ?>" class="rounded-circle" style="width: 40px; height: 40px; object-fit: cover; border: 2px solid #e3e6f0;">
                        <?php else: ?>
                            <div class="user-avatar" style="width: 40px; height: 40px; background-color: var(--primary-color); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold;">
                                <?php echo strtoupper(substr($_SESSION['ad_soyad'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                    </div>

                </a>
                
                <ul class="dropdown-menu dropdown-menu-end shadow border-0" aria-labelledby="userDropdown">
                    <li>
                        <a class="dropdown-item" href="profil.php">
                            <i class="bi bi-person-gear me-2 text-muted"></i> Profil Ayarları
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item text-danger" href="logout.php">
                            <i class="bi bi-box-arrow-right me-2"></i> Çıkış Yap
                        </a>
                    </li>
                </ul>
            </div>
        </div>

<?php endif; ?>