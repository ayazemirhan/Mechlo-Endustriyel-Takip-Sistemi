<?php
include 'includes/header.php';

// 1. GÜVENLİK KONTROLÜ
if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login.php");
    exit();
}

// 2. YETKİ KONTROLÜ: Adminler Makine Ekleyemez!
if ($_SESSION['rol'] == 'ServisAdmin') {
    header("Location: makineler.php");
    exit();
}

require_once 'includes/db_connect.php';

$hata_mesaji = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Verileri Al ve Temizle
    // strtoupper: Makine kodunu zorla büyük harf yap (örn: cnc-01 -> CNC-01)
    $makine_kodu = strtoupper(trim($_POST['makine_kodu'])); 
    $makine_adi = trim($_POST['makine_adi']);
    $model = trim($_POST['model']);
    $lokasyon = trim($_POST['lokasyon']);
    $durum = trim($_POST['durum']);
    
    $bakim_periyodu = (int)$_POST['bakim_periyodu'];
    $bakim_birim = $_POST['bakim_birim'];
    $son_bakim = !empty($_POST['son_bakim']) ? $_POST['son_bakim'] : date('Y-m-d');
    $sirket_id = $_SESSION['sirket_id'];

    // --- 1. KONTROL: MAKİNE KODU DOLU MU? ---
    if (empty($makine_kodu)) {
        $hata_mesaji = "Makine kodu boş olamaz.";
    }
    // --- 2. KONTROL: AYNI KODDAN BAŞKA VAR MI? ---
    else {
        $sql_check = "SELECT COUNT(*) as Sayi FROM Makineler WHERE MakineKodu = ? AND SirketID = ?";
        $stmt_check = sqlsrv_query($conn, $sql_check, array($makine_kodu, $sirket_id));
        $row_check = sqlsrv_fetch_array($stmt_check, SQLSRV_FETCH_ASSOC);

        if ($row_check['Sayi'] > 0) {
            $hata_mesaji = "HATA: <b>$makine_kodu</b> koduna sahip bir makine zaten var! Lütfen başka bir kod giriniz.";
        }
    }

    // --- 3. KONTROL: BAKIM PERİYODU MANTIKLI MI? ---
    if ($bakim_periyodu < 1) {
        $hata_mesaji = "Bakım sıklığı en az 1 olmalıdır.";
    }

    // Resim Yükleme (Hata yoksa devam et)
    $resim_adi = NULL; 
    if (empty($hata_mesaji) && isset($_FILES['makine_resmi']) && $_FILES['makine_resmi']['error'] == 0) {
        $izin_verilenler = ['jpg', 'jpeg', 'png', 'webp'];
        $dosya_adi = $_FILES['makine_resmi']['name'];
        $gecici_yol = $_FILES['makine_resmi']['tmp_name'];
        $uzanti = strtolower(pathinfo($dosya_adi, PATHINFO_EXTENSION));

        if (in_array($uzanti, $izin_verilenler)) {
            $yeni_ad = uniqid() . "." . $uzanti;
            $hedef_yol = "img/" . $yeni_ad;
            if (!file_exists('img')) { mkdir('img', 0777, true); }
            if (move_uploaded_file($gecici_yol, $hedef_yol)) {
                $resim_adi = $yeni_ad;
            }
        }
    }

    // --- KAYIT İŞLEMİ ---
    if (empty($hata_mesaji)) {
        $sql = "INSERT INTO Makineler (MakineKodu, MakineAdi, Model, Lokasyon, Durum, Resim, SirketID, BakimPeriyodu, BakimPeriyotBirim, SonBakimTarihi) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = array($makine_kodu, $makine_adi, $model, $lokasyon, $durum, $resim_adi, $sirket_id, $bakim_periyodu, $bakim_birim, $son_bakim);
        
        $stmt = sqlsrv_query($conn, $sql, $params);

        if ($stmt) {
            header("Location: makineler.php");
            exit();
        } else {
            $hata_mesaji = "Veritabanı hatası: " . print_r(sqlsrv_errors(), true);
        }
    }
}
?>

<div class="container-fluid" style="max-width: 900px;">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Yeni Makine Ekle</h1>
        <a href="makineler.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left-circle me-1"></i> Listeye Geri Dön
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            
            <?php if (!empty($hata_mesaji)) echo "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle-fill me-2'></i>{$hata_mesaji}</div>"; ?>
            
            <form action="makine_ekle.php" method="POST" enctype="multipart/form-data">
                <div class="row g-3">
                    
                    <div class="col-md-8">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Makine Kodu *</label>
                                <input type="text" class="form-control" name="makine_kodu" required placeholder="Örn: CNC-01" 
                                       oninput="this.value = this.value.toUpperCase()">
                                <div class="form-text">Benzersiz olmalıdır.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Makine Adı *</label>
                                <input type="text" class="form-control" name="makine_adi" required placeholder="Örn: 3 Eksen Torna">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Model (Yıl / Seri No)</label>
                                <input type="text" class="form-control" name="model" placeholder="Örn: 2023 / S-Series">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Lokasyon</label>
                                <input type="text" class="form-control" name="lokasyon" placeholder="Örn: A Blok">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Durum *</label>
                                <select class="form-select" name="durum" required>
                                    <option value="Aktif" selected>Aktif</option>
                                    <option value="Pasif">Pasif</option>
                                    <option value="Bakımda">Bakımda</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card bg-light border-0 h-100 d-flex align-items-center justify-content-center p-3">
                            <div class="text-center">
                                <i class="bi bi-camera fs-1 text-secondary mb-2"></i>
                                <label class="form-label d-block fw-bold">Makine Fotoğrafı</label>
                                <input type="file" class="form-control form-control-sm" name="makine_resmi" accept="image/*">
                                <div class="form-text mt-2 small">JPG, PNG veya WEBP</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 mt-4">
                        <div class="card bg-light border-0 p-3">
                            <h6 class="text-primary fw-bold mb-3">
                                <i class="bi bi-arrow-repeat"></i> Periyodik Bakım Planlaması
                            </h6>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Bakım Sıklığı (Sayı)</label>
                                    <input type="number" class="form-control" name="bakim_periyodu" value="1" min="1" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Birim</label>
                                    <select class="form-select" name="bakim_birim">
                                        <option value="Ay">Ayda Bir</option>
                                        <option value="Gun">Günde Bir</option>
                                        <option value="Yil">Yılda Bir</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">En Son Yapılan Bakım</label>
                                    <input type="date" class="form-control" name="son_bakim" value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 text-end mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-check-circle me-1"></i> Kaydet
                        </button>
                    </div>

                </div> 
            </form>
        </div> 
    </div> 
</div> 

<?php include 'includes/footer.php'; ?>