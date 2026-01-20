<?php
include 'includes/header.php';

// Güvenlik: Sadece Admin Girebilir
if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] != 'ServisAdmin') {
    header("Location: dashboard.php");
    exit();
}

require_once 'includes/db_connect.php';
$sirket_id = $_SESSION['sirket_id'];

// ---------------------------------------------------------
// 1. GRAFİK İÇİN VERİ HAZIRLIĞI
// ---------------------------------------------------------
// Her teknisyenin tamamladığı iş sayısını çekiyoruz
$sql_grafik = "SELECT K.AdSoyad, COUNT(B.BakimID) as IsSayisi 
               FROM Kullanicilar K 
               LEFT JOIN Bakimlar B ON K.KullaniciID = B.SorumluKullaniciID AND B.Durum = 'Tamamlandı'
               WHERE K.Rol = 'Teknisyen' AND K.SirketID = ?
               GROUP BY K.AdSoyad 
               ORDER BY IsSayisi DESC";

$stmt_grafik = sqlsrv_query($conn, $sql_grafik, array($sirket_id));

$grafik_isimler = [];
$grafik_sayilar = [];

// En çok iş yapanı bulmak için
$en_iyi_personel = "-";
$en_cok_is = 0;

if ($stmt_grafik) {
    while ($row = sqlsrv_fetch_array($stmt_grafik, SQLSRV_FETCH_ASSOC)) {
        $grafik_isimler[] = $row['AdSoyad'];
        $grafik_sayilar[] = $row['IsSayisi'];

        // Şampiyonu belirle
        if ($row['IsSayisi'] > $en_cok_is) {
            $en_cok_is = $row['IsSayisi'];
            $en_iyi_personel = $row['AdSoyad'];
        }
    }
}
?>

<div class="container-fluid" style="max-width: 1200px;">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Teknik Personel Yönetimi</h1>
        <a href="personel_ekle.php" class="btn btn-primary shadow-sm">
            <i class="bi bi-person-plus-fill me-1"></i> Yeni Teknisyen Ekle
        </a>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="m-0 font-weight-bold text-primary"><i class="bi bi-people-fill"></i> Personel Listesi</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle veri-tablosu">
                    <thead class="table-light">
                        <tr>
                            <th>Ad Soyad</th>
                            <th>Kullanıcı Adı</th>
                            <th>Tamamlanan İş</th>
                            <th>Rol</th>
                            <th class="text-end">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Listeyi tekrar çekiyoruz (Bu sefer tablo için)
                        // Aynı sorguyu kullanabiliriz ama tablo yapısı için tekrar döndürelim
                        $sql_liste = "SELECT K.*, 
                                      (SELECT COUNT(*) FROM Bakimlar WHERE SorumluKullaniciID = K.KullaniciID AND Durum = 'Tamamlandı') as BitirilenIs
                                      FROM Kullanicilar K 
                                      WHERE Rol = 'Teknisyen' AND SirketID = ?";
                        $stmt_liste = sqlsrv_query($conn, $sql_liste, array($sirket_id));

                        if ($stmt_liste) {
                            while ($row = sqlsrv_fetch_array($stmt_liste, SQLSRV_FETCH_ASSOC)) {
                                echo "<tr>";
                                echo "<td>
                                        <div class='d-flex align-items-center'>
                                            <div class='bg-light rounded-circle p-2 me-2 text-primary fw-bold' style='width:40px; height:40px; display:flex; align-items:center; justify-content:center;'>
                                                " . strtoupper(substr($row['AdSoyad'], 0, 1)) . "
                                            </div>
                                            <strong>" . htmlspecialchars($row['AdSoyad']) . "</strong>
                                        </div>
                                      </td>";
                                echo "<td>" . htmlspecialchars($row['KullaniciAdi']) . "</td>";
                                
                                // İş Sayısı Rozeti
                                $is_sayisi = $row['BitirilenIs'];
                                $badge_color = ($is_sayisi > 0) ? 'success' : 'secondary';
                                echo "<td><span class='badge bg-$badge_color fs-6'>$is_sayisi Görev</span></td>";

                                echo "<td><span class='badge bg-info text-dark'>Teknik Personel</span></td>";
                                echo "<td class='text-end'>
                                        <a href='personel_sil.php?id=" . $row['KullaniciID'] . "' class='btn btn-sm btn-outline-danger btn-sil'>
                                            <i class='bi bi-trash'></i> Sil
                                        </a>
                                      </td>";
                                echo "</tr>";
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="row">
        
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm border-0 border-left-success h-100">
                <div class="card-body">
                    <div class="text-center py-4">
                        <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="Kupa" style="width: 80px; opacity: 0.8;">
                        <h5 class="text-muted mt-3 mb-1">En Çok İş Yapan Personel</h5>
                        <h2 class="fw-bold text-success"><?php echo $en_iyi_personel; ?></h2>
                        <span class="badge bg-success rounded-pill px-3"><?php echo $en_cok_is; ?> Tamamlanan Bakım</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8 mb-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-dark"><i class="bi bi-bar-chart-fill text-primary"></i> Personel Performans Analizi</h6>
                </div>
                <div class="card-body">
                    <div class="chart-area" style="height: 300px;">
                        <canvas id="personelChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
    </div>

</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    var ctx = document.getElementById("personelChart");
    var myBarChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($grafik_isimler); ?>, // PHP'den gelen isimler
            datasets: [{
                label: "Tamamlanan Bakım Sayısı",
                backgroundColor: "#4e73df",
                hoverBackgroundColor: "#2e59d9",
                borderColor: "#4e73df",
                data: <?php echo json_encode($grafik_sayilar); ?>, // PHP'den gelen sayılar
                barPercentage: 0.5,
                borderRadius: 5
            }]
        },
        options: {
            maintainAspectRatio: false,
            layout: { padding: { left: 10, right: 25, top: 25, bottom: 0 } },
            scales: {
                x: { grid: { display: false, drawBorder: false }, ticks: { maxTicksLimit: 6 } },
                y: { 
                    ticks: { beginAtZero: true, stepSize: 1, maxTicksLimit: 5, padding: 10 },
                    grid: { color: "rgb(234, 236, 244)", drawBorder: false, borderDash: [2], zeroLineBorderDash: [2] }
                }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: "rgb(255,255,255)",
                    bodyColor: "#858796",
                    titleColor: '#6e707e',
                    borderColor: '#dddfeb',
                    borderWidth: 1,
                    xPadding: 15, yPadding: 15,
                    displayColors: false,
                    caretPadding: 10,
                }
            }
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>