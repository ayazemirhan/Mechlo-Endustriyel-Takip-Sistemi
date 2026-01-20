<?php
session_start();

if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login.php");
    exit();
}

// YETKİ KONTROLÜ
if ($_SESSION['rol'] != 'ServisAdmin') {
    header("Location: dashboard.php");
    exit();
}

require_once 'includes/db_connect.php';
include_once 'includes/functions.php'; // Log için

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Parça adını al (Log için)
    $stmt_ad = sqlsrv_query($conn, "SELECT ParcaAdi FROM YedekParcalar WHERE ParcaID = ?", array($id));
    $parca_adi = "Bilinmeyen Parça";
    if ($stmt_ad && sqlsrv_fetch($stmt_ad)) {
        $parca_adi = sqlsrv_get_field($stmt_ad, 0);
    }

    // --- DEĞİŞİKLİK BURADA: SİLME YERİNE GÜNCELLEME (PASİF YAPMA) ---
    $sql = "UPDATE YedekParcalar SET Durum = 'Pasif' WHERE ParcaID = ?";
    $params = array($id);

    $stmt = sqlsrv_query($conn, $sql, $params);

    if ($stmt) {
        // Log Kaydı
        logEkle($conn, 'Silme', "Yedek parça pasife alındı/silindi: $parca_adi (ID: $id)");

        header("Location: parcalar.php");
    } else {
        die("Hata oluştu: " . print_r(sqlsrv_errors(), true));
    }
} else {
    header("Location: parcalar.php");
}
?>