<?php
include 'includes/header.php';

// Güvenlik
if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db_connect.php';

// KULLANICI KİM?
$rol = $_SESSION['rol'];
$sirket_id = $_SESSION['sirket_id'];
$is_super_admin = ($rol == 'ServisAdmin');

// ---------------------------------------------------------
// 1. İSTATİSTİK KARTLARI (SAYILAR)
// ---------------------------------------------------------
$toplam_sirket = 0;
if ($is_super_admin) {
    $row = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COUNT(SirketID) as Toplam FROM Sirketler WHERE Durum = 'Aktif'"), SQLSRV_FETCH_ASSOC);
    $toplam_sirket = $row['Toplam'];
}

$sql_makine = $is_super_admin ? "SELECT COUNT(MakineID) as Toplam FROM Makineler WHERE Durum != 'Pasif'" 
                              : "SELECT COUNT(MakineID) as Toplam FROM Makineler WHERE Durum != 'Pasif' AND SirketID = $sirket_id";
$row_makine = sqlsrv_fetch_array(sqlsrv_query($conn, $sql_makine), SQLSRV_FETCH_ASSOC);
$toplam_aktif_makine = $row_makine['Toplam'];

$sql_ariza = $is_super_admin ? "SELECT COUNT(ArizaID) as Toplam FROM Arizalar WHERE Durum != 'Giderildi'" 
                             : "SELECT COUNT(A.ArizaID) as Toplam FROM Arizalar A JOIN Makineler M ON A.MakineID = M.MakineID WHERE A.Durum != 'Giderildi' AND M.SirketID = $sirket_id";
$row_ariza = sqlsrv_fetch_array(sqlsrv_query($conn, $sql_ariza), SQLSRV_FETCH_ASSOC);
$toplam_acik_ariza = $row_ariza['Toplam'];

$sql_bakim = $is_super_admin ? "SELECT COUNT(BakimID) as Toplam FROM Bakimlar WHERE Durum = 'Planlandı'" 
                             : "SELECT COUNT(B.BakimID) as Toplam FROM Bakimlar B JOIN Makineler M ON B.MakineID = M.MakineID WHERE B.Durum = 'Planlandı' AND M.SirketID = $sirket_id";
$row_bakim = sqlsrv_fetch_array(sqlsrv_query($conn, $sql_bakim), SQLSRV_FETCH_ASSOC);
$toplam_planli_bakim = $row_bakim['Toplam'];


// ---------------------------------------------------------
// 2. GRAFİK VERİSİ
// ---------------------------------------------------------
if ($is_super_admin) {
    $sql_chart = "SELECT Durum, COUNT(ArizaID) as Sayi FROM Arizalar GROUP BY Durum";
    $stmt_chart = sqlsrv_query($conn, $sql_chart);
} else {
    $sql_chart = "SELECT A.Durum, COUNT(A.ArizaID) as Sayi FROM Arizalar A JOIN Makineler M ON A.MakineID = M.MakineID WHERE M.SirketID = ? GROUP BY A.Durum";
    $stmt_chart = sqlsrv_query($conn, $sql_chart, array($sirket_id));
}
$labels = []; $data = [];
if ($stmt_chart) { while($r=sqlsrv_fetch_array($stmt_chart, SQLSRV_FETCH_ASSOC)){ $labels[]=$r['Durum']; $data[]=$r['Sayi']; } }
$js_labels = json_encode($labels); $js_data = json_encode($data);


// ---------------------------------------------------------
// 3. LİSTE VERİLERİ (NET VE KESİN AYRIM)
// ---------------------------------------------------------

// A. ORTA SÜTUN: SON ARIZA LOGU
$ariza_listesi = [];
if ($is_super_admin) {
    // Admin: Tüm şirketlerin son arıza hareketlerini görsün
    $sql_a = "SELECT TOP 5 A.ArizaBildirimTarihi, M.MakineAdi, S.SirketAdi, A.Durum, A.ArizaID, M.MakineID
              FROM Arizalar A 
              LEFT JOIN Makineler M ON A.MakineID = M.MakineID 
              LEFT JOIN Sirketler S ON M.SirketID = S.SirketID
              ORDER BY A.ArizaBildirimTarihi DESC";
    $stmt_a = sqlsrv_query($conn, $sql_a);
} else {
    // Müşteri: Sadece kendi arızalarını görsün
    $sql_a = "SELECT TOP 5 A.ArizaBildirimTarihi, M.MakineAdi, A.Durum, A.ArizaID, M.MakineID
              FROM Arizalar A JOIN Makineler M ON A.MakineID = M.MakineID
              WHERE M.SirketID = ? ORDER BY A.ArizaBildirimTarihi DESC";
    $stmt_a = sqlsrv_query($conn, $sql_a, array($sirket_id));
}
if ($stmt_a) { while ($r = sqlsrv_fetch_array($stmt_a, SQLSRV_FETCH_ASSOC)) { $ariza_listesi[] = $r; } }


