<?php
include 'includes/header.php';

if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] != 'Teknisyen') {
    header("Location: login.php"); exit();
}

require_once 'includes/db_connect.php';
$kullanici_id = $_SESSION['kullanici_id'];

// 1. ATANAN ARIZA İHBARLARI
$sql_ariza = "SELECT A.*, M.MakineAdi, M.MakineKodu, M.Lokasyon, S.SirketAdi
              FROM Arizalar A
              JOIN Makineler M ON A.MakineID = M.MakineID
              JOIN Sirketler S ON M.SirketID = S.SirketID
              WHERE A.TamirciID = ? AND A.Durum != 'Giderildi'
              ORDER BY 
                CASE WHEN A.Durum = 'İnceleniyor' THEN 1 ELSE 2 END,
                A.ArizaBildirimTarihi DESC";
$stmt_ariza = sqlsrv_query($conn, $sql_ariza, array($kullanici_id));

// 2. BAKIM İŞ EMİRLERİ
$sql_bakim = "SELECT B.*, M.MakineAdi, M.MakineKodu, M.Lokasyon, S.SirketAdi 
        FROM Bakimlar B
        JOIN Makineler M ON B.MakineID = M.MakineID
        JOIN Sirketler S ON M.SirketID = S.SirketID
        WHERE B.SorumluKullaniciID = ? AND B.Durum != 'Tamamlandı'
        ORDER BY 
            CASE WHEN B.Durum = 'Müdahale Ediliyor' THEN 1 ELSE 2 END,
            B.PlanlananTarih ASC";
$stmt_bakim = sqlsrv_query($conn, $sql_bakim, array($kullanici_id));
?>

<div class="container-fluid" style="max-width: 1200px;">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h2">İş Emirlerim</h1>
            <p class="text-muted">Kolay gelsin, <?php echo htmlspecialchars($_SESSION['ad_soyad']); ?>.</p>
        </div>
        <a href="takvim.php" class="btn btn-outline-primary"><i class="bi bi-calendar-week me-1"></i> Takvim</a>
    </div>

    <div class="card shadow-sm border-0 border-start border-4 border-danger mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="m-0 fw-bold text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i> Acil Arıza Müdahaleleri</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Durum</th><th>Tarih</th><th>Müşteri</th><th>Makine</th><th>Arıza Tanımı</th><th class="text-end">İşlem</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($stmt_ariza && sqlsrv_has_rows($stmt_ariza)): ?>
                            <?php while ($row = sqlsrv_fetch_array($stmt_ariza, SQLSRV_FETCH_ASSOC)): ?>
                            <?php $satir_class = ($row['Durum'] == 'İnceleniyor') ? "table-danger bg-opacity-10" : ""; ?>
                            <tr class="<?php echo $satir_class; ?>">
                                <td>
                                    <?php if ($row['Durum'] == 'İnceleniyor'): ?>
                                        <span class="badge bg-danger blink-effect"><i class="bi bi-gear-wide-connected"></i> Müdahale Ediliyor</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Atandı / Bekliyor</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $row['ArizaBildirimTarihi']->format('d.m.Y H:i'); ?></td>
                                <td><?php echo htmlspecialchars($row['SirketAdi']); ?><br><small class="text-muted"><?php echo $row['Lokasyon']; ?></small></td>
                                <td><strong><?php echo htmlspecialchars($row['MakineAdi']); ?></strong></td>
                                <td class="text-danger"><?php echo htmlspecialchars($row['ArizaTanimi']); ?></td>
                                <td class="text-end">
                                    
                                    <?php if ($row['Durum'] == 'Bildirildi'): ?>
                                        <a href="ise_basla.php?id=<?php echo $row['ArizaID']; ?>&tip=ariza" class="btn btn-danger btn-sm shadow-sm">
                                            <i class="bi bi-play-fill"></i> Müdahaleye Başla
                                        </a>
                                    <?php elseif ($row['Durum'] == 'İnceleniyor'): ?>
                                        <a href="ariza_yap.php?id=<?php echo $row['ArizaID']; ?>" class="btn btn-success btn-sm shadow">
                                            <i class="bi bi-check-lg"></i> Onarımı Tamamla
                                        </a>
                                    <?php endif; ?>

                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">Aktif arıza yok.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 border-top border-4 border-warning">
        <div class="card-header bg-white py-3">
            <h5 class="m-0 fw-bold text-dark"><i class="bi bi-tools text-warning me-2"></i> Planlı Bakım İş Emirleri</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Durum</th><th>Tarih</th><th>Müşteri</th><th>Makine</th><th>İş Tanımı</th><th class="text-end">İşlem</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($stmt_bakim && sqlsrv_has_rows($stmt_bakim)): ?>
                            <?php while ($row = sqlsrv_fetch_array($stmt_bakim, SQLSRV_FETCH_ASSOC)): ?>
                                <?php $satir_class = ($row['Durum'] == 'Müdahale Ediliyor') ? "table-warning" : ""; ?>
                                <tr class="<?php echo $satir_class; ?>">
                                    <td>
                                        <?php if ($row['Durum'] == 'Müdahale Ediliyor'): ?>
                                            <span class="badge bg-warning text-dark blink-effect">Çalışılıyor</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Bekliyor</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $row['PlanlananTarih']->format('d.m.Y'); ?></td>
                                    <td><?php echo htmlspecialchars($row['SirketAdi']); ?></td>
                                    <td><?php echo htmlspecialchars($row['MakineAdi']); ?></td>
                                    <td><?php echo htmlspecialchars($row['BakimTipi']); ?></td>
                                    <td class="text-end">
                                        <?php if ($row['Durum'] == 'Planlandı'): ?>
                                            <a href="ise_basla.php?id=<?php echo $row['BakimID']; ?>&tip=bakim" class="btn btn-primary btn-sm"><i class="bi bi-play-fill"></i> Başla</a>
                                        <?php elseif ($row['Durum'] == 'Müdahale Ediliyor'): ?>
                                            <a href="bakim_yap.php?id=<?php echo $row['BakimID']; ?>" class="btn btn-success btn-sm"><i class="bi bi-check-lg"></i> Tamamla</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">Planlı bakım yok.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<style> @keyframes blink { 0% { opacity: 1; } 50% { opacity: 0.6; } 100% { opacity: 1; } } .blink-effect { animation: blink 2s infinite; } </style>
<?php include 'includes/footer.php'; ?>