<?php
include 'includes/header.php';

if (!isset($_SESSION['kullanici_id'])) { header("Location: login.php"); exit(); }
require_once 'includes/db_connect.php';

$rol = $_SESSION['rol'];
$sirket_id = $_SESSION['sirket_id'];
$is_super_admin = ($rol == 'ServisAdmin');
?>

<div class="container-fluid" style="max-width: 1200px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Makineler</h1>
        <?php if (!$is_super_admin): ?>
        <a href="makine_ekle.php" class="btn btn-primary shadow-sm"><i class="bi bi-plus-circle me-1"></i> Yeni Makine Ekle</a>
        <?php endif; ?>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle veri-tablosu">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 80px;">Görsel</th>
                            <th>Makine Kodu</th>
                            <th>Makine Adı</th>
                            <?php if($is_super_admin): ?> <th>Şirket</th> <?php endif; ?>
                            <th>Lokasyon</th>
                            <th>Durum</th>
                            <th class="text-end">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // SORGULAR: 'Durum != Pasif' ŞARTINI KALDIRDIK
                        if ($is_super_admin) {
                            $sql = "SELECT M.*, S.SirketAdi FROM Makineler M LEFT JOIN Sirketler S ON M.SirketID = S.SirketID ORDER BY M.Durum ASC, M.MakineAdi ASC";
                            $stmt = sqlsrv_query($conn, $sql);
                        } else {
                            $sql = "SELECT *, '' as SirketAdi FROM Makineler WHERE SirketID = ? ORDER BY Durum ASC, MakineAdi ASC";
                            $stmt = sqlsrv_query($conn, $sql, array($sirket_id));
                        }

                        if ($stmt) {
                            while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
                                $resim_yolu = (!empty($row['Resim']) && file_exists("img/" . $row['Resim'])) ? "img/" . $row['Resim'] : "img/no-image.png";
                                
                                // PASİF MAKİNE İÇİN STİL AYARI
                                $satir_style = ($row['Durum'] == 'Pasif') ? "opacity: 0.6; background-color: #f8f9fa;" : "";
                                $badge_class = ($row['Durum'] == 'Pasif') ? 'bg-secondary' : (($row['Durum'] == 'Aktif') ? 'bg-success' : 'bg-warning');

                                echo "<tr style='$satir_style'>";
                                echo "<td><img src='$resim_yolu' class='rounded border' style='width: 50px; height: 50px; object-fit: cover;'></td>";
                                echo "<td>" . htmlspecialchars($row['MakineKodu']) . "</td>";
                                echo "<td><strong>" . htmlspecialchars($row['MakineAdi']) . "</strong></td>";
                                if($is_super_admin) { echo "<td>" . htmlspecialchars($row['SirketAdi']) . "</td>"; }
                                echo "<td>" . htmlspecialchars($row['Lokasyon']) . "</td>";
                                echo "<td><span class='badge $badge_class'>" . htmlspecialchars($row['Durum']) . "</span></td>";
                                
                                echo "<td class='text-end'>";
                                // Pasif makinelerde butonlar kısıtlı olabilir veya aktif etme butonu konabilir
                                echo "<a href='makine_detay.php?id=" . $row['MakineID'] . "' class='btn btn-sm btn-outline-primary me-1'><i class='bi bi-search'></i></a>";
                                
                                // Silme (Pasife Alma) butonu
                                if ($row['Durum'] != 'Pasif') {
                                    echo "<a href='makine_sil.php?id=" . $row['MakineID'] . "' class='btn btn-sm btn-outline-danger btn-sil'><i class='bi bi-trash'></i></a>";
                                } else {
                                    // İstenirse buraya "Geri Yükle" butonu eklenebilir
                                    echo "<button class='btn btn-sm btn-secondary' disabled><i class='bi bi-archive'></i> Pasif</button>";
                                }
                                echo "</td></tr>";
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div> 
        </div> 
    </div> 
</div> 
<?php include 'includes/footer.php'; ?>