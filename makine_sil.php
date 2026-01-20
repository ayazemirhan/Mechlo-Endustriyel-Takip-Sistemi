<?php
session_start();
require_once 'includes/db_connect.php';
include_once 'includes/functions.php'; // Log için

// 1. Giriş Kontrolü
if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login.php");
    exit();
}

// 2. ID Kontrolü
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: makineler.php");
    exit();
}

$makine_id = $_GET['id'];
$sirket_id = $_SESSION['sirket_id'];
$rol = $_SESSION['rol'];

// 3. SİLME MANTIĞI (Güvenlik Duvarı)
$yetki_var_mi = false;

if ($rol == 'ServisAdmin') {
    // Admin her şeyi silebilir
    $yetki_var_mi = true;
    $sql_check = "SELECT MakineAdi FROM Makineler WHERE MakineID = ?";
    $params_check = array($makine_id);
} else {
    // Müşteri SADECE kendi şirketine ait makineyi silebilir
    $yetki_var_mi = true; // Sorguda kontrol edeceğiz
    $sql_check = "SELECT MakineAdi FROM Makineler WHERE MakineID = ? AND SirketID = ?";
    $params_check = array($makine_id, $sirket_id);
}

// Makineyi bul ve adını al (Log için)
$stmt_check = sqlsrv_query($conn, $sql_check, $params_check);
if ($stmt_check === false || !sqlsrv_has_rows($stmt_check)) {
    // Makine bulunamadı veya yetkisiz erişim (Müşteri başkasının makinesini silmeye çalışıyor)
    die("Hata: Bu makineyi silmeye yetkiniz yok veya makine bulunamadı. <a href='makineler.php'>Geri Dön</a>");
}

$row = sqlsrv_fetch_array($stmt_check, SQLSRV_FETCH_ASSOC);
$makine_adi = $row['MakineAdi'];

// 4. PASİFE ÇEKME İŞLEMİ (Soft Delete)
// Makineyi veritabanından tamamen silmiyoruz, 'Pasif' yapıyoruz ki geçmiş kayıtlar bozulmasın.
$sql_update = "UPDATE Makineler SET Durum = 'Pasif' WHERE MakineID = ?";
$stmt_update = sqlsrv_query($conn, $sql_update, array($makine_id));

if ($stmt_update) {
    // LOGLAMA
    logEkle($conn, 'Silme', "Makine pasife alındı: $makine_adi (ID: $makine_id)");
    
    header("Location: makineler.php");
    exit();
} else {
    die("Silme işlemi sırasında hata oluştu: " . print_r(sqlsrv_errors(), true));
}
?>