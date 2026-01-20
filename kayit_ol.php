<?php
session_start();
require_once 'includes/db_connect.php';

$hata = "";
$basari = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sirket_adi = trim($_POST['sirket_adi']);
    $yetkili_ad = trim($_POST['yetkili_ad']);
    $kullanici_adi = trim($_POST['kullanici_adi']);
    $email = trim($_POST['email']);
    $sifre = $_POST['sifre'];
    $sifre_tekrar = $_POST['sifre_tekrar'];

    // Basit doğrulama
    if ($sifre != $sifre_tekrar) {
        $hata = "Girdiğiniz şifreler uyuşmuyor!";
    } else {
        // 1. Önce Şirketi Kaydet ve ID'sini Al
        // SQL Server'da son eklenen ID'yi almak için 'SELECT SCOPE_IDENTITY()' kullanılır.
        $sql_sirket = "INSERT INTO Sirketler (SirketAdi, YetkiliKisi, Email) VALUES (?, ?, ?); SELECT SCOPE_IDENTITY()";
        $stmt = sqlsrv_query($conn, $sql_sirket, array($sirket_adi, $yetkili_ad, $email));
        
        if ($stmt) {
            sqlsrv_next_result($stmt); 
            sqlsrv_fetch($stmt); 
            $yeni_sirket_id = sqlsrv_get_field($stmt, 0);

            // 2. Sonra Kullanıcıyı Kaydet (Rol: MusteriAdmin)
            // Bu kullanıcı, o şirketin "Yöneticisi" olacak.
            $hashed_sifre = password_hash($sifre, PASSWORD_DEFAULT);
            $sql_user = "INSERT INTO Kullanicilar (SirketID, AdSoyad, KullaniciAdi, Sifre, Rol) VALUES (?, ?, ?, ?, 'MusteriAdmin')";
            $params_user = array($yeni_sirket_id, $yetkili_ad, $kullanici_adi, $hashed_sifre);
            
            if (sqlsrv_query($conn, $sql_user, $params_user)) {
                $basari = "Kayıt işlemi başarılı! Şimdi giriş yapabilirsiniz.";
            } else {
                $hata = "Kullanıcı oluşturulurken bir hata oldu. (Kullanıcı adı alınmış olabilir)";
            }
        } else {
            $hata = "Şirket kaydedilemedi. Veritabanı hatası.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt Ol - Mechlo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-body"> <div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            
            <div class="card login-card border-0 shadow-lg my-5">
                <div class="card-body p-0">
                    <div class="p-5">
                        <div class="text-center mb-4">
                            <i class="bi bi-building-add text-primary" style="font-size: 3rem;"></i>
                            <h1 class="h4 text-gray-900 mb-2 fw-bold mt-3">Yeni Şirket Kaydı</h1>
                            <p class="text-muted small">Mechlo Servis Platformuna Katılın</p>
                        </div>

                        <?php if ($hata): ?>
                            <div class="alert alert-danger"><?php echo $hata; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($basari): ?>
                            <div class="alert alert-success text-center">
                                <?php echo $basari; ?> <br><br>
                                <a href="login.php" class="btn btn-success btn-sm w-100">Giriş Yap</a>
                            </div>
                        <?php else: ?>

                        <form method="POST">
                            <h6 class="text-primary text-uppercase fw-bold small mb-3">Şirket Bilgileri</h6>
                            <div class="form-floating mb-3">
                                <input type="text" name="sirket_adi" class="form-control rounded-pill" required placeholder="Şirket Adı">
                                <label>Şirket Adı</label>
                            </div>
                            <div class="form-floating mb-3">
                                <input type="email" name="email" class="form-control rounded-pill" required placeholder="E-posta">
                                <label>Şirket E-posta</label>
                            </div>

                            <h6 class="text-primary text-uppercase fw-bold small mb-3 mt-4">Yönetici Bilgileri</h6>
                            <div class="form-floating mb-3">
                                <input type="text" name="yetkili_ad" class="form-control rounded-pill" required placeholder="Ad Soyad">
                                <label>Yetkili Ad Soyad</label>
                            </div>
                            <div class="form-floating mb-3">
                                <input type="text" name="kullanici_adi" class="form-control rounded-pill" required placeholder="Kullanıcı Adı">
                                <label>Kullanıcı Adı (Giriş için)</label>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-floating mb-3">
                                        <input type="password" name="sifre" class="form-control rounded-pill" required placeholder="Şifre">
                                        <label>Şifre</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating mb-4">
                                        <input type="password" name="sifre_tekrar" class="form-control rounded-pill" required placeholder="Şifre Tekrar">
                                        <label>Şifre Tekrar</label>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-user btn-block w-100 rounded-pill py-3 fw-bold shadow">
                                <i class="bi bi-check-lg me-2"></i> KAYDI TAMAMLA
                            </button>
                        </form>
                        <?php endif; ?>

                        <hr>
                        <div class="text-center mt-3">
                            <a class="small text-decoration-none" href="login.php">Zaten hesabınız var mı? <b>Giriş Yapın</b></a>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

</body>
</html>