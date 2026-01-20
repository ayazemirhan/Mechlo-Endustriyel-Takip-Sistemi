<?php
include 'includes/header.php';

if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db_connect.php';

$is_admin = ($_SESSION['rol'] == 'ServisAdmin');
$sirket_id = $_SESSION['sirket_id'];

// 1. Depo Verileri (Sadece Admin İçin Çek)
if ($is_admin) {
    $sql_toplam_deger = "SELECT SUM(StokAdedi * BirimFiyat) as ToplamDeger FROM YedekParcalar WHERE Durum='Aktif'";
    $stmt_deger = sqlsrv_query($conn, $sql_toplam_deger);
    $row_deger = sqlsrv_fetch_array($stmt_deger, SQLSRV_FETCH_ASSOC);
    $toplam_envanter_degeri = $row_deger['ToplamDeger'] ? $row_deger['ToplamDeger'] : 0;

    $sql_kritik = "SELECT * FROM YedekParcalar WHERE StokAdedi <= KritikStok AND Durum = 'Aktif'";
    $stmt_kritik = sqlsrv_query($conn, $sql_kritik);
}

// 2. Makine Maliyet Analizi
$sql_maliyet = "SELECT 
                    M.MakineAdi, 
                    COUNT(DISTINCT B.BakimID) as BakimSayisi,
                    SUM(BP.KullanilanAdet * YP.BirimFiyat) as ToplamMaliyet
                FROM Makineler M
                LEFT JOIN Bakimlar B ON M.MakineID = B.MakineID
                LEFT JOIN BakimParcalari BP ON B.BakimID = BP.BakimID
                LEFT JOIN YedekParcalar YP ON BP.ParcaID = YP.ParcaID
                WHERE M.Durum != 'Pasif'";

if (!$is_admin) {
    $sql_maliyet .= " AND M.SirketID = $sirket_id";
}

$sql_maliyet .= " GROUP BY M.MakineAdi ORDER BY ToplamMaliyet DESC";
$stmt_maliyet = sqlsrv_query($conn, $sql_maliyet);


// 3. FATURA / SERVİS GEÇMİŞİ LİSTESİ
// Düzeltme: 'ParcaTutari' ismini burada tanımlıyoruz
$sql_faturalar = "
    SELECT 
        B.BakimID, B.TamamlanmaTarihi, B.BakimTipi, B.IscilikUcreti,
        M.MakineAdi, S.SirketAdi,
        (SELECT ISNULL(SUM(BP.KullanilanAdet * YP.BirimFiyat), 0)
         FROM BakimParcalari BP 
         JOIN YedekParcalar YP ON BP.ParcaID = YP.ParcaID 
         WHERE BP.BakimID = B.BakimID) as ParcaTutari 
    FROM Bakimlar B
    JOIN Makineler M ON B.MakineID = M.MakineID
    JOIN Sirketler S ON M.SirketID = S.SirketID
    WHERE B.Durum = 'Tamamlandı'";

if (!$is_admin) {
    $sql_faturalar .= " AND M.SirketID = $sirket_id";
}

$sql_faturalar .= " ORDER BY B.TamamlanmaTarihi DESC";
$stmt_faturalar = sqlsrv_query($conn, $sql_faturalar);
?>

