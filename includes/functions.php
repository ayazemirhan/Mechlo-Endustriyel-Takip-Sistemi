<?php
// includes/functions.php

function logEkle($conn, $tur, $aciklama) {
    
    // Oturum açık değilse (örn: hatalı giriş denemesi) ID'ler NULL olabilir
    $sirket_id = isset($_SESSION['sirket_id']) ? $_SESSION['sirket_id'] : NULL;
    $kullanici_id = isset($_SESSION['kullanici_id']) ? $_SESSION['kullanici_id'] : NULL;
    
    // Kullanıcının IP adresini al
    $ip = $_SERVER['REMOTE_ADDR'];

    $sql = "INSERT INTO SistemLoglari (SirketID, KullaniciID, IslemTuru, Aciklama, IPAdresi) 
            VALUES (?, ?, ?, ?, ?)";
    
    $params = array($sirket_id, $kullanici_id, $tur, $aciklama, $ip);
    
    // Hata olsa bile sistemi durdurmasın (Sessizce yutalım veya loglayalım)
    sqlsrv_query($conn, $sql, $params);
}
?>