<?php
include 'includes/header.php';

// 1. GÜVENLİK: Giriş Yapılmış mı?
if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login.php");
    exit();
}

// 2. YETKİ: Sadece Admin
if ($_SESSION['rol'] != 'ServisAdmin') {
    header("Location: dashboard.php");
    exit();
}

require_once 'includes/db_connect.php';

$hata_mesaji = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Verileri Al ve Temizle
    // strtoupper: Kodu zorla BÜYÜK HARF yap
    $kod = strtoupper(trim($_POST['parca_kodu']));
    $ad = trim($_POST['parca_adi']);
    $stok = (int)$_POST['stok_adedi'];
    $kritik = (int)$_POST['kritik_stok'];
    $fiyat = (float)$_POST['birim_fiyat'];
    $sirket_id = $_SESSION['sirket_id'];

    // --- KONTROL 1: KOD BOŞ MU? ---
    if (empty($kod)) {
        $hata_mesaji = "Parça kodu boş bırakılamaz.";
    }
    
    // --- KONTROL 2: NEGATİF SAYI VAR MI? ---
    elseif ($stok < 0 || $kritik < 0 || $fiyat < 0) {
        $hata_mesaji = "Stok ve fiyat bilgileri negatif olamaz.";
    }

    // --- KONTROL 3: BU KOD DAHA ÖNCE KULLANILMIŞ MI? ---
    else {
        // Sadece kendi şirketimizde bu kod var mı diye bakıyoruz
        $sql_check = "SELECT COUNT(*) as Sayi FROM YedekParcalar WHERE ParcaKodu = ? AND SirketID = ?";
        $stmt_check = sqlsrv_query($conn, $sql_check, array($kod, $sirket_id));
        $row_check = sqlsrv_fetch_array($stmt_check, SQLSRV_FETCH_ASSOC);

        if ($row_check['Sayi'] > 0) {
            $hata_mesaji = "HATA: <b>$kod</b> koduna sahip bir parça deponuzda zaten mevcut!";
        }
    }
    
    // Hata yoksa Kaydet
    if (empty($hata_mesaji)) {
        $sql = "INSERT INTO YedekParcalar (ParcaKodu, ParcaAdi, StokAdedi, KritikStok, BirimFiyat, SirketID, Durum) 
                VALUES (?, ?, ?, ?, ?, ?, 'Aktif')";
        
        $params = array($kod, $ad, $stok, $kritik, $fiyat, $sirket_id);
        
        $stmt = sqlsrv_query($conn, $sql, $params);

        if ($stmt) {
            header("Location: parcalar.php");
            exit();
        } else {
            $hata_mesaji = "Veritabanı Hatası: " . print_r(sqlsrv_errors(), true);
        }
    }
}
?>

<div class="container-fluid" style="max-width: 800px;">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Yeni Stok Kartı Aç</h1>
        <a href="parcalar.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left-circle me-1"></i> Depoya Dön
        </a>
    </div>

    <div class="card shadow-sm border-0 border-top border-4 border-primary">
        <div class="card-body p-4">
            
            <?php if (!empty($hata_mesaji)): ?>
                <div class="alert alert-danger d-flex align-items-center">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-4"></i>
                    <div><?php echo $hata_mesaji; ?></div>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="row g-3">
                    
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Parça Kodu (Barkod) *</label>
                        <input type="text" name="parca_kodu" class="form-control" required placeholder="Örn: YP-001"
                               oninput="this.value = this.value.toUpperCase()">
                        <div class="form-text">Benzersiz olmalıdır.</div>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Parça Adı *</label>
                        <input type="text" name="parca_adi" class="form-control" required placeholder="Örn: 10mm Rulman">
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label">Başlangıç Stoğu</label>
                        <input type="number" name="stok_adedi" class="form-control" value="0" min="0">
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label">Kritik Stok Limiti</label>
                        <input type="number" name="kritik_stok" class="form-control" value="10" min="1">
                        <div class="form-text text-danger" style="font-size: 0.8rem;">Bu sayının altına düşünce uyarır.</div>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label">Birim Fiyat (TL)</label>
                        <div class="input-group">
                            <input type="number" step="0.01" name="birim_fiyat" class="form-control" value="0.00" min="0">
                            <span class="input-group-text">₺</span>
                        </div>
                    </div>

                    <div class="col-12 text-end mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-save me-1"></i> Parçayı Kaydet
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>