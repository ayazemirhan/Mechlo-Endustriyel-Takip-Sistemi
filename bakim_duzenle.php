<?php
include 'includes/header.php';

if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db_connect.php';

// URL Kontrolü
if (isset($_GET['id']) && is_numeric($_GET['id']) && isset($_GET['makine_id'])) {
    $bakim_id = $_GET['id'];
    $makine_id = $_GET['makine_id'];
} else {
    header("Location: makineler.php");
    exit();
}

// ---- 1. GÜNCELLEME İŞLEMİ ----
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $sorumlu_id = $_POST['sorumlu_id'];
    $bakim_tipi = trim($_POST['bakim_tipi']);
    $aciklama = trim($_POST['aciklama']);
    $planlanan_tarih = trim($_POST['planlanan_tarih']);
    $durum = trim($_POST['durum']);
    
    // Eğer durum 'Tamamlandı' ise bugünün tarihini at, değilse NULL yap
    // (veya mevcut tamamlanma tarihini korumak istersen mantığı değiştirebilirsin, 
    // şimdilik basitçe 'Tamamlandı' dendiği an bitmiş sayıyoruz)
    $tamamlanma_tarihi = ($durum == 'Tamamlandı') ? date('Y-m-d') : NULL;

    $sql = "UPDATE Bakimlar SET 
                SorumluKullaniciID = ?, 
                BakimTipi = ?, 
                Aciklama = ?, 
                PlanlananTarih = ?, 
                TamamlanmaTarihi = ?, 
                Durum = ?
            WHERE BakimID = ?";
    
    $params = array($sorumlu_id, $bakim_tipi, $aciklama, $planlanan_tarih, $tamamlanma_tarihi, $durum, $bakim_id);
    
    if (sqlsrv_query($conn, $sql, $params)) {
        header("Location: makine_detay.php?id=" . $makine_id);
        exit();
    } else {
        $error = "Hata: " . print_r(sqlsrv_errors(), true);
    }
}

// ---- 2. MEVCUT VERİLERİ ÇEKME ----
// Bakım Bilgisi
$stmt_bakim = sqlsrv_query($conn, "SELECT * FROM Bakimlar WHERE BakimID = ?", array($bakim_id));
$bakim = sqlsrv_fetch_array($stmt_bakim, SQLSRV_FETCH_ASSOC);

if (!$bakim) { die("Bakım kaydı bulunamadı."); }

// Kullanıcılar (Dropdown için)
$kullanicilar = [];
$stmt_kul = sqlsrv_query($conn, "SELECT KullaniciID, AdSoyad FROM Kullanicilar ORDER BY AdSoyad ASC");
while ($row = sqlsrv_fetch_array($stmt_kul, SQLSRV_FETCH_ASSOC)) { $kullanicilar[] = $row; }

// Makine Adı
$stmt_makine = sqlsrv_query($conn, "SELECT MakineAdi FROM Makineler WHERE MakineID = ?", array($makine_id));
$makine = sqlsrv_fetch_array($stmt_makine, SQLSRV_FETCH_ASSOC);
$makine_adi = $makine ? $makine['MakineAdi'] : 'Bilinmeyen Makine';
?>

<div class="container-fluid" style="max-width: 800px;">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h2">Bakım Kaydını Düzenle</h1>
            <h5 class="text-muted">Makine: <?php echo htmlspecialchars($makine_adi); ?></h5>
        </div>
        <a href="makine_detay.php?id=<?php echo $makine_id; ?>" class="btn btn-secondary">
            <i class="bi bi-arrow-left-circle me-1"></i> İptal
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            
            <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>

            <form method="POST">
                <div class="row g-3">
                    
                    <div class="col-md-6">
                        <label class="form-label">Bakım Tipi</label>
                        <select name="bakim_tipi" class="form-select" required>
                            <option value="Periyodik Bakım" <?php if($bakim['BakimTipi'] == 'Periyodik Bakım') echo 'selected'; ?>>Periyodik Bakım</option>
                            <option value="Arıza Onarımı" <?php if($bakim['BakimTipi'] == 'Arıza Onarımı') echo 'selected'; ?>>Arıza Onarımı</option>
                            <option value="Önleyici Bakım" <?php if($bakim['BakimTipi'] == 'Önleyici Bakım') echo 'selected'; ?>>Önleyici Bakım</option>
                            <option value="Genel Kontrol" <?php if($bakim['BakimTipi'] == 'Genel Kontrol') echo 'selected'; ?>>Genel Kontrol</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Sorumlu Personel</label>
                        <select name="sorumlu_id" class="form-select" required>
                            <option value="">-- Personel Seçin --</option>
                            <?php foreach ($kullanicilar as $kul): ?>
                                <option value="<?php echo $kul['KullaniciID']; ?>" <?php if($bakim['SorumluKullaniciID'] == $kul['KullaniciID']) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($kul['AdSoyad']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Planlanan Tarih</label>
                        <input type="date" name="planlanan_tarih" class="form-control" required value="<?php echo $bakim['PlanlananTarih']->format('Y-m-d'); ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Durum</label>
                        <select name="durum" class="form-select" required>
                            <option value="Planlandı" <?php if($bakim['Durum'] == 'Planlandı') echo 'selected'; ?>>Planlandı</option>
                            <option value="Devam Ediyor" <?php if($bakim['Durum'] == 'Devam Ediyor') echo 'selected'; ?>>Devam Ediyor</option>
                            <option value="Tamamlandı" <?php if($bakim['Durum'] == 'Tamamlandı') echo 'selected'; ?>>Tamamlandı</option>
                            <option value="İptal Edildi" <?php if($bakim['Durum'] == 'İptal Edildi') echo 'selected'; ?>>İptal Edildi</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Açıklama / Notlar</label>
                        <textarea name="aciklama" class="form-control" rows="4"><?php echo htmlspecialchars($bakim['Aciklama']); ?></textarea>
                    </div>

                    <div class="col-12 text-end mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-save me-1"></i> Güncelle
                        </button>
                    </div>

                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>