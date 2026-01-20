<?php
include 'includes/header.php';

// Güvenlik: Sadece Teknisyen Girebilir
if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] != 'Teknisyen') {
    header("Location: login.php"); exit();
}

require_once 'includes/db_connect.php';

// İş ID kontrolü
if (!isset($_GET['id'])) { header("Location: teknisyen.php"); exit(); }
$bakim_id = $_GET['id'];
$sirket_id = $_SESSION['sirket_id']; // Teknisyenin bağlı olduğu şirket

// Bakım Bilgisini Çek
$sql = "SELECT B.*, M.MakineAdi FROM Bakimlar B JOIN Makineler M ON B.MakineID = M.MakineID WHERE B.BakimID = ? AND B.SorumluKullaniciID = ?";
$stmt = sqlsrv_query($conn, $sql, array($bakim_id, $_SESSION['kullanici_id']));
$bakim = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

if (!$bakim) { die("<div class='container mt-5 alert alert-danger'>İş emri bulunamadı.</div>"); }

// GÜNCELLEME: Sadece 'Aktif' ve Stoğu olan parçaları çek
$parcalar = [];
$sql_parca = "SELECT * FROM YedekParcalar WHERE StokAdedi > 0 AND Durum = 'Aktif' AND SirketID = ? ORDER BY ParcaAdi ASC";
$stmt_parca = sqlsrv_query($conn, $sql_parca, array($sirket_id));
while ($row = sqlsrv_fetch_array($stmt_parca, SQLSRV_FETCH_ASSOC)) { $parcalar[] = $row; }

// --- FORMU KAYDETME İŞLEMİ ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $yapilan_islem = $_POST['yapilan_islem'];
    $iscilik = (float)$_POST['iscilik'];
    
    // 1. Bakımı Güncelle
    $yeni_aciklama = $bakim['Aciklama'] . " | RAPOR: " . $yapilan_islem;
    $sql_update = "UPDATE Bakimlar SET Durum = 'Tamamlandı', TamamlanmaTarihi = GETDATE(), Aciklama = ?, IscilikUcreti = ? WHERE BakimID = ?";
    sqlsrv_query($conn, $sql_update, array($yeni_aciklama, $iscilik, $bakim_id));

    // 2. Parça Kullanımı
    if (!empty($_POST['parcalar']) && is_array($_POST['parcalar'])) {
        foreach ($_POST['parcalar'] as $parca_id => $adet) {
            if ($adet > 0) {
                // Kayıt
                $sql_pk = "INSERT INTO BakimParcalari (BakimID, ParcaID, KullanilanAdet) VALUES (?, ?, ?)";
                sqlsrv_query($conn, $sql_pk, array($bakim_id, $parca_id, $adet));
                
                // Stok Düş
                $sql_stok = "UPDATE YedekParcalar SET StokAdedi = StokAdedi - ? WHERE ParcaID = ?";
                sqlsrv_query($conn, $sql_stok, array($adet, $parca_id));
            }
        }
    }
    
    echo "<script>alert('İş başarıyla tamamlandı!'); window.location.href='teknisyen.php';</script>";
}
?>

<div class="container mt-4" style="max-width: 800px;">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 text-gray-800">İş Emri Tamamlama</h1>
        <a href="teknisyen.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Listeye Dön</a>
    </div>

    <div class="card shadow border-0 border-top border-4 border-success">
        <div class="card-body p-4">
            
            <div class="alert alert-light border mb-4">
                <strong>Makine:</strong> <?php echo htmlspecialchars($bakim['MakineAdi']); ?><br>
                <strong>Görev:</strong> <?php echo htmlspecialchars($bakim['BakimTipi']); ?>
            </div>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-bold">Yapılan İşlem Açıklaması *</label>
                    <textarea name="yapilan_islem" class="form-control" rows="3" required placeholder="Ne yapıldı?"></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold text-success">İşçilik Bedeli (TL)</label>
                    <input type="number" name="iscilik" class="form-control" value="0" step="0.01">
                </div>

                <hr class="my-4">
                <h5 class="text-primary mb-3"><i class="bi bi-box-seam"></i> Kullanılan Malzemeler</h5>
                
                <?php if (empty($parcalar)): ?>
                    <div class="alert alert-warning">Kullanılabilir parça yok.</div>
                <?php else: ?>
                    <div class="table-responsive border rounded" style="max-height: 300px; overflow-y: auto;">
                        <table class="table table-sm table-hover mb-0 align-middle">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th class="ps-3">Parça Adı</th>
                                    <th class="text-center">Stok</th>
                                    <th width="120">Kullanılan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($parcalar as $parca): ?>
                                    <tr>
                                        <td class="ps-3">
                                            <?php echo htmlspecialchars($parca['ParcaAdi']); ?>
                                            <small class="text-muted d-block"><?php echo $parca['ParcaKodu']; ?></small>
                                        </td>
                                        <td class="text-center"><span class="badge bg-secondary"><?php echo $parca['StokAdedi']; ?></span></td>
                                        <td>
                                            <input type="number" name="parcalar[<?php echo $parca['ParcaID']; ?>]" class="form-control form-control-sm" min="0" max="<?php echo $parca['StokAdedi']; ?>" placeholder="0">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-success btn-lg shadow">
                        <i class="bi bi-check-circle-fill me-2"></i> İşi Tamamla ve Kaydet
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>