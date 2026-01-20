<?php
session_start();
if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] != 'ServisAdmin') {
    header("Location: login.php"); exit();
}

require_once 'includes/db_connect.php';
include_once 'includes/functions.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Durumu tekrar 'Aktif' yap
    $sql = "UPDATE YedekParcalar SET Durum = 'Aktif' WHERE ParcaID = ?";
    $stmt = sqlsrv_query($conn, $sql, array($id));

    if ($stmt) {
        logEkle($conn, 'Güncelleme', "Yedek parça geri yüklendi (ID: $id)");
        header("Location: parcalar.php");
    } else {
        die("Hata oluştu.");
    }
} else {
    header("Location: parcalar.php");
}
?>