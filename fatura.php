<?php
session_start();

// Giriş yapmamışsa at
if (!isset($_SESSION['kullanici_id'])) { 
    die("Erişim reddedildi. Lütfen giriş yapın."); 
}

require_once 'includes/db_connect.php';

if (!isset($_GET['id'])) { die("Fatura ID eksik."); }
$bakim_id = $_GET['id'];

// Kullanıcı Bilgileri
$rol = $_SESSION['rol'];
$my_sirket_id = isset($_SESSION['sirket_id']) ? $_SESSION['sirket_id'] : 0;
$is_admin = ($rol == 'ServisAdmin');

// 1. Bakım ve Fatura Bilgilerini Çek
$sql = "SELECT B.*, M.MakineAdi, M.MakineKodu, M.SirketID, S.SirketAdi, S.Adres, S.YetkiliKisi, S.Telefon, K.AdSoyad as Teknisyen
        FROM Bakimlar B
        JOIN Makineler M ON B.MakineID = M.MakineID
        JOIN Sirketler S ON M.SirketID = S.SirketID
        LEFT JOIN Kullanicilar K ON B.SorumluKullaniciID = K.KullaniciID
        WHERE B.BakimID = ?";

$stmt = sqlsrv_query($conn, $sql, array($bakim_id));
$bakim = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

if (!$bakim) { die("Kayıt bulunamadı."); }

