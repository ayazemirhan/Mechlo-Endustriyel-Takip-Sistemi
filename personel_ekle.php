<?php
include 'includes/header.php';

if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] != 'ServisAdmin') {
    header("Location: dashboard.php");
    exit();
}

require_once 'includes/db_connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ad_soyad = trim($_POST['ad_soyad']);
    $kadi = trim($_POST['kullanici_adi']);
    $sifre = $_POST['sifre'];
    
    // Adminin kendi şirketine eklenir
    $sirket_id = $_SESSION['sirket_id'];
    $rol = 'Teknisyen'; // Sabit Rol
    $hashed_pass = password_hash($sifre, PASSWORD_DEFAULT);

    $sql = "INSERT INTO Kullanicilar (SirketID, AdSoyad, KullaniciAdi, Sifre, Rol) VALUES (?, ?, ?, ?, ?)";
    $params = array($sirket_id, $ad_soyad, $kadi, $hashed_pass, $rol);
    
    if (sqlsrv_query($conn, $sql, $params)) {
        header("Location: personeller.php");
        exit();
    } else {
        $error = "Hata: Kullanıcı adı kullanılıyor olabilir.";
    }
}
?>

<div class="container-fluid" style="max-width: 600px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Yeni Teknisyen Ekle</h1>
        <a href="personeller.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Geri</a>
    </div>

    <div class="card shadow-sm border-0 border-top border-4 border-info">
        <div class="card-body p-4">
            <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
            
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Ad Soyad</label>
                    <input type="text" name="ad_soyad" class="form-control" required placeholder="Örn: Mehmet Usta">
                </div>
                <div class="mb-3">
                    <label class="form-label">Kullanıcı Adı (Giriş İçin)</label>
                    <input type="text" name="kullanici_adi" class="form-control" required>
                </div>
                <div class="mb-4">
                    <label class="form-label">Şifre</label>
                    <input type="text" name="sifre" class="form-control" required value="123456">
                </div>
                
                <div class="d-grid">
                    <button type="submit" class="btn btn-info text-white btn-lg">
                        <i class="bi bi-save me-2"></i> Personeli Kaydet
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>