<?php
session_start();

// Güvenlik: Sadece Teknisyen
if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] != 'Teknisyen') {
    header("Location: login.php"); exit();
}

require_once 'includes/db_connect.php';

$teknisyen_id = $_SESSION['kullanici_id'];
$id = isset($_GET['id']) ? $_GET['id'] : 0;
$tip = isset($_GET['tip']) ? $_GET['tip'] : 'bakim'; // Varsayılan: Bakım

if ($tip == 'ariza') {
    // --- ARIZA BAŞLATMA ---
    // Durumu 'Bildirildi' ise 'İnceleniyor' (Müdahale Ediliyor) yap
    $sql = "UPDATE Arizalar 
            SET Durum = 'İnceleniyor' 
            WHERE ArizaID = ? AND TamirciID = ? AND Durum = 'Bildirildi'";
            
    $stmt = sqlsrv_query($conn, $sql, array($id, $teknisyen_id));
    
} else {
    // --- BAKIM BAŞLATMA (Eski Mantık) ---
    $sql = "UPDATE Bakimlar 
            SET Durum = 'Müdahale Ediliyor' 
            WHERE BakimID = ? AND SorumluKullaniciID = ? AND Durum = 'Planlandı'";
            
    $stmt = sqlsrv_query($conn, $sql, array($id, $teknisyen_id));
}

if ($stmt) {
    header("Location: teknisyen.php");
} else {
    die("Hata: İş başlatılamadı. " . print_r(sqlsrv_errors(), true));
}
?>