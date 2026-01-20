<?php
require_once 'includes/db_connect.php';

// 1. Servis Şirketini (BİZİ) Oluştur
$sirket_adi = "Mechlo Teknik Servis A.Ş.";
$yetkili = "Gökhan Admin";

$sql_sirket = "INSERT INTO Sirketler (SirketAdi, YetkiliKisi) VALUES (?, ?); SELECT SCOPE_IDENTITY()";
$stmt = sqlsrv_query($conn, $sql_sirket, array($sirket_adi, $yetkili));

if ($stmt) {
    sqlsrv_next_result($stmt);
    sqlsrv_fetch($stmt);
    $sirket_id = sqlsrv_get_field($stmt, 0);
    
    echo "✅ Şirket oluşturuldu: <b>$sirket_adi</b> (ID: $sirket_id)<br>";

    // 2. Admin Kullanıcısını Oluştur
    $kadi = "admin";
    $sifre_ham = "123456";
    $sifre_hash = password_hash($sifre_ham, PASSWORD_DEFAULT); // Şifreyi güvenli hale getir
    $rol = "ServisAdmin";

    $sql_user = "INSERT INTO Kullanicilar (SirketID, AdSoyad, KullaniciAdi, Sifre, Rol) VALUES (?, ?, ?, ?, ?)";
    $params_user = array($sirket_id, $yetkili, $kadi, $sifre_hash, $rol);

    if (sqlsrv_query($conn, $sql_user, $params_user)) {
        echo "✅ Admin kullanıcısı oluşturuldu!<br>";
        echo "<hr>";
        echo "<h3>Giriş Bilgileri:</h3>";
        echo "Kullanıcı Adı: <b>admin</b><br>";
        echo "Şifre: <b>123456</b><br><br>";
        echo "<a href='login.php'>👉 Giriş Yapmak İçin Tıkla</a>";
    } else {
        echo "❌ Kullanıcı oluşturulamadı: " . print_r(sqlsrv_errors(), true);
    }

} else {
    echo "❌ Şirket oluşturulamadı: " . print_r(sqlsrv_errors(), true);
}
?>