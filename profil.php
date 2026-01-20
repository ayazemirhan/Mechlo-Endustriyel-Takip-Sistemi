<?php
include 'includes/header.php';

if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db_connect.php';

$user_id = $_SESSION['kullanici_id'];
$mesaj = "";
$mesaj_tur = ""; // success veya danger

// 1. FORM GÖNDERİLDİ Mİ?
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // A. PROFİL BİLGİLERİNİ GÜNCELLE
    if (isset($_POST['guncelle_profil'])) {
        $ad_soyad = trim($_POST['ad_soyad']);
        $telefon = trim($_POST['telefon']);
        $email = trim($_POST['email']);
        
        // Resim Yükleme
        $resim_sql = "";
        $params = array($ad_soyad, $telefon, $email);

        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
            $uzanti = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
            $izinliler = ['jpg', 'jpeg', 'png', 'webp'];
            
            if (in_array($uzanti, $izinliler)) {
                $yeni_ad = "user_" . $user_id . "_" . uniqid() . "." . $uzanti;
                $hedef = "img/avatars/" . $yeni_ad;
                
                if (!file_exists('img/avatars')) { mkdir('img/avatars', 0777, true); }

                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $hedef)) {
                    $resim_sql = ", Resim = ?";
                    $params[] = $yeni_ad;
                    // Session'ı da güncelle ki hemen görünsün
                    $_SESSION['resim'] = $yeni_ad;
                }
            }
        }

        $params[] = $user_id; // Where şartı için ID

        $sql = "UPDATE Kullanicilar SET AdSoyad = ?, Telefon = ?, Email = ? $resim_sql WHERE KullaniciID = ?";
        if (sqlsrv_query($conn, $sql, $params)) {
            $_SESSION['ad_soyad'] = $ad_soyad; // Session güncelle
            $mesaj = "Profil bilgileri başarıyla güncellendi.";
            $mesaj_tur = "success";
        } else {
            $mesaj = "Hata oluştu: " . print_r(sqlsrv_errors(), true);
            $mesaj_tur = "danger";
        }
    }

    // B. ŞİFRE DEĞİŞTİR
    if (isset($_POST['guncelle_sifre'])) {
        $eski_sifre = $_POST['eski_sifre'];
        $yeni_sifre = $_POST['yeni_sifre'];
        $yeni_tekrar = $_POST['yeni_tekrar'];

        // Mevcut şifreyi kontrol et
        $stmt_check = sqlsrv_query($conn, "SELECT Sifre FROM Kullanicilar WHERE KullaniciID = ?", array($user_id));
        $row_check = sqlsrv_fetch_array($stmt_check, SQLSRV_FETCH_ASSOC);

        if (password_verify($eski_sifre, $row_check['Sifre'])) {
            if ($yeni_sifre == $yeni_tekrar) {
                $hash = password_hash($yeni_sifre, PASSWORD_DEFAULT);
                $sql_pw = "UPDATE Kullanicilar SET Sifre = ? WHERE KullaniciID = ?";
                if (sqlsrv_query($conn, $sql_pw, array($hash, $user_id))) {
                    $mesaj = "Şifreniz başarıyla değiştirildi.";
                    $mesaj_tur = "success";
                }
            } else {
                $mesaj = "Yeni şifreler birbiriyle uyuşmuyor.";
                $mesaj_tur = "danger";
            }
        } else {
            $mesaj = "Eski şifrenizi yanlış girdiniz.";
            $mesaj_tur = "danger";
        }
    }
}

// MEVCUT BİLGİLERİ ÇEK
$stmt_user = sqlsrv_query($conn, "SELECT * FROM Kullanicilar WHERE KullaniciID = ?", array($user_id));
$user = sqlsrv_fetch_array($stmt_user, SQLSRV_FETCH_ASSOC);

// Profil Resmi
$avatar = "https://ui-avatars.com/api/?name=" . urlencode($user['AdSoyad']) . "&background=random";
if (!empty($user['Resim']) && file_exists("img/avatars/" . $user['Resim'])) {
    $avatar = "img/avatars/" . $user['Resim'];
}
?>

<div class="container-fluid" style="max-width: 1000px;">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Profil Ayarları</h1>
    </div>

    <?php if($mesaj): ?>
        <div class="alert alert-<?php echo $mesaj_tur; ?> alert-dismissible fade show" role="alert">
            <?php echo $mesaj; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm border-0 text-center">
                <div class="card-body py-5">
                    <img src="<?php echo $avatar; ?>" class="rounded-circle img-thumbnail mb-3" style="width: 150px; height: 150px; object-fit: cover;">
                    <h4 class="fw-bold"><?php echo htmlspecialchars($user['AdSoyad']); ?></h4>
                    <p class="text-muted mb-1"><?php echo htmlspecialchars($user['Rol']); ?></p>
                    <p class="text-muted small"><?php echo htmlspecialchars($user['KullaniciAdi']); ?></p>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="m-0 font-weight-bold text-primary"><i class="bi bi-person-lines-fill"></i> Kişisel Bilgiler</h6>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Ad Soyad</label>
                                <input type="text" name="ad_soyad" class="form-control" value="<?php echo htmlspecialchars($user['AdSoyad']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Telefon</label>
                                <input type="text" name="telefon" class="form-control" value="<?php echo htmlspecialchars($user['Telefon']); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">E-posta</label>
                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['Email']); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Profil Fotoğrafı</label>
                                <input type="file" name="avatar" class="form-control">
                                <div class="form-text">JPG, PNG veya WEBP (Max 2MB)</div>
                            </div>
                            <div class="col-12 text-end">
                                <button type="submit" name="guncelle_profil" class="btn btn-primary">
                                    <i class="bi bi-save me-1"></i> Bilgileri Güncelle
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm border-0 border-left-warning">
                <div class="card-header bg-white py-3">
                    <h6 class="m-0 font-weight-bold text-warning"><i class="bi bi-key-fill"></i> Şifre Değiştir</h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Mevcut Şifre</label>
                                <input type="password" name="eski_sifre" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Yeni Şifre</label>
                                <input type="password" name="yeni_sifre" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Yeni Şifre (Tekrar)</label>
                                <input type="password" name="yeni_tekrar" class="form-control" required>
                            </div>
                            <div class="col-12 text-end">
                                <button type="submit" name="guncelle_sifre" class="btn btn-warning text-dark">
                                    <i class="bi bi-shield-lock me-1"></i> Şifreyi Değiştir
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>