<?php
// Oturum ve Header işlemleri
include 'includes/header.php';

// 1. GÜVENLİK KONTROLÜ: Giriş Yapılmış mı?
if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login.php");
    exit();
}

// 2. YETKİ KONTROLÜ: Sadece Servis Admini Girebilir!
// Müşterilerin depo stoklarını görmemesi gerekir.
if ($_SESSION['rol'] != 'ServisAdmin') {
    header("Location: dashboard.php");
    exit();
}

require_once 'includes/db_connect.php';

// Oturumdaki Şirket ID'sini al (Sadece kendi şirketimizin stoğunu görelim)
$sirket_id = $_SESSION['sirket_id'];
?>

<div class="container-fluid" style="max-width: 1200px;">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2 text-gray-800">Yedek Parça Stoğu</h1>
        
        <div>
            <a href="parcalar_arsiv.php" class="btn btn-outline-secondary me-2">
                <i class="bi bi-archive me-1"></i> Silinenler
            </a>
            
            <a href="parca_ekle.php" class="btn btn-primary shadow-sm">
                <i class="bi bi-box-seam me-1"></i> Yeni Parça Tanımla
            </a>
        </div>
    </div>

    <div class="card shadow-sm border-0 border-top border-4 border-primary">
        <div class="card-body">
            <div class="table-responsive">
                
                <table class="table table-hover align-middle veri-tablosu">
                    <thead class="table-light">
                        <tr>
                            <th>Parça Kodu</th>
                            <th>Parça Adı</th>
                            <th class="text-center">Stok Durumu</th>
                            <th class="text-end">Birim Fiyat</th>
                            <th class="text-end">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // SADECE 'AKTİF' VE 'BİZİM ŞİRKETİN' PARÇALARINI GETİR
                        $sql = "SELECT * FROM YedekParcalar WHERE Durum = 'Aktif' AND SirketID = ? ORDER BY ParcaAdi ASC";
                        $stmt = sqlsrv_query($conn, $sql, array($sirket_id));

                        if ($stmt === false) { die(print_r(sqlsrv_errors(), true)); }

                        if (sqlsrv_has_rows($stmt)) {
                            while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
                                
                                // Stok Durumu Renklendirme Mantığı
                                $stok = $row['StokAdedi'];
                                $kritik = $row['KritikStok'];
                                $stok_badge = '';

                                if ($stok <= 0) {
                                    $stok_badge = "<span class='badge bg-danger'>TÜKENDİ ($stok)</span>";
                                } elseif ($stok <= $kritik) {
                                    $stok_badge = "<span class='badge bg-warning text-dark'>KRİTİK ($stok)</span>";
                                } else {
                                    $stok_badge = "<span class='badge bg-success'>$stok Adet</span>";
                                }

                                echo "<tr>";
                                
                                // Parça Kodu
                                echo "<td><span class='badge bg-light text-dark border'>" . htmlspecialchars($row['ParcaKodu']) . "</span></td>";
                                
                                // Parça Adı
                                echo "<td><strong>" . htmlspecialchars($row['ParcaAdi']) . "</strong></td>";
                                
                                // Stok Durumu
                                echo "<td class='text-center'>{$stok_badge}</td>";
                                
                                // Fiyat
                                echo "<td class='text-end fw-bold text-primary'>" . number_format($row['BirimFiyat'], 2) . " ₺</td>";
                                
                                // İşlemler (Stok Güncelle & Sil)
                                echo "<td class='text-end'>
                                        <a href='stok_guncelle.php?id=" . $row['ParcaID'] . "' class='btn btn-sm btn-outline-primary me-1' title='Stok Ekle/Çıkar'>
                                            <i class='bi bi-arrow-left-right'></i> Stok
                                        </a>
                                        <a href='parca_sil.php?id=" . $row['ParcaID'] . "' class='btn btn-sm btn-outline-danger btn-sil' title='Sil'>
                                            <i class='bi bi-trash'></i>
                                        </a>
                                      </td>";
                                echo "</tr>";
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