<?php
include 'includes/header.php';

// Güvenlik: Sadece Admin
if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] != 'ServisAdmin') {
    header("Location: dashboard.php"); exit();
}

require_once 'includes/db_connect.php';

if (isset($_GET['makine_id']) && is_numeric($_GET['makine_id'])) {
    $makine_id = $_GET['makine_id'];
} else {
    header("Location: makineler.php"); exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $sorumlu_id = $_POST['sorumlu_id'];
    $bakim_tipi = trim($_POST['bakim_tipi']);
    $aciklama = trim($_POST['aciklama']);
    $planlanan_tarih = trim($_POST['planlanan_tarih']);
    
    // Varsayılanlar
    $durum = 'Planlandı'; 
    $tamamlanma_tarihi = NULL;
    $iscilik = 0;

    $sql = "INSERT INTO Bakimlar (MakineID, SorumluKullaniciID, BakimTipi, Aciklama, PlanlananTarih, TamamlanmaTarihi, Durum, IscilikUcreti) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $params = array($makine_id, $sorumlu_id, $bakim_tipi, $aciklama, $planlanan_tarih, $tamamlanma_tarihi, $durum, $iscilik);
    
    if (sqlsrv_query($conn, $sql, $params)) {
        header("Location: makine_detay.php?id=" . $makine_id);
        exit();
    } else {
        $error = "Hata: " . print_r(sqlsrv_errors(), true);
    }
}

// TEKNİSYENLERİ ÇEK
$kullanicilar = [];
$sirket_id = $_SESSION['sirket_id'];
$stmt_kul = sqlsrv_query($conn, "SELECT KullaniciID, AdSoyad FROM Kullanicilar WHERE Rol = 'Teknisyen' AND SirketID = ? ORDER BY AdSoyad ASC", array($sirket_id));
while ($row = sqlsrv_fetch_array($stmt_kul, SQLSRV_FETCH_ASSOC)) { $kullanicilar[] = $row; }

// Makine Bilgisi
$stmt_makine = sqlsrv_query($conn, "SELECT MakineAdi FROM Makineler WHERE MakineID = ?", array($makine_id));
$makine = sqlsrv_fetch_array($stmt_makine, SQLSRV_FETCH_ASSOC);
$makine_adi = $makine ? $makine['MakineAdi'] : 'Bilinmeyen Makine';
?>

<div class="container-fluid" style="max-width: 800px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div><h1 class="h2">Bakım Görevi Ata</h1><h5 class="text-muted">Makine: <?php echo htmlspecialchars($makine_adi); ?></h5></div>
        <a href="makine_detay.php?id=<?php echo $makine_id; ?>" class="btn btn-secondary"><i class="bi bi-arrow-left-circle me-1"></i> İptal</a>
    </div>

    <div class="card shadow-sm border-0 border-top border-4 border-primary">
        <div class="card-body p-4">
            <div class="alert alert-info d-flex align-items-center"><i class="bi bi-info-circle-fill me-2 fs-4"></i><div>Buradan sadece <strong>görev ataması</strong> yaparsınız. Malzeme ve ücret girişi teknisyen tarafından yapılacaktır.</div></div>
            <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
            
            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label fw-bold">Bakım Tipi *</label>
                        <select name="bakim_tipi" class="form-select" required>
                            <option value="Arıza Onarımı">Arıza Onarımı</option>
                            <option value="Periyodik Bakım">Periyodik Bakım</option>
                            <option value="Önleyici Bakım">Önleyici Bakım</option>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label fw-bold">Görevli Teknisyen *</label>
                        <select name="sorumlu_id" class="form-select" required>
                            <option value="">-- Teknisyen Seçin --</option>
                            <?php foreach ($kullanicilar as $kul): ?>
                                <option value="<?php echo $kul['KullaniciID']; ?>"><?php echo htmlspecialchars($kul['AdSoyad']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-12"><label class="form-label fw-bold">Planlanan Tarih *</label><input type="date" name="planlanan_tarih" class="form-control" required value="<?php echo date('Y-m-d'); ?>"></div>
                    <div class="col-12"><label class="form-label fw-bold">Açıklama / Görev Notu</label><textarea name="aciklama" class="form-control" rows="4" placeholder="Teknisyene iletilecek not..."></textarea></div>
                    <div class="col-12 text-end mt-4"><button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-calendar-check me-2"></i> Görevi Ata</button></div>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>