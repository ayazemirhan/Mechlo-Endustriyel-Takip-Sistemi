<?php
include 'includes/header.php';

// Güvenlik: Giriş yapmamışsa at
if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db_connect.php';

// KULLANICI ROLLERİ
$rol = $_SESSION['rol'];
$user_id = $_SESSION['kullanici_id'];
$sirket_id = $_SESSION['sirket_id'];

// Yetki Tanımları
$is_admin = ($rol == 'ServisAdmin');
$is_teknisyen = ($rol == 'Teknisyen');
// Admin VEYA Teknisyen ise "Yetkili Personel" sayılır (Müşteri makinelerini görebilir)
$is_yetkili_personel = ($is_admin || $is_teknisyen);

// URL'den ID'yi al
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $makine_id = $_GET['id'];
} else {
    header("Location: makineler.php");
    exit();
}

// 1. Makine Bilgilerini Çek
// EĞER Yetkili Personel ise filtre yok, Müşteri ise SADECE kendi şirketi
$sirket_filtresi = $is_yetkili_personel ? "" : " AND SirketID = " . $sirket_id;

$sql_makine = "SELECT * FROM Makineler WHERE MakineID = ? $sirket_filtresi";
$params_makine = array($makine_id);
$stmt_makine = sqlsrv_query($conn, $sql_makine, $params_makine);

if ($stmt_makine === false) { die(print_r(sqlsrv_errors(), true)); }

$makine = sqlsrv_fetch_array($stmt_makine, SQLSRV_FETCH_ASSOC);

if (!$makine) {
    echo "<div class='container mt-5'>
            <div class='alert alert-danger shadow-sm'>
                <h4 class='alert-heading'><i class='bi bi-exclamation-octagon-fill'></i> Erişim Hatası</h4>
                <p>Makine bulunamadı veya bu makineyi görüntüleme yetkiniz yok.</p>
                <hr>
                <a href='dashboard.php' class='btn btn-danger btn-sm'>Ana Panele Dön</a>
            </div>
          </div>";
    include 'includes/footer.php';
    exit();
}

// Resim Yolu Belirleme
$resim_yolu = "img/no-image.png"; // Varsayılan görsel (img klasörüne bir no-image.png koyabilirsin)
if (!empty($makine['Resim']) && file_exists("img/" . $makine['Resim'])) {
    $resim_yolu = "img/" . $makine['Resim'];
}
?>

