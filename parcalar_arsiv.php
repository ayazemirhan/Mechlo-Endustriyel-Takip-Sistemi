<?php
include 'includes/header.php';

if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] != 'ServisAdmin') {
    header("Location: dashboard.php"); exit();
}

require_once 'includes/db_connect.php';
$sirket_id = $_SESSION['sirket_id'];
?>

<div class="container-fluid" style="max-width: 1200px;">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2 text-secondary">Silinen Parçalar (Arşiv)</h1>
        <a href="parcalar.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Depoya Dön
        </a>
    </div>

    <div class="card shadow-sm border-0 border-top border-4 border-secondary">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle veri-tablosu">
                    <thead class="table-light">
                        <tr>
                            <th>Parça Kodu</th>
                            <th>Parça Adı</th>
                            <th class="text-center">Stok</th>
                            <th class="text-end">İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // SADECE PASİF (SİLİNMİŞ) OLANLARI GETİR
                        $sql = "SELECT * FROM YedekParcalar WHERE Durum = 'Pasif' AND SirketID = ? ORDER BY ParcaAdi ASC";
                        $stmt = sqlsrv_query($conn, $sql, array($sirket_id));

                        if ($stmt) {
                            while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
                                echo "<tr>";
                                echo "<td class='text-muted text-decoration-line-through'>" . htmlspecialchars($row['ParcaKodu']) . "</td>";
                                echo "<td class='text-muted'>" . htmlspecialchars($row['ParcaAdi']) . "</td>";
                                echo "<td class='text-center text-muted'>" . $row['StokAdedi'] . "</td>";
                                
                                // GERİ YÜKLEME BUTONU
                                echo "<td class='text-end'>
                                        <a href='parca_geri_yukle.php?id=" . $row['ParcaID'] . "' class='btn btn-sm btn-success' onclick=\"return confirm('Bu parçayı tekrar aktif hale getirmek istiyor musunuz?');\">
                                            <i class='bi bi-arrow-counterclockwise'></i> Geri Yükle
                                        </a>
                                      </td>";
                                echo "</tr>";
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            <?php if (!sqlsrv_has_rows($stmt)): ?>
                <div class="alert alert-light text-center mt-3">Çöp kutusu boş. Silinen parça yok.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>