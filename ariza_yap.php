<?php
include 'includes/header.php';

// Güvenlik: Sadece Teknisyen
if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] != 'Teknisyen') {
    header("Location: login.php"); exit();
}

require_once 'includes/db_connect.php';

// ID Kontrolü
if (!isset($_GET['id'])) { header("Location: teknisyen.php"); exit(); }
$ariza_id = $_GET['id'];
$teknisyen_id = $_SESSION['kullanici_id'];

// 1. Arıza Bilgisini Çek (Hala geçerli mi?)
$sql = "SELECT A.*, M.MakineAdi, M.MakineID FROM Arizalar A 
        JOIN Makineler M ON A.MakineID = M.MakineID 
        WHERE A.ArizaID = ? AND A.TamirciID = ?";
$stmt = sqlsrv_query($conn, $sql, array($ariza_id, $teknisyen_id));

if ($stmt === false) { die(print_r(sqlsrv_errors(), true)); }

$ariza = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

if (!$ariza) { 
    // Belki de zaten tamamlandı, listeye dön
    echo "<script>window.location.href='teknisyen.php';</script>";
    exit();
}

// 2. Parçaları Çek
$parcalar = [];
$sirket_id = $_SESSION['sirket_id'];
$stmt_parca = sqlsrv_query($conn, "SELECT * FROM YedekParcalar WHERE StokAdedi > 0 AND Durum = 'Aktif' AND SirketID = ?", array($sirket_id));
while ($row = sqlsrv_fetch_array($stmt_parca, SQLSRV_FETCH_ASSOC)) { $parcalar[] = $row; }


// --- KAYIT İŞLEMİ ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $yapilan_islem = $_POST['yapilan_islem'];
    $iscilik = (float)$_POST['iscilik'];
    
    // -----------------------------------------------------------------------
    // ADIM A: OTOMATİK BAKIM KAYDI (FATURA) OLUŞTUR
    // -----------------------------------------------------------------------
    $aciklama_tam = "Arıza Kaydı #$ariza_id Onarımı: " . $yapilan_islem;
    
    $sql_bakim = "INSERT INTO Bakimlar (MakineID, SorumluKullaniciID, BakimTipi, Aciklama, PlanlananTarih, TamamlanmaTarihi, Durum, IscilikUcreti) 
                  VALUES (?, ?, 'Arıza Onarımı', ?, GETDATE(), GETDATE(), 'Tamamlandı', ?); 
                  SELECT SCOPE_IDENTITY()";
    
    $stmt_bakim = sqlsrv_query($conn, $sql_bakim, array($ariza['MakineID'], $teknisyen_id, $aciklama_tam, $iscilik));
    
    if ($stmt_bakim) {
        sqlsrv_next_result($stmt_bakim);
        sqlsrv_fetch($stmt_bakim);
        $yeni_bakim_id = sqlsrv_get_field($stmt_bakim, 0); // Fatura ID'sini aldık
        
        // *** KRİTİK DÜZELTME BURASI ***
        // İlk sorguyu serbest bırakıyoruz ki ikinci sorgu çalışabilsin
        sqlsrv_free_stmt($stmt_bakim); 
        // ******************************

        // -----------------------------------------------------------------------
        // ADIM B: ARIZA DURUMUNU GÜNCELLE ('Giderildi' Yap)
        // -----------------------------------------------------------------------
        $sql_ariza_kapat = "UPDATE Arizalar SET Durum = 'Giderildi', ArizaBitisTarihi = GETDATE() WHERE ArizaID = ?";
        $stmt_update = sqlsrv_query($conn, $sql_ariza_kapat, array($ariza_id));

        if ($stmt_update === false) {
            die("Arıza güncelleme hatası: " . print_r(sqlsrv_errors(), true));
        }
        // İkinci sorguyu da serbest bırak
        sqlsrv_free_stmt($stmt_update);

        // -----------------------------------------------------------------------
        // ADIM C: PARÇALARI BAKIM KAYDINA EKLE VE STOKTAN DÜŞ
        // -----------------------------------------------------------------------
        if (!empty($_POST['parcalar']) && is_array($_POST['parcalar'])) {
            foreach ($_POST['parcalar'] as $parca_id => $adet) {
                if ($adet > 0) {
                    // Kayıt
                    $sql_pk = "INSERT INTO BakimParcalari (BakimID, ParcaID, KullanilanAdet) VALUES (?, ?, ?)";
                    sqlsrv_query($conn, $sql_pk, array($yeni_bakim_id, $parca_id, $adet));
                    
                    // Stok Düş
                    $sql_stok = "UPDATE YedekParcalar SET StokAdedi = StokAdedi - ? WHERE ParcaID = ?";
                    sqlsrv_query($conn, $sql_stok, array($adet, $parca_id));
                }
            }
        }
        
        // İşlem Bitti
        echo "<script>alert('Arıza başarıyla giderildi ve sistem güncellendi!'); window.location.href='teknisyen.php';</script>";
        exit();

    } else {
        die("Bakım kaydı oluşturulamadı: " . print_r(sqlsrv_errors(), true));
    }
}
?>

<div class="container mt-4" style="max-width: 800px;">
    <div class="card shadow border-0 border-top border-4 border-danger">
        <div class="card-body p-4">
            <h4 class="card-title mb-3 text-danger"><i class="bi bi-tools"></i> Arıza Onarımını Tamamla</h4>
            
            <div class="alert alert-light border">
                <strong>Makine:</strong> <?php echo htmlspecialchars($ariza['MakineAdi']); ?><br>
                <strong>Sorun:</strong> <?php echo htmlspecialchars($ariza['ArizaTanimi']); ?>
            </div>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-bold">Yapılan İşlem / Tamir Raporu *</label>
                    <textarea name="yapilan_islem" class="form-control" rows="3" required placeholder="Nasıl çözdünüz? (Örn: Sensör değiştirildi, kablolar yenilendi)"></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold text-success">İşçilik Bedeli (TL)</label>
                    <div class="input-group">
                        <input type="number" name="iscilik" class="form-control" value="0" step="0.01">
                        <span class="input-group-text">₺</span>
                    </div>
                </div>

                <hr>
                <h6 class="text-primary mb-3">Kullanılan Parçalar</h6>
                <?php if (empty($parcalar)): ?>
                    <p class="text-muted small border p-2 rounded bg-light">Kullanılabilir yedek parça bulunamadı.</p>
                <?php else: ?>
                    <div class="table-responsive border rounded" style="max-height: 250px; overflow-y: auto;">
                        <table class="table table-sm table-hover mb-0 align-middle">
                            <thead class="table-light sticky-top">
                                <tr><th class="ps-3">Parça Adı</th><th class="text-center">Stok</th><th width="100">Kullanılan</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($parcalar as $parca): ?>
                                    <tr>
                                        <td class="ps-3">
                                            <?php echo htmlspecialchars($parca['ParcaAdi']); ?>
                                            <small class="d-block text-muted"><?php echo $parca['ParcaKodu']; ?></small>
                                        </td>
                                        <td class="text-center"><span class="badge bg-secondary"><?php echo $parca['StokAdedi']; ?></span></td>
                                        <td><input type="number" name="parcalar[<?php echo $parca['ParcaID']; ?>]" class="form-control form-control-sm" min="0" max="<?php echo $parca['StokAdedi']; ?>" placeholder="0"></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="form-text mt-1 small">* Parça kullandıysanız adedini giriniz.</div>
                <?php endif; ?>

                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-danger btn-lg text-white shadow">
                        <i class="bi bi-check-circle-fill me-2"></i> Onarımı Bitir ve Faturayı Kes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>