<div class="container-fluid" style="max-width: 1200px;">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Raporlar ve Finans</h1>
    </div>

    <?php if ($is_admin): ?>
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm border-0 border-start border-4 border-success h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0 me-3"><i class="bi bi-cash-stack fs-1 text-success"></i></div>
                        <div>
                            <h5 class="text-muted mb-0">Toplam Depo Değeri</h5>
                            <h2 class="fw-bold text-success mb-0"><?php echo number_format($toplam_envanter_degeri, 2); ?> ₺</h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm border-0 border-start border-4 border-danger h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0 me-3"><i class="bi bi-exclamation-circle fs-1 text-danger"></i></div>
                        <div>
                            <h5 class="text-muted mb-0">Kritik Stoktaki Ürünler</h5>
                            <h2 class="fw-bold text-danger mb-0">Depoyu Kontrol Et</h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="row">
        <?php if ($is_admin): ?>
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-danger text-white py-3">
                    <h5 class="mb-0"><i class="bi bi-lightning-charge me-2"></i> Kritik Stok Listesi</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 veri-tablosu">
                            <thead><tr><th>Parça Adı</th><th>Kalan</th><th>Sınır</th><th>İşlem</th></tr></thead>
                            <tbody>
                                <?php while ($urun = sqlsrv_fetch_array($stmt_kritik, SQLSRV_FETCH_ASSOC)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($urun['ParcaAdi']); ?></td>
                                        <td><span class="badge bg-danger"><?php echo $urun['StokAdedi']; ?></span></td>
                                        <td><?php echo $urun['KritikStok']; ?></td>
                                        <td><a href="stok_guncelle.php?id=<?php echo $urun['ParcaID']; ?>" class="btn btn-sm btn-outline-danger">Ekle</a></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="<?php echo $is_admin ? 'col-lg-6' : 'col-lg-12'; ?> mb-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-primary text-white py-3">
                    <h5 class="mb-0"><i class="bi bi-graph-up-arrow me-2"></i> Makine Maliyet Analizi</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 veri-tablosu">
                            <thead><tr><th>Makine Adı</th><th>Bakım Sayısı</th><th class="text-end">Toplam Harcama</th></tr></thead>
                            <tbody>
                                <?php while ($makine = sqlsrv_fetch_array($stmt_maliyet, SQLSRV_FETCH_ASSOC)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($makine['MakineAdi']); ?></td>
                                        <td class="text-center"><span class="badge bg-secondary"><?php echo $makine['BakimSayisi']; ?></span></td>
                                        <td class="text-end fw-bold text-success"><?php echo number_format($makine['ToplamMaliyet'], 2); ?> ₺</td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-5 border-top border-4 border-dark">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 text-dark"><i class="bi bi-receipt me-2"></i> Kesilen Faturalar ve Servis Geçmişi</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle veri-tablosu">
                    <thead class="table-light">
                        <tr>
                            <th>Fatura No</th>
                            <th>Tarih</th>
                            <?php if($is_admin): ?><th>Müşteri</th><?php endif; ?>
                            <th>Makine</th>
                            <th>İşlem</th>
                            <th class="text-end">İşçilik</th>
                            <th class="text-end">Parça</th>
                            <th class="text-end">Toplam (KDV Dahil)</th>
                            <th class="text-center">Görüntüle</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($stmt_faturalar) {
                            while ($fat = sqlsrv_fetch_array($stmt_faturalar, SQLSRV_FETCH_ASSOC)) {
                                
                                // DÜZELTME: ParcaTutari (Sonunda 'i' var!)
                                $parca_tutar = isset($fat['ParcaTutari']) ? $fat['ParcaTutari'] : 0;
                                
                                $ara_toplam = $fat['IscilikUcreti'] + $parca_tutar;
                                $kdv = $ara_toplam * 0.20;
                                $genel_toplam = $ara_toplam + $kdv;
                                $fatura_no = str_pad($fat['BakimID'], 6, "0", STR_PAD_LEFT);
                        ?>
                            <tr>
                                <td><span class="badge bg-light text-dark border">#<?php echo $fatura_no; ?></span></td>
                                <td><?php echo $fat['TamamlanmaTarihi']->format('d.m.Y'); ?></td>
                                <?php if($is_admin): ?><td><strong><?php echo htmlspecialchars($fat['SirketAdi']); ?></strong></td><?php endif; ?>
                                <td><?php echo htmlspecialchars($fat['MakineAdi']); ?></td>
                                <td><?php echo htmlspecialchars($fat['BakimTipi']); ?></td>
                                <td class="text-end"><?php echo number_format($fat['IscilikUcreti'], 2); ?> ₺</td>
                                <td class="text-end"><?php echo number_format($parca_tutar, 2); ?> ₺</td>
                                <td class="text-end fw-bold text-success"><?php echo number_format($genel_toplam, 2); ?> ₺</td>
                                <td class="text-center">
                                    <a href="fatura.php?id=<?php echo $fat['BakimID']; ?>" target="_blank" class="btn btn-sm btn-dark">
                                        <i class="bi bi-file-earmark-text"></i> Fatura
                                    </a>
                                </td>
                            </tr>
                        <?php 
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<?php include 'includes/footer.php'; ?>