<div class="container-fluid" style="max-width: 1200px;">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2"><?php echo htmlspecialchars($makine['MakineAdi']); ?></h1>
        <div>
            <a href="makine_qr.php?id=<?php echo $makine['MakineID']; ?>" class="btn btn-dark me-1" target="_blank">
                <i class="bi bi-qr-code"></i> QR
            </a>

            <?php if (!$is_yetkili_personel): ?>
                <a href="makine_duzenle.php?id=<?php echo $makine['MakineID']; ?>" class="btn btn-outline-primary">
                    <i class="bi bi-pencil-square"></i> Düzenle
                </a>
                <a href="makine_sil.php?id=<?php echo $makine['MakineID']; ?>" class="btn btn-outline-danger ms-1 btn-sil">
                    <i class="bi bi-trash"></i> Sil
                </a>
            <?php endif; ?>

            <?php if ($is_admin): ?>
                <a href="makine_duzenle.php?id=<?php echo $makine['MakineID']; ?>" class="btn btn-outline-primary">
                    <i class="bi bi-pencil-square"></i> Düzenle
                </a>
                <a href="makine_sil.php?id=<?php echo $makine['MakineID']; ?>" class="btn btn-outline-danger ms-1 btn-sil">
                    <i class="bi bi-trash"></i> Sil
                </a>
            <?php endif; ?>

            <?php if ($is_teknisyen): ?>
                <a href="teknisyen.php" class="btn btn-secondary ms-2"><i class="bi bi-arrow-left-circle me-1"></i> İş Emirlerim</a>
            <?php else: ?>
                <a href="makineler.php" class="btn btn-secondary ms-2"><i class="bi bi-arrow-left-circle me-1"></i> Listeye Dön</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-0">
            <div class="row g-0">
                <div class="col-md-4 bg-light d-flex align-items-center justify-content-center" style="min-height: 250px;">
                    <img src="<?php echo $resim_yolu; ?>" class="img-fluid" style="max-height: 300px; object-fit: contain;">
                </div>
                
                <div class="col-md-8 p-4">
                    <div class="d-flex justify-content-between">
                        <h4 class="card-title text-primary mb-3">Makine Bilgileri</h4>
                        <?php if($makine['Durum'] == 'Pasif'): ?>
                            <span class="badge bg-secondary align-self-start">PASİF (ARŞİV)</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="row g-3">
                        <div class="col-6">
                            <small class="text-muted d-block">Makine Kodu</small>
                            <span class="fs-5 font-monospace"><?php echo htmlspecialchars($makine['MakineKodu']); ?></span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">Model</small>
                            <span class="fs-5"><?php echo htmlspecialchars($makine['Model']); ?></span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">Lokasyon</small>
                            <span class="fs-5"><i class="bi bi-geo-alt text-danger"></i> <?php echo htmlspecialchars($makine['Lokasyon']); ?></span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">Durum</small>
                            <?php
                            $badge = ($makine['Durum'] == 'Aktif') ? 'success' : (($makine['Durum'] == 'Bakımda') ? 'warning' : 'secondary');
                            echo "<span class='badge bg-$badge fs-6'>{$makine['Durum']}</span>";
                            ?>
                        </div>
                        
                        <div class="col-12 mt-2 pt-2 border-top">
                            <small class="text-muted d-block">Bakım Periyodu</small>
                            <span class="fw-bold">
                                <?php if($makine['BakimPeriyodu'] > 0): ?>
                                    <i class="bi bi-arrow-repeat text-primary"></i> 
                                    Her <?php echo $makine['BakimPeriyodu'] . " " . $makine['BakimPeriyotBirim']; ?>
                                    (Son: <?php echo $makine['SonBakimTarihi'] ? $makine['SonBakimTarihi']->format('d.m.Y') : '-'; ?>)
                                <?php else: ?>
                                    Planlanmamış
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        
        <div class="col-lg-12 mb-4">
            <div class="card shadow-sm border-0 border-start border-4 border-danger">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0 text-danger"><i class="bi bi-exclamation-triangle-fill"></i> Arıza Kayıtları</h5>
                    
                    <a href="ariza_ekle.php?makine_id=<?php echo $makine_id; ?>" class="btn btn-danger btn-sm">
                        <i class="bi bi-plus-lg"></i> Arıza Bildir
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Durum</th>
                                    <th>Tanım</th>
                                    <th>Bildiren</th>
                                    <th>Tarih</th>
                                    <th class="text-end">İşlemler</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $sql_ariza = "SELECT A.*, K.AdSoyad AS Bildiren FROM Arizalar A LEFT JOIN Kullanicilar K ON A.BildirenKullaniciID = K.KullaniciID WHERE A.MakineID = ? ORDER BY A.ArizaBildirimTarihi DESC";
                                $stmt_ariza = sqlsrv_query($conn, $sql_ariza, array($makine_id));
                                
                                if(sqlsrv_has_rows($stmt_ariza)){
                                    while($row = sqlsrv_fetch_array($stmt_ariza, SQLSRV_FETCH_ASSOC)){
                                        echo "<tr>";
                                        $durum_renk = ($row['Durum']=='Giderildi') ? 'success' : (($row['Durum']=='İnceleniyor') ? 'warning' : 'danger');
                                        
                                        echo "<td><span class='badge bg-$durum_renk'>{$row['Durum']}</span></td>";
                                        echo "<td>{$row['ArizaTanimi']}</td>";
                                        echo "<td>{$row['Bildiren']}</td>";
                                        echo "<td>{$row['ArizaBildirimTarihi']->format('d.m.Y H:i')}</td>";
                                        
                                        echo "<td class='text-end'>";
                                        
                                        // DÜZENLEME BUTONU: Admin VE Teknisyen görebilir
                                        // Teknisyen: Durumu 'İnceleniyor' veya 'Giderildi' yapmak için
                                        // Admin: Atama yapmak için
                                        if ($is_yetkili_personel) {
                                            echo "<a href='ariza_duzenle.php?id={$row['ArizaID']}' class='btn btn-sm btn-outline-primary me-1' title='Düzenle / Durum Değiştir'>
                                                    <i class='bi bi-pencil-square'></i>
                                                  </a>";
                                        }

                                        // SİLME: Sadece Admin
                                        if ($is_admin) {
                                            echo "<a href='ariza_sil.php?id={$row['ArizaID']}&makine_id=$makine_id' class='btn btn-sm btn-outline-danger btn-sil'><i class='bi bi-trash'></i></a>";
                                        }
                                        echo "</td>";
                                        echo "</tr>";
                                    }
                                } else { 
                                    echo "<tr><td colspan='5' class='text-center p-3 text-muted'>Kayıtlı arıza yok.</td></tr>"; 
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-12 mb-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0 text-success"><i class="bi bi-tools"></i> Bakım Geçmişi</h5>
                    
                    <?php if ($is_admin): ?>
                        <a href="bakim_ekle.php?makine_id=<?php echo $makine_id; ?>" class="btn btn-success btn-sm">
                            <i class="bi bi-plus-lg"></i> Yeni Bakım Ata
                        </a>
                    <?php endif; ?>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Durum</th>
                                    <th>Tip</th>
                                    <th>Teknisyen</th>
                                    <th>Tarih</th>
                                    <th class="text-end">İşlemler</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $sql_bakim = "SELECT B.*, K.AdSoyad FROM Bakimlar B LEFT JOIN Kullanicilar K ON B.SorumluKullaniciID = K.KullaniciID WHERE B.MakineID = ? ORDER BY B.PlanlananTarih DESC";
                                $stmt_bakim = sqlsrv_query($conn, $sql_bakim, array($makine_id));
                                
                                if(sqlsrv_has_rows($stmt_bakim)){
                                    while($row = sqlsrv_fetch_array($stmt_bakim, SQLSRV_FETCH_ASSOC)){
                                        echo "<tr>";
                                        $badge_renk = ($row['Durum'] == 'Tamamlandı') ? 'success' : 'warning';
                                        echo "<td><span class='badge bg-$badge_renk'>{$row['Durum']}</span></td>";
                                        echo "<td>{$row['BakimTipi']}</td>";
                                        echo "<td>{$row['AdSoyad']}</td>";
                                        echo "<td>{$row['PlanlananTarih']->format('d.m.Y')}</td>";
                                        
                                        echo "<td class='text-end'>";
                                        
                                        // FATURA: Tamamlanan işlerde herkes görebilir
                                        if ($row['Durum'] == 'Tamamlandı') {
                                            echo "<a href='fatura.php?id={$row['BakimID']}' target='_blank' class='btn btn-sm btn-outline-dark me-1' title='Servis Fişi'><i class='bi bi-receipt'></i></a>";
                                        }

                                        // ADMİN İŞLEMLERİ
                                        if ($is_admin) {
                                            echo "<a href='bakim_duzenle.php?id={$row['BakimID']}&makine_id=$makine_id' class='btn btn-sm btn-outline-primary me-1'><i class='bi bi-pencil-square'></i></a>";
                                            echo "<a href='bakim_sil.php?id={$row['BakimID']}&makine_id=$makine_id' class='btn btn-sm btn-outline-danger btn-sil'><i class='bi bi-trash'></i></a>";
                                        }
                                        echo "</td>";
                                        echo "</tr>";
                                    }
                                } else { 
                                    echo "<tr><td colspan='5' class='text-center p-3 text-muted'>Henüz bakım kaydı yok.</td></tr>"; 
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php include 'includes/footer.php'; ?>