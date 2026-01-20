<?php
// Oturumu başlat
session_start();

// Eğer kullanıcı zaten giriş yapmışsa, rolüne göre yönlendir
if (isset($_SESSION['kullanici_id'])) {
    if ($_SESSION['rol'] == 'Teknisyen') {
        header("Location: teknisyen.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}

$hata_mesaji = "";

// Form gönderildiyse (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require_once 'includes/db_connect.php';
    include_once 'includes/functions.php'; // Log tutmak için
    
    $kullanici_adi = $_POST['kullanici_adi'];
    $sifre = $_POST['sifre'];

    // Kullanıcıyı ve Şirket Adını veritabanından çekiyoruz
    $sql = "SELECT K.KullaniciID, K.SirketID, K.Sifre, K.AdSoyad, K.Rol, K.Resim, S.SirketAdi 
            FROM Kullanicilar K
            JOIN Sirketler S ON K.SirketID = S.SirketID
            WHERE K.KullaniciAdi = ?";
            
    $params = array($kullanici_adi);
    $stmt = sqlsrv_query($conn, $sql, $params);

    if ($stmt === false) { die(print_r(sqlsrv_errors(), true)); }

    if (sqlsrv_has_rows($stmt)) {
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        
        // Şifre Doğrulama
        if (password_verify($sifre, $row['Sifre'])) {
            
            // SESSION (Oturum) Bilgilerini Kaydet
            $_SESSION['kullanici_id'] = $row['KullaniciID'];
            $_SESSION['sirket_id'] = $row['SirketID'];
            $_SESSION['sirket_adi'] = $row['SirketAdi']; // Şirket Adı
            $_SESSION['ad_soyad'] = $row['AdSoyad'];
            $_SESSION['rol'] = $row['Rol'];
            $_SESSION['resim'] = $row['Resim']; // Profil Resmi
            
            // Log Kaydı (Sisteme kimin girdiğini kaydet)
            logEkle($conn, 'Giriş', $row['AdSoyad'] . ' (' . $row['Rol'] . ') sisteme giriş yaptı.');
            
            // --- AKILLI YÖNLENDİRME ---
            // Teknisyen ise kendi paneline, değilse ana panele
            if ($row['Rol'] == 'Teknisyen') {
                header("Location: teknisyen.php"); 
            } else {
                header("Location: dashboard.php"); 
            }
            exit();
        }
    }
    
    $hata_mesaji = "Kullanıcı adı veya şifre hatalı!";
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap - Mechlo</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-body">

    <a href="index.php" class="btn btn-outline-light position-absolute top-0 start-0 m-4 fw-bold shadow-sm">
        <i class="bi bi-arrow-left me-1"></i> Ana Sayfa
    </a>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-5 col-md-7">
                
                <div class="card login-card border-0 shadow-lg my-5">
                    <div class="card-body p-0">
                        <div class="p-5">
                            <div class="text-center mb-4">
                                <i class="bi bi-cpu-fill text-primary" style="font-size: 3rem;"></i>
                                <h1 class="h4 text-gray-900 mb-4 fw-bold mt-2">Mechlo Giriş</h1>
                            </div>

                            <?php if (!empty($hata_mesaji)): ?>
                                <div class="alert alert-danger shadow-sm border-0 text-center">
                                    <i class="bi bi-exclamation-circle-fill me-2"></i> <?php echo $hata_mesaji; ?>
                                </div>
                            <?php endif; ?>

                            <form action="login.php" method="POST" class="user">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control rounded-pill" name="kullanici_adi" placeholder="Kullanıcı Adı" required>
                                    <label>Kullanıcı Adı</label>
                                </div>
                                <div class="form-floating mb-4">
                                    <input type="password" class="form-control rounded-pill" name="sifre" placeholder="Şifre" required>
                                    <label>Şifre</label>
                                </div>
                                <button type="submit" class="btn btn-primary btn-user btn-block w-100 rounded-pill py-3 fw-bold shadow transition-hover">
                                    <i class="bi bi-box-arrow-in-right me-2"></i> GİRİŞ YAP
                                </button>
                            </form>
                            
                            <hr>
                            
                            <div class="text-center mt-3">
                                <span class="text-muted small">Hesabınız yok mu?</span><br>
                                <a class="small text-decoration-none fw-bold" href="kayit_ol.php">
                                    <i class="bi bi-building-add"></i> Şirket Oluşturun!
                                </a>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

</body>
</html>