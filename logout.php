<?php
session_start();
require_once 'includes/db_connect.php';
include_once 'includes/functions.php';

// Çıkış yapmadan önce log tut (Session ölmeden)
if (isset($_SESSION['kullanici_id'])) {
    logEkle($conn, 'Çıkış', 'Kullanıcı çıkış yaptı.');
}

session_unset();
session_destroy();
header("Location: login.php");
exit();
?>