// --- GÜVENLİK KONTROLÜ (ÇOK ÖNEMLİ) ---
// Eğer giren kişi Admin DEĞİLSE ve faturanın şirketi ile kendi şirketi uyuşmuyorsa ENGELLE.
if (!$is_admin && $bakim['SirketID'] != $my_sirket_id) {
    die("<div style='color:red; text-align:center; margin-top:50px; font-family:sans-serif;'>
            <h1>🚫 Yetkisiz Erişim</h1>
            <p>Bu faturayı görüntüleme yetkiniz yok.</p>
         </div>");
}
// -------------------------------------

// 2. Kullanılan Parçaları Çek
$sql_parcalar = "SELECT BP.KullanilanAdet, YP.ParcaAdi, YP.ParcaKodu, YP.BirimFiyat 
                 FROM BakimParcalari BP
                 JOIN YedekParcalar YP ON BP.ParcaID = YP.ParcaID
                 WHERE BP.BakimID = ?";
$stmt_parcalar = sqlsrv_query($conn, $sql_parcalar, array($bakim_id));

$parca_toplami = 0;
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Servis Fişi #<?php echo $bakim_id; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #5a5c69; font-family: 'Segoe UI', sans-serif; padding: 20px; }
        .invoice-box {
            max-width: 800px; margin: 0 auto; padding: 40px; 
            background: white; border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .watermark {
            position: absolute; top: 40%; left: 50%; transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 8rem; color: rgba(0,0,0,0.05); font-weight: bold; z-index: 0; pointer-events: none;
        }
        @media print {
            body { background: white; padding: 0; }
            .no-print { display: none !important; }
            .invoice-box { box-shadow: none; border: 0; margin: 0; padding: 0; }
        }
    </style>
</head>
<body>

<div class="text-center no-print mb-4">
    <button onclick="window.print()" class="btn btn-light fw-bold me-2"><i class="bi bi-printer"></i> Yazdır / PDF</button>
    <button onclick="window.close()" class="btn btn-outline-light">Pencereyi Kapat</button>
</div>

<div class="invoice-box position-relative">
    
    <div class="watermark">MECHLO</div>

    <div class="row mb-5 border-bottom pb-3">
        <div class="col-7">
            <h2 class="text-primary fw-bold mb-0">MECHLO SERVİS</h2>
            <small class="text-muted">Endüstriyel Bakım Çözümleri</small>
            <div class="mt-3 text-secondary small">
                Muradiye Mah. Celal Bayar Cad. No:1<br>
                Manisa, Türkiye<br>
                0850 123 45 67 | info@mechlo.com
            </div>
        </div>
        <div class="col-5 text-end">
            <h5 class="text-secondary">SERVİS & İŞLEM FİŞİ</h5>
            <h3 class="fw-bold">#<?php echo str_pad($bakim_id, 6, "0", STR_PAD_LEFT); ?></h3>
            <p class="mb-0">Tarih: <strong><?php echo $bakim['TamamlanmaTarihi'] ? $bakim['TamamlanmaTarihi']->format('d.m.Y') : date('d.m.Y'); ?></strong></p>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-6">
            <div class="p-3 bg-light rounded h-100">
                <h6 class="fw-bold text-uppercase text-primary small">Müşteri Bilgileri</h6>
                <h5 class="mb-1"><?php echo htmlspecialchars($bakim['SirketAdi']); ?></h5>
                <div class="small text-secondary">
                    Yetkili: <?php echo htmlspecialchars($bakim['YetkiliKisi']); ?><br>
                    Tel: <?php echo htmlspecialchars($bakim['Telefon']); ?><br>
                    <?php echo htmlspecialchars($bakim['Adres']); ?>
                </div>
            </div>
        </div>
        <div class="col-6">
            <div class="p-3 bg-light rounded h-100 text-end">
                <h6 class="fw-bold text-uppercase text-primary small">İşlem Bilgileri</h6>
                <h5 class="mb-1"><?php echo htmlspecialchars($bakim['MakineAdi']); ?></h5>
                <div class="small text-secondary">
                    Kod: <?php echo htmlspecialchars($bakim['MakineKodu']); ?><br>
                    İşlem Tipi: <span class="badge bg-dark"><?php echo htmlspecialchars($bakim['BakimTipi']); ?></span><br>
                    Teknisyen: <?php echo htmlspecialchars($bakim['Teknisyen']); ?>
                </div>
            </div>
        </div>
    </div>

    <table class="table table-bordered mt-4 align-middle">
        <thead class="table-primary">
            <tr>
                <th>Açıklama / Malzeme</th>
                <th class="text-center" width="80">Adet</th>
                <th class="text-end" width="120">Birim Fiyat</th>
                <th class="text-end" width="130">Tutar</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($parca = sqlsrv_fetch_array($stmt_parcalar, SQLSRV_FETCH_ASSOC)): 
                $tutar = $parca['KullanilanAdet'] * $parca['BirimFiyat'];
                $parca_toplami += $tutar;
            ?>
            <tr>
                <td>
                    <strong><?php echo htmlspecialchars($parca['ParcaAdi']); ?></strong>
                    <br><small class="text-muted">Kod: <?php echo $parca['ParcaKodu']; ?></small>
                </td>
                <td class="text-center"><?php echo $parca['KullanilanAdet']; ?></td>
                <td class="text-end"><?php echo number_format($parca['BirimFiyat'], 2); ?> ₺</td>
                <td class="text-end"><?php echo number_format($tutar, 2); ?> ₺</td>
            </tr>
            <?php endwhile; ?>

            <?php if ($bakim['IscilikUcreti'] > 0): ?>
            <tr class="bg-white">
                <td>
                    <strong>Teknik Servis / İşçilik Bedeli</strong>
                    <br><small class="text-muted">Yerinde onarım ve bakım hizmeti</small>
                </td>
                <td class="text-center">1</td>
                <td class="text-end"><?php echo number_format($bakim['IscilikUcreti'], 2); ?> ₺</td>
                <td class="text-end fw-bold"><?php echo number_format($bakim['IscilikUcreti'], 2); ?> ₺</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="row mt-4">
        <div class="col-7">
            <p class="fw-bold small text-uppercase text-muted">Yapılan İşlem Özeti:</p>
            <p class="text-dark border p-2 rounded bg-light small">
                <?php echo htmlspecialchars($bakim['Aciklama']); ?>
            </p>
        </div>
        <div class="col-5">
            <?php 
                $ara_toplam = $parca_toplami + $bakim['IscilikUcreti'];
                $kdv = $ara_toplam * 0.20; // %20 KDV
                $genel_toplam = $ara_toplam + $kdv;
            ?>
            <table class="table table-sm table-borderless text-end">
                <tr><td class="text-muted">Ara Toplam:</td><td class="fw-bold"><?php echo number_format($ara_toplam, 2); ?> ₺</td></tr>
                <tr><td class="text-muted">KDV (%20):</td><td><?php echo number_format($kdv, 2); ?> ₺</td></tr>
                <tr class="border-top border-2 border-dark">
                    <td class="fs-5 fw-bold text-dark pt-3">TOPLAM:</td>
                    <td class="fs-5 fw-bold text-success pt-3"><?php echo number_format($genel_toplam, 2); ?> ₺</td>
                </tr>
            </table>
        </div>
    </div>

    <div class="mt-5 pt-4 border-top text-center text-muted small">
        <p class="mb-1">Bizi tercih ettiğiniz için teşekkür ederiz.</p>
        <p>Mechlo Teknik Servis Hizmetleri A.Ş.</p>
    </div>
</div>

</body>
</html>