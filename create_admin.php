<?php
require_once 'includes/db_connect.php';

// 1. Önce Servis Şirketini (BİZİ) Bul veya Ekle
$sirket_adi = "Mechlo Teknik Servis A.Ş.";
$yetkili = "Gökhan Admin";

// Şirket var mı kontrol et
$sql_check = "SELECT SirketID FROM Sirketler WHERE SirketAdi = ?";
$stmt_check = sqlsrv_query($conn, $sql_check, array($sirket_adi));

if ($stmt_check && sqlsrv_has_rows($stmt_check)) {
    // Şirket zaten varsa ID'sini al
    $row = sqlsrv_fetch_array($stmt_check, SQLSRV_FETCH_ASSOC);
    $sirket_id = $row['SirketID'];
    echo "ℹ️ Şirket zaten mevcut (ID: $sirket_id)<br>";
} else {
    // Yoksa yeni ekle
    $sql_sirket = "INSERT INTO Sirketler (SirketAdi, YetkiliKisi) VALUES (?, ?); SELECT SCOPE_IDENTITY()";
    $stmt = sqlsrv_query($conn, $sql_sirket, array($sirket_adi, $yetkili));
    sqlsrv_next_result($stmt);
    sqlsrv_fetch($stmt);
    $sirket_id = sqlsrv_get_field($stmt, 0);
    echo "✅ Yeni şirket oluşturuldu (ID: $sirket_id)<br>";
}

// 2. Admin Kullanıcısını Ekle (Hash'li Şifreyle)
$kadi = "admin";
$sifre_ham = "123456";
$sifre_hash = password_hash($sifre_ham, PASSWORD_DEFAULT); // Şifreyi güvenli hale getir
$rol = "ServisAdmin";

// Önce eski 'admin' kullanıcısı varsa silelim ki çakışma olmasın
$sql_del = "DELETE FROM Kullanicilar WHERE KullaniciAdi = ?";
sqlsrv_query($conn, $sql_del, array($kadi));

// Yeni, güvenli kullanıcıyı ekle
$sql_user = "INSERT INTO Kullanicilar (SirketID, AdSoyad, KullaniciAdi, Sifre, Rol) VALUES (?, ?, ?, ?, ?)";
$params_user = array($sirket_id, $yetkili, $kadi, $sifre_hash, $rol);

if (sqlsrv_query($conn, $sql_user, $params_user)) {
    echo "✅ <b>Admin kullanıcısı başarıyla oluşturuldu!</b><br>";
    echo "<hr>";
    echo "Kullanıcı Adı: <b>admin</b><br>";
    echo "Şifre: <b>123456</b><br><br>";
    echo "<a href='login.php'>👉 Giriş Yapmak İçin Tıkla</a>";
} else {
    echo "❌ Kullanıcı oluşturulamadı: " . print_r(sqlsrv_errors(), true);
}
?>