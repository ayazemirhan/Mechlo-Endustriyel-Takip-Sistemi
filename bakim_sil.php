<?php
session_start();

// Giriş yapmamış kullanıcıları login sayfasına yönlendir
if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db_connect.php';

// URL'den hem bakım ID'sini (silinecek kayıt) hem de makine ID'sini (geri dönmek için) al
if (isset($_GET['id']) && is_numeric($_GET['id']) && isset($_GET['makine_id']) && is_numeric($_GET['makine_id'])) {
    $bakim_id = $_GET['id'];
    $makine_id = $_GET['makine_id'];
} else {
    // ID'ler eksikse ana listeye at
    header("Location: makineler.php");
    exit();
}

// Veritabanından silme sorgusunu hazırla
$sql = "DELETE FROM Bakimlar WHERE BakimID = ?";
$params = array($bakim_id);

// Sorguyu çalıştır
$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt) {
    // Başarılıysa, makinenin detay sayfasına geri yönlendir
    header("Location: makine_detay.php?id=" . $makine_id);
    exit();
} else {
    // Başarısızsa, hatayı göster
    echo "Hata: Bakım kaydı silinemedi.<br>";
    die(print_r(sqlsrv_errors(), true));
}
?>