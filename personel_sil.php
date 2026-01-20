<?php
session_start();
if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] != 'ServisAdmin') {
    header("Location: login.php"); exit();
}
require_once 'includes/db_connect.php';

if (isset($_GET['id'])) {
    // Sadece Teknisyenleri silebilir, Adminleri silemez (Güvenlik)
    $sql = "DELETE FROM Kullanicilar WHERE KullaniciID = ? AND Rol = 'Teknisyen'";
    sqlsrv_query($conn, $sql, array($_GET['id']));
}
header("Location: personeller.php");
?>