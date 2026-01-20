<?php
include 'includes/header.php';

// Güvenlik: Sadece Admin
if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] != 'ServisAdmin') {
    header("Location: dashboard.php"); exit();
}

require_once 'includes/db_connect.php';

if (!isset($_GET['id'])) { header("Location: dashboard.php"); exit(); }
$ariza_id = $_GET['id'];

// KAYDETME İŞLEMİ
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $durum = $_POST['durum'];
    $tamirci_id = !empty($_POST['tamirci_id']) ? $_POST['tamirci_id'] : NULL; // Teknisyen Seçimi

    // Güncelleme Sorgusu
    $sql = "UPDATE Arizalar SET Durum = ?, TamirciID = ? WHERE ArizaID = ?";
    $params = array($durum, $tamirci_id, $ariza_id);
    
    if (sqlsrv_query($conn, $sql, $params)) {
        // Eğer arıza giderildiyse bitiş tarihini de güncellemek gerekebilir (Opsiyonel)
        if($durum == 'Giderildi'){
            sqlsrv_query($conn, "UPDATE Arizalar SET ArizaBitisTarihi = GETDATE() WHERE ArizaID = ?", array($ariza_id));
        }
        
        // İşlem başarılı, geri dön (Makine ID'yi bulup detay sayfasına dönelim)
        $row_m = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT MakineID FROM Arizalar WHERE ArizaID = ?", array($ariza_id)));
        header("Location: makine_detay.php?id=" . $row_m['MakineID']);
        exit();
    } else {
        $error = "Hata oluştu: " . print_r(sqlsrv_errors(), true);
    }
}

// MEVCUT VERİYİ ÇEK
$sql_get = "SELECT A.*, M.MakineAdi FROM Arizalar A JOIN Makineler M ON A.MakineID = M.MakineID WHERE A.ArizaID = ?";
$stmt_get = sqlsrv_query($conn, $sql_get, array($ariza_id));
$ariza = sqlsrv_fetch_array($stmt_get, SQLSRV_FETCH_ASSOC);

// TEKNİSYENLERİ ÇEK (SADECE TEKNİSYENLER)
$sirket_id = $_SESSION['sirket_id'];
$sql_tek = "SELECT KullaniciID, AdSoyad FROM Kullanicilar WHERE Rol = 'Teknisyen' AND SirketID = ?";
$stmt_tek = sqlsrv_query($conn, $sql_tek, array($sirket_id));
?>

<div class="container" style="max-width: 700px;">
    <div class="card shadow border-0 mt-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Arıza Kaydı Düzenle</h5>
        </div>
        <div class="card-body">
            <h6 class="text-muted">Makine: <?php echo htmlspecialchars($ariza['MakineAdi']); ?></h6>
            <p><strong>Arıza Tanımı:</strong> <?php echo htmlspecialchars($ariza['ArizaTanimi']); ?></p>
            <hr>
            
            <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-bold">Arıza Durumu</label>
                    <select name="durum" class="form-select">
                        <option value="Bildirildi" <?php echo ($ariza['Durum'] == 'Bildirildi') ? 'selected' : ''; ?>>Bildirildi</option>
                        <option value="İnceleniyor" <?php echo ($ariza['Durum'] == 'İnceleniyor') ? 'selected' : ''; ?>>İnceleniyor (Teknisyen Atandı)</option>
                        <option value="Parça Bekliyor" <?php echo ($ariza['Durum'] == 'Parça Bekliyor') ? 'selected' : ''; ?>>Parça Bekliyor</option>
                        <option value="Giderildi" <?php echo ($ariza['Durum'] == 'Giderildi') ? 'selected' : ''; ?>>Giderildi (Kapalı)</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold">Atanacak Teknisyen</label>
                    <select name="tamirci_id" class="form-select">
                        <option value="">-- Teknisyen Seçin --</option>
                        <?php while($t = sqlsrv_fetch_array($stmt_tek, SQLSRV_FETCH_ASSOC)): ?>
                            <option value="<?php echo $t['KullaniciID']; ?>" <?php echo ($ariza['TamirciID'] == $t['KullaniciID']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($t['AdSoyad']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <div class="form-text">Arızayı incelemesi için bir personel atayabilirsiniz.</div>
                </div>

                <div class="d-flex justify-content-between">
                    <a href="makine_detay.php?id=<?php echo $ariza['MakineID']; ?>" class="btn btn-secondary">İptal</a>
                    <button type="submit" class="btn btn-primary">Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>