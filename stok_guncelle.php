<?php
include 'includes/header.php';

if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login.php");
    exit();
}

// YETKİ KONTROLÜ
if ($_SESSION['rol'] != 'ServisAdmin') {
    header("Location: dashboard.php");
    exit();
}

require_once 'includes/db_connect.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $sql = "SELECT * FROM YedekParcalar WHERE ParcaID = ?";
    $stmt = sqlsrv_query($conn, $sql, array($id));
    $parca = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    if (!$parca) { die("Parça bulunamadı."); }
} else {
    header("Location: parcalar.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $islem_turu = $_POST['islem_turu'];
    $miktar = (int)$_POST['miktar'];
    $yeni_stok = $parca['StokAdedi'];

    if ($islem_turu == 'giris') { $yeni_stok += $miktar; } 
    else { $yeni_stok -= $miktar; }

    if ($yeni_stok < 0) {
        $error = "Hata: Stok adedi negatif olamaz!";
    } else {
        $sql_update = "UPDATE YedekParcalar SET StokAdedi = ? WHERE ParcaID = ?";
        if (sqlsrv_query($conn, $sql_update, array($yeni_stok, $id))) {
            header("Location: parcalar.php");
            exit();
        } else {
            $error = "Veritabanı hatası.";
        }
    }
}
?>

<div class="container-fluid" style="max-width: 600px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Stok Hareketi</h1>
        <a href="parcalar.php" class="btn btn-secondary">
            <i class="bi bi-x-circle me-1"></i> İptal
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-light py-3">
            <h5 class="mb-0 text-primary fw-bold"><?php echo htmlspecialchars($parca['ParcaAdi']); ?></h5>
            <small class="text-muted"><?php echo htmlspecialchars($parca['ParcaKodu']); ?></small>
        </div>
        <div class="card-body p-4">
            
            <div class="alert alert-info d-flex justify-content-between align-items-center shadow-sm">
                <span><i class="bi bi-box-seam me-2"></i> Mevcut Stok:</span>
                <span class="fs-4 fw-bold"><?php echo $parca['StokAdedi']; ?> <small class="fs-6">Adet</small></span>
            </div>

            <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-bold">İşlem Türü</label>
                    <select name="islem_turu" class="form-select form-select-lg" required>
                        <option value="giris">🟢 Stok Girişi (Ekle)</option>
                        <option value="cikis">🔴 Stok Çıkışı (Düş)</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold">İşlem Miktarı</label>
                    <input type="number" name="miktar" class="form-control form-control-lg" min="1" required placeholder="0">
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="bi bi-check-lg me-1"></i> Stoku Güncelle
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>