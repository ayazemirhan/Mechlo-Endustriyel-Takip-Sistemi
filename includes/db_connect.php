<?php
/*
 * PHP'nin MS SQL Server'a bağlanmasını sağlayan kodlar.
 * Bu dosya, veritabanı işlemi yapacağımız her sayfaya dahil edilecek.
*/

// Bağlantı Bilgileri
$serverName = "localhost\SQLEXPRESS"; // Bu, SSMS'e bağlanırken kullandığın sunucu adıdır.
$connectionOptions = [
    "Database" => "MechloDB",
    "CharacterSet" => "UTF-8" // Türkçe karakter sorunu yaşamamak için önemli.
    // Windows Authentication kullandığımız için Kullanıcı Adı ve Şifre (Uid, PWD) belirtmiyoruz.
];

// Bağlantıyı kurma
$conn = sqlsrv_connect($serverName, $connectionOptions);

// Bağlantı kontrolü
if ($conn === false) {
    // Hata durumunda bağlantıyı sonlandır ve hatayı anlaşılır bir şekilde göster.
    // die() fonksiyonu script'in çalışmasını o noktada durdurur.
    echo "HATA: Veritabanı bağlantısı kurulamadı.<br>";
    die(print_r(sqlsrv_errors(), true));
}
?>