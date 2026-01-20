<?php
include 'includes/header.php';

if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db_connect.php';

// URL'den ID'yi al
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $makine_id = $_GET['id'];
} else {
    header("Location: makineler.php");
    exit();
}

$hata_mesaji = "";

// ---- 1. FORM GÖNDERİLDİ Mİ? (GÜNCELLEME İŞLEMİ) ----
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $makine_kodu = trim($_POST['makine_kodu']);
    $makine_adi = trim($_POST['makine_adi']);
    $model = trim($_POST['model']);
    $lokasyon = trim($_POST['lokasyon']);
    $durum = trim($_POST['durum']);
    
    // Resim Güncelleme Mantığı
    $resim_sql_kismi = ""; 
    $params = array($makine_kodu, $makine_adi, $model, $lokasyon, $durum);

    // Eğer yeni bir resim seçildiyse
    if (isset($_FILES['makine_resmi']) && $_FILES['makine_resmi']['error'] == 0) {
        $izin_verilenler = ['jpg', 'jpeg', 'png', 'webp'];
        $dosya_adi = $_FILES['makine_resmi']['name'];
        $gecici_yol = $_FILES['makine_resmi']['tmp_name'];
        $uzanti = strtolower(pathinfo($dosya_adi, PATHINFO_EXTENSION));

        if (in_array($uzanti, $izin_verilenler)) {
            $yeni_ad = uniqid() . "." . $uzanti;
            $hedef_yol = "img/" . $yeni_ad;

            if (move_uploaded_file($gecici_yol, $hedef_yol)) {
                // Resim başarıyla yüklendi, SQL'e ekle
                $resim_sql_kismi = ", Resim = ?";
                $params[] = $yeni_ad; // Parametre listesine ekle
            }
        }
    }

    // ID'yi en sona ekle (WHERE şartı için)
    $params[] = $makine_id;

    $sql = "UPDATE Makineler SET MakineKodu = ?, MakineAdi = ?, Model = ?, Lokasyon = ?, Durum = ? $resim_sql_kismi WHERE MakineID = ?";
    
    $stmt = sqlsrv_query($conn, $sql, $params);

    if ($stmt) {
        header("Location: makine_detay.php?id=" . $makine_id);
        exit();
    } else {
        $hata_mesaji = "Güncelleme hatası: " . print_r(sqlsrv_errors(), true);
    }
}

// ---- 2. MEVCUT BİLGİLERİ ÇEKME ----
$sql_cek = "SELECT * FROM Makineler WHERE MakineID = ?";
$stmt_cek = sqlsrv_query($conn, $sql_cek, array($makine_id));
$makine = sqlsrv_fetch_array($stmt_cek, SQLSRV_FETCH_ASSOC);

if (!$makine) {
    die("Makine bulunamadı.");
}

// Mevcut resim var mı?
$mevcut_resim = "img/no-image.png";
if (!empty($makine['Resim']) && file_exists("img/" . $makine['Resim'])) {
    $mevcut_resim = "img/" . $makine['Resim'];
}
?>

<div class="container-fluid" style="max-width: 900px;">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Makine Düzenle</h1>
        <a href="makine_detay.php?id=<?php echo $makine_id; ?>" class="btn btn-secondary">
            <i class="bi bi-arrow-left-circle me-1"></i> İptal ve Dön
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">

            <?php if (!empty($hata_mesaji)) echo "<div class='alert alert-danger'>{$hata_mesaji}</div>"; ?>

            <form action="makine_duzenle.php?id=<?php echo $makine_id; ?>" method="POST" enctype="multipart/form-data">
                
                <div class="row g-4">
                    
                    <div class="col-md-8">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Makine Kodu</label>
                                <input type="text" class="form-control" name="makine_kodu" value="<?php echo htmlspecialchars($makine['MakineKodu']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Makine Adı</label>
                                <input type="text" class="form-control" name="makine_adi" value="<?php echo htmlspecialchars($makine['MakineAdi']); ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Model</label>
                                <input type="text" class="form-control" name="model" value="<?php echo htmlspecialchars($makine['Model']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Lokasyon</label>
                                <input type="text" class="form-control" name="lokasyon" value="<?php echo htmlspecialchars($makine['Lokasyon']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Durum</label>
                                <select class="form-select" name="durum" required>
                                    <option value="Aktif" <?php if($makine['Durum'] == 'Aktif') echo 'selected'; ?>>Aktif</option>
                                    <option value="Pasif" <?php if($makine['Durum'] == 'Pasif') echo 'selected'; ?>>Pasif</option>
                                    <option value="Bakımda" <?php if($makine['Durum'] == 'Bakımda') echo 'selected'; ?>>Bakımda</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 text-center">
                        <label class="form-label fw-bold mb-3">Makine Fotoğrafı</label>
                        
                        <div class="mb-3">
                            <img src="<?php echo $mevcut_resim; ?>" class="img-thumbnail" style="max-height: 200px;">
                        </div>
                        
                        <div class="input-group input-group-sm">
                            <input type="file" class="form-control" name="makine_resmi" accept="image/*">
                        </div>
                        <div class="form-text">Değiştirmek isterseniz yeni resim seçin.</div>
                    </div>

                    <div class="col-12 text-end mt-4 border-top pt-3">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-check-circle me-1"></i> Değişiklikleri Kaydet
                        </button>
                    </div>

                </div> 
            </form>

        </div> 
    </div> 
</div> 

<?php include 'includes/footer.php'; ?>