// B. SAĞ SÜTUN: OTOMATİK HESAPLANAN PERİYODİK BAKIMLAR
// (Burada manuel bakımları karıştırmıyoruz, sadece makine ayarlarına bakıyoruz)
$periyodik_liste = [];
$liste_baslik = "Yaklaşan Periyodik Bakımlar";

// Ortak SQL Parçası: Tarih Hesaplama Mantığı
$tarih_hesapla = "
    CASE 
        WHEN M.BakimPeriyotBirim = 'Ay' THEN DATEADD(month, M.BakimPeriyodu, M.SonBakimTarihi)
        WHEN M.BakimPeriyotBirim = 'Gun' THEN DATEADD(day, M.BakimPeriyodu, M.SonBakimTarihi)
        WHEN M.BakimPeriyotBirim = 'Yil' THEN DATEADD(year, M.BakimPeriyodu, M.SonBakimTarihi)
    END as HedefTarih ";

if ($is_super_admin) {
    // ADMIN: Tüm şirketlerin periyodik bakımı gelen makinelerini listele
    $sql_p = "SELECT TOP 10 M.MakineID, M.MakineAdi, S.SirketAdi, $tarih_hesapla
              FROM Makineler M
              LEFT JOIN Sirketler S ON M.SirketID = S.SirketID
              WHERE M.Durum != 'Pasif' AND M.BakimPeriyodu > 0
              ORDER BY HedefTarih ASC";
    $stmt_p = sqlsrv_query($conn, $sql_p);
} else {
    // MÜŞTERİ: Sadece kendi makinelerinin zamanı gelenlerini görsün
    $sql_p = "SELECT TOP 10 M.MakineID, M.MakineAdi, $tarih_hesapla
              FROM Makineler M
              WHERE M.Durum != 'Pasif' AND M.BakimPeriyodu > 0 AND M.SirketID = ?
              ORDER BY HedefTarih ASC";
    $stmt_p = sqlsrv_query($conn, $sql_p, array($sirket_id));
}

if ($stmt_p) {
    while ($row = sqlsrv_fetch_array($stmt_p, SQLSRV_FETCH_ASSOC)) {
        // Hesaplanan tarihi al
        $tarih = $row['HedefTarih'];
        
        // Sadece önümüzdeki 30 gün içindeki (veya geçmiş) bakımları gösterelim ki liste çok dolmasın
        // (İstersen bu if kontrolünü kaldırıp hepsini gösterebilirsin)
        $limit = new DateTime();
        $limit->modify('+60 days'); 
        
        if ($tarih <= $limit) {
            $periyodik_liste[] = $row;
        }
    }
}
?>

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800"><?php echo $is_super_admin ? "Yönetim Paneli" : "Firma Paneli"; ?></h1>
        <?php if (!$is_super_admin): ?>
        <a href="makine_ekle.php" class="btn btn-primary shadow-sm"><i class="bi bi-plus-circle me-1"></i> Yeni Makine Ekle</a>
        <?php endif; ?>
    </div>

    <div class="row">
        <?php if ($is_super_admin): ?>
        <div class="col-xl-3 col-md-6 mb-4"><div class="card border-left-info shadow h-100 py-2 card-hover"><div class="card-body"><div class="row no-gutters align-items-center"><div class="col mr-2"><div class="text-xs font-weight-bold text-info text-uppercase mb-1">Şirketler</div><div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $toplam_sirket; ?></div></div><div class="col-auto"><i class="bi bi-buildings fs-2 text-gray-300"></i></div></div></div></div></div>
        <?php endif; ?>
        <div class="<?php echo $is_super_admin ? 'col-xl-3' : 'col-xl-4'; ?> col-md-6 mb-4"><div class="card border-left-primary shadow h-100 py-2 card-hover"><div class="card-body"><div class="row no-gutters align-items-center"><div class="col mr-2"><div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Makineler</div><div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $toplam_aktif_makine; ?></div></div><div class="col-auto"><i class="bi bi-hdd-rack fs-2 text-gray-300"></i></div></div></div></div></div>
        <div class="<?php echo $is_super_admin ? 'col-xl-3' : 'col-xl-4'; ?> col-md-6 mb-4"><div class="card border-left-danger shadow h-100 py-2 card-hover"><div class="card-body"><div class="row no-gutters align-items-center"><div class="col mr-2"><div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Açık Arızalar</div><div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $toplam_acik_ariza; ?></div></div><div class="col-auto"><i class="bi bi-exclamation-triangle fs-2 text-gray-300"></i></div></div></div></div></div>
        <div class="<?php echo $is_super_admin ? 'col-xl-3' : 'col-xl-4'; ?> col-md-6 mb-4"><div class="card border-left-warning shadow h-100 py-2 card-hover"><div class="card-body"><div class="row no-gutters align-items-center"><div class="col mr-2"><div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Planlı Bakımlar</div><div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $toplam_planli_bakim; ?></div></div><div class="col-auto"><i class="bi bi-calendar-check fs-2 text-gray-300"></i></div></div></div></div></div>
    </div>

    <div class="row">
        <div class="col-lg-4 mb-4">
            <div class="card shadow mb-4 h-100">
                <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Arıza Dağılımı</h6></div>
                <div class="card-body d-flex justify-content-center align-items-center">
                    <div style="height: 250px; width: 100%;"><canvas id="arizaDurumChart"></canvas></div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-4">
            <div class="card shadow mb-4 h-100">
                <div class="card-header py-3 border-left-danger">
                    <h6 class="m-0 font-weight-bold text-danger"><i class="bi bi-activity me-1"></i> Son Arıza Aktiviteleri</h6>
                </div>
                <div class="list-group list-group-flush" style="max-height: 300px; overflow-y: auto;">
                    <?php if (empty($ariza_listesi)): ?>
                        <div class="list-group-item text-center text-muted py-4">Kayıt yok.</div>
                    <?php else: ?>
                        <?php foreach ($ariza_listesi as $log): ?>
                            <a href="makine_detay.php?id=<?php echo $log['MakineID']; ?>" class="list-group-item list-group-item-action">
                                <div class="d-flex w-100 justify-content-between align-items-center">
                                    <div class="text-truncate" style="max-width: 70%;">
                                        <h6 class="mb-1 font-weight-bold text-truncate"><?php echo htmlspecialchars($log['MakineAdi']); ?></h6>
                                        <?php if($is_super_admin && !empty($log['SirketAdi'])): ?>
                                            <small class="text-muted d-block text-truncate"><i class="bi bi-building"></i> <?php echo htmlspecialchars($log['SirketAdi']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-end">
                                        <?php 
                                            $renk = ($log['Durum'] == 'Bildirildi') ? 'danger' : (($log['Durum'] == 'Giderildi') ? 'success' : 'warning text-dark');
                                            echo "<span class='badge bg-$renk mb-1' style='font-size:0.65rem'>{$log['Durum']}</span>";
                                        ?>
                                        <br><small class="text-secondary" style="font-size:0.7rem"><?php echo $log['ArizaBildirimTarihi']->format('d.m H:i'); ?></small>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-4">
            <div class="card shadow mb-4 h-100">
                <div class="card-header py-3 border-left-warning">
                    <h6 class="m-0 font-weight-bold text-warning"><i class="bi bi-alarm me-1"></i> <?php echo $liste_baslik; ?></h6>
                </div>
                <div class="list-group list-group-flush" style="max-height: 300px; overflow-y: auto;">
                    <?php if (empty($periyodik_liste)): ?>
                        <div class="list-group-item text-center text-muted py-4">Yaklaşan bakım yok.</div>
                    <?php else: ?>
                        <?php foreach ($periyodik_liste as $item): ?>
                            <a href="makine_detay.php?id=<?php echo $item['MakineID']; ?>" class="list-group-item list-group-item-action">
                                <div class="d-flex w-100 justify-content-between align-items-center">
                                    <div class="text-truncate" style="max-width: 60%;">
                                        <h6 class="mb-1 font-weight-bold text-truncate"><?php echo htmlspecialchars($item['MakineAdi']); ?></h6>
                                        <?php if($is_super_admin && !empty($item['SirketAdi'])): ?>
                                            <small class="text-muted text-truncate d-block"><i class="bi bi-building"></i> <?php echo htmlspecialchars($item['SirketAdi']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-end">
                                        <?php 
                                            $hedef = $item['HedefTarih']->format('Y-m-d');
                                            $bugun = date('Y-m-d');
                                            
                                            // Renklendirme Mantığı:
                                            // Bugün veya Geçmişse -> KIRMIZI (Gecikti)
                                            // Gelecekse -> SARI (Yaklaşıyor)
                                            if ($hedef <= $bugun) {
                                                $stil = 'text-danger fw-bold';
                                                $durum_yazi = 'GECİKTİ!';
                                            } else {
                                                $stil = 'text-warning fw-bold';
                                                $durum_yazi = 'Yaklaşıyor';
                                            }
                                        ?>
                                        <span class="<?php echo $stil; ?>" style="font-size:0.85rem"><?php echo $item['HedefTarih']->format('d.m.Y'); ?></span>
                                        <br><span class="badge bg-light text-dark border" style="font-size:0.6rem"><?php echo $durum_yazi; ?></span>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
    const ctx = document.getElementById('arizaDurumChart').getContext('2d');
    const labels = <?php echo $js_labels; ?>;
    const data = <?php echo $js_data; ?>;
    if (labels.length === 0) { document.getElementById('arizaDurumChart').parentElement.innerHTML = "<p class='text-center text-muted m-5'>Henüz veri yok.</p>"; } 
    else { new Chart(ctx, { type: 'doughnut', data: { labels: labels, datasets: [{ data: data, backgroundColor: ['#e74a3b', '#f6c23e', '#1cc88a', '#4e73df'], borderWidth: 0 }] }, options: { maintainAspectRatio: false, responsive: true, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15 } } }, cutout: '70%' } }); }
</script>
<?php include 'includes/footer.php'; ?>