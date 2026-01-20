<?php
include 'includes/header.php';

// Güvenlik: Sadece Servis Admini girebilir
if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] != 'ServisAdmin') {
    header("Location: dashboard.php");
    exit();
}

require_once 'includes/db_connect.php';
?>

<div class="container-fluid" style="max-width: 1200px;">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Sistem Hareket Kayıtları (Loglar)</h1>
    </div>

    <div class="card shadow-sm border-0 border-top border-4 border-dark">
        <div class="card-body">
            <div class="table-responsive">
                
                <table class="table table-hover table-sm align-middle veri-tablosu">
                    <thead class="table-light">
                        <tr>
                            <th width="160">Tarih</th>
                            <th>Şirket</th>
                            <th>Kullanıcı</th>
                            <th>İşlem</th>
                            <th>Açıklama</th>
                            <th>IP Adresi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // En son yapılan işlem en üstte gelsin
                        $sql = "SELECT L.*, S.SirketAdi, K.AdSoyad 
                                FROM SistemLoglari L
                                LEFT JOIN Sirketler S ON L.SirketID = S.SirketID
                                LEFT JOIN Kullanicilar K ON L.KullaniciID = K.KullaniciID
                                ORDER BY L.Tarih DESC";
                        
                        $stmt = sqlsrv_query($conn, $sql);

                        if ($stmt) {
                            while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
                                
                                // İşlem türüne göre renkli etiket
                                $renk = 'secondary';
                                if ($row['IslemTuru'] == 'Giriş') $renk = 'success';
                                if ($row['IslemTuru'] == 'Çıkış') $renk = 'warning text-dark';
                                if ($row['IslemTuru'] == 'Silme') $renk = 'danger';
                                if ($row['IslemTuru'] == 'Ekleme') $renk = 'primary';
                                if ($row['IslemTuru'] == 'Güncelleme') $renk = 'info text-dark';

                                echo "<tr>";
                                echo "<td>" . $row['Tarih']->format('d.m.Y H:i:s') . "</td>";
                                echo "<td><small class='fw-bold'>" . htmlspecialchars($row['SirketAdi'] ? $row['SirketAdi'] : '-') . "</small></td>";
                                echo "<td>" . htmlspecialchars($row['AdSoyad'] ? $row['AdSoyad'] : 'Sistem/Misafir') . "</td>";
                                echo "<td><span class='badge bg-$renk'>{$row['IslemTuru']}</span></td>";
                                echo "<td>" . htmlspecialchars($row['Aciklama']) . "</td>";
                                echo "<td><small class='text-muted font-monospace'>{$row['IPAdresi']}</small></td>";
                                echo "</tr>";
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