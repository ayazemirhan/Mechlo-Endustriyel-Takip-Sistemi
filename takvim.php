<?php
include 'includes/header.php';

if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db_connect.php';

$rol = $_SESSION['rol'];
$user_id = $_SESSION['kullanici_id'];
$sirket_id = isset($_SESSION['sirket_id']) ? $_SESSION['sirket_id'] : 0;

$is_super_admin = ($rol == 'ServisAdmin');
$is_teknisyen = ($rol == 'Teknisyen');

$events = [];

// =============================================================
// 1. MANUEL PLANLANAN BAKIMLAR (GERÇEK İŞLER)
// =============================================================
$sql_manuel = "SELECT B.BakimID, B.PlanlananTarih, B.BakimTipi, B.Durum, M.MakineAdi, M.MakineID 
               FROM Bakimlar B 
               JOIN Makineler M ON B.MakineID = M.MakineID
               WHERE B.Durum != 'İptal Edildi'";

// FİLTRELER
if ($is_teknisyen) {
    // Teknisyen SADECE KENDİ İŞİNİ görür
    $sql_manuel .= " AND B.SorumluKullaniciID = $user_id";
} elseif (!$is_super_admin) {
    // Müşteri SADECE KENDİ ŞİRKETİNİ görür
    $sql_manuel .= " AND M.SirketID = $sirket_id";
}
// Admin her şeyi görür (Ekstra where yok)

$stmt_manuel = sqlsrv_query($conn, $sql_manuel);

if ($stmt_manuel) {
    while ($row = sqlsrv_fetch_array($stmt_manuel, SQLSRV_FETCH_ASSOC)) {
        
        $renk = '#3788d8'; // Mavi
        if ($row['BakimTipi'] == 'Arıza Onarımı') { $renk = '#d9534f'; } // Kırmızı
        if ($row['BakimTipi'] == 'Periyodik Bakım') { $renk = '#5cb85c'; } // Yeşil
        if ($row['Durum'] == 'Tamamlandı') { $renk = '#858796'; } // Gri

        // Teknisyen için tıklama linki "İşi Yap" sayfası olmalı
        // Diğerleri için "Detay" sayfası
        $link = $is_teknisyen ? "bakim_yap.php?id=" . $row['BakimID'] : "makine_detay.php?id=" . $row['MakineID'];

        $events[] = [
            'id' => 'manuel_' . $row['BakimID'],
            'title' => $row['MakineAdi'] . " (" . $row['BakimTipi'] . ")",
            'start' => $row['PlanlananTarih']->format('Y-m-d'),
            'color' => $renk,
            'url' => $link
        ];
    }
}

// =============================================================
// 2. OTOMATİK HESAPLANAN (SİSTEM ÖNERİSİ)
// Teknisyen bunları GÖRMEMELİ (Kafa karıştırmasın)
// =============================================================
if (!$is_teknisyen) { // Teknisyen değilse çalıştır
    
    $sql_auto = "SELECT M.MakineID, M.MakineAdi, M.SonBakimTarihi, M.BakimPeriyodu, M.BakimPeriyotBirim,
                 CASE 
                    WHEN M.BakimPeriyotBirim = 'Ay' THEN DATEADD(month, M.BakimPeriyodu, M.SonBakimTarihi)
                    WHEN M.BakimPeriyotBirim = 'Gun' THEN DATEADD(day, M.BakimPeriyodu, M.SonBakimTarihi)
                    WHEN M.BakimPeriyotBirim = 'Yil' THEN DATEADD(year, M.BakimPeriyodu, M.SonBakimTarihi)
                 END as GelecekBakim
                 FROM Makineler M
                 WHERE M.Durum != 'Pasif' AND M.BakimPeriyodu > 0";

    if (!$is_super_admin) {
        $sql_auto .= " AND M.SirketID = $sirket_id";
    }

    $stmt_auto = sqlsrv_query($conn, $sql_auto);

    if ($stmt_auto) {
        while ($row = sqlsrv_fetch_array($stmt_auto, SQLSRV_FETCH_ASSOC)) {
            if ($row['GelecekBakim']) {
                $events[] = [
                    'id' => 'auto_' . $row['MakineID'],
                    'title' => "⏰ PERİYODİK: " . $row['MakineAdi'],
                    'start' => $row['GelecekBakim']->format('Y-m-d'),
                    'color' => '#f6c23e',
                    'textColor' => '#000000',
                    'url' => 'makine_detay.php?id=' . $row['MakineID']
                ];
            }
        }
    }
}

$json_events = json_encode($events);
?>

<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>

<div class="container-fluid" style="max-width: 1200px;">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">İş Takvimi</h1>
        <?php if($is_teknisyen): ?>
            <a href="teknisyen.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> İş Emirlerim</a>
        <?php else: ?>
            <a href="dashboard.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Ana Panel</a>
        <?php endif; ?>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <div id='calendar'></div>
        </div>
    </div>
    
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var calendarEl = document.getElementById('calendar');
        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            locale: 'tr',
            headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,listWeek' },
            buttonText: { today: 'Bugün', month: 'Ay', list: 'Liste' },
            events: <?php echo $json_events; ?>
        });
        calendar.render();
    });
</script>

<style>
    #calendar { min-height: 700px; }
    .fc-event { cursor: pointer; text-decoration: none; }
    .fc-day-today { background-color: rgba(255, 243, 205, 0.3) !important; }
</style>

<?php include 'includes/footer.php'; ?>