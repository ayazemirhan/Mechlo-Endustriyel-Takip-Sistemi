<?php
include 'includes/header.php';

if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db_connect.php';

// URL'den Makine ID Al
if (isset($_GET['makine_id']) && is_numeric($_GET['makine_id'])) {
    $makine_id = $_GET['makine_id'];
} else {
    header("Location: makineler.php");
    exit();
}

// ---- FORM GÖNDERİLDİĞİNDE ----
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $bildiren_id = $_SESSION['kullanici_id'];
    $ariza_tanimi = trim($_POST['ariza_tanimi']);
    
    // OTOMATİK DEĞERLER
    // Müşteri seçemez, sistem atar.
    $durum = 'Bildirildi'; 
    $bildirim_tarihi = date('Y-m-d H:i:s');
    $giderilme_tarihi = NULL; // Henüz giderilmedi

    $sql = "INSERT INTO Arizalar (MakineID, BildirenKullaniciID, ArizaTanimi, ArizaBildirimTarihi, GiderilmeTarihi, Durum) 
            VALUES (?, ?, ?, ?, ?, ?)";
    
    $params = array($makine_id, $bildiren_id, $ariza_tanimi, $bildirim_tarihi, $giderilme_tarihi, $durum);
    
    if (sqlsrv_query($conn, $sql, $params)) {
        // Başarılıysa geri dön
        header("Location: makine_detay.php?id=" . $makine_id);
        exit();
    } else {
        $error = "Hata: " . print_r(sqlsrv_errors(), true);
    }
}

// Makine Adını Çek (Görsel İçin)
$stmt_makine = sqlsrv_query($conn, "SELECT MakineAdi FROM Makineler WHERE MakineID = ?", array($makine_id));
$makine = sqlsrv_fetch_array($stmt_makine, SQLSRV_FETCH_ASSOC);
$makine_adi = $makine ? $makine['MakineAdi'] : 'Bilinmeyen Makine';
?>

<div class="container-fluid" style="max-width: 700px;">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h2 text-danger">Arıza Bildir</h1>
            <h5 class="text-muted">Makine: <?php echo htmlspecialchars($makine_adi); ?></h5>
        </div>
        <a href="makine_detay.php?id=<?php echo $makine_id; ?>" class="btn btn-secondary">
            <i class="bi bi-x-lg"></i> İptal
        </a>
    </div>

    <div class="card shadow-sm border-0 border-top border-4 border-danger">
        <div class="card-body p-4">
            
            <div class="alert alert-light border border-danger text-danger d-flex align-items-center">
                <i class="bi bi-info-circle-fill me-3 fs-4"></i>
                <div>
                    Bu form aracılığıyla oluşturduğunuz arıza kaydı, 
                    <strong>doğrudan teknik servis ekibimize</strong> iletilecektir.
                </div>
            </div>

            <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>

            <form method="POST">
                <div class="mb-4">
                    <label class="form-label fw-bold">Arıza Tanımı / Şikayetiniz</label>
                    <textarea name="ariza_tanimi" class="form-control" rows="6" required placeholder="Lütfen yaşadığınız sorunu detaylı bir şekilde açıklayınız... (Örn: Motor çok ısınıyor, garip ses geliyor vb.)"></textarea>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-danger btn-lg">
                        <i class="bi bi-send-fill me-2"></i> Bildirimi Gönder
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>