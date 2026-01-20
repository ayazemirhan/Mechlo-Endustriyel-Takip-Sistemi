<?php
session_start();
// Eğer kullanıcı zaten giriş yapmışsa direkt panele atalım
if (isset($_SESSION['kullanici_id'])) {
    if ($_SESSION['rol'] == 'Teknisyen') {
        header("Location: teknisyen.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mechlo - Endüstriyel Bakım Çözümleri</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;700;800&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Nunito', sans-serif; overflow-x: hidden; }
        
        /* Navbar */
        .navbar { transition: all 0.3s; padding: 1.2rem 0; }
        .navbar-brand { font-weight: 800; font-size: 1.5rem; color: #4e73df !important; }
        
        /* Hero Section (Giriş Kısmı) */
        .hero {
            background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);
            min-height: 85vh;
            display: flex;
            align-items: center;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        /* Dekoratif Daireler */
        .circle {
            position: absolute; border-radius: 50%; background: rgba(255,255,255,0.1);
        }
        .c1 { width: 300px; height: 300px; top: -50px; right: -50px; }
        .c2 { width: 150px; height: 150px; bottom: 50px; left: 50px; }

        .hero h1 { font-weight: 800; font-size: 3.5rem; line-height: 1.2; margin-bottom: 1.5rem; }
        .hero p { font-size: 1.25rem; margin-bottom: 2rem; opacity: 0.9; }

        /* Özellik Kartları */
        .feature-card {
            border: none;
            border-radius: 1rem;
            padding: 2rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
            background: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        .icon-box {
            width: 60px; height: 60px;
            background: #eef2ff; color: #4e73df;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.8rem; margin-bottom: 1.5rem;
        }

        /* Hakkımızda */
        .about-section { background-color: #f8f9fc; padding: 5rem 0; }
        
        /* Footer */
        footer { background: #2c3e50; color: white; padding: 2rem 0; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="bi bi-cpu-fill"></i> Mechlo</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item"><a class="nav-link px-3 fw-bold" href="#ozellikler">Özellikler</a></li>
                    <li class="nav-item"><a class="nav-link px-3 fw-bold" href="#hakkimizda">Hakkımızda</a></li>
                    <li class="nav-item ms-2">
                        <a href="login.php" class="btn btn-outline-primary rounded-pill px-4 fw-bold">Giriş Yap</a>
                    </li>
                    <li class="nav-item ms-2">
                        <a href="kayit_ol.php" class="btn btn-primary rounded-pill px-4 fw-bold">Şirket Kaydı</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <header class="hero">
        <div class="circle c1"></div>
        <div class="circle c2"></div>
        <div class="container position-relative z-index-1">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1>Makineleriniz Güvende, İşiniz Kontrol Altında.</h1>
                    <p>Mechlo ile arıza takibi, periyodik bakım planlaması ve stok yönetimini tek bir platformdan yönetin. Verimliliğinizi artırın.</p>
                    <div class="d-flex gap-3">
                        <a href="kayit_ol.php" class="btn btn-light btn-lg text-primary fw-bold px-5 shadow">Hemen Başla</a>
                        <a href="login.php" class="btn btn-outline-light btn-lg px-4 fw-bold">Giriş Yap</a>
                    </div>
                </div>
                <div class="col-lg-6 d-none d-lg-block text-center">
                    <i class="bi bi-speedometer2" style="font-size: 15rem; color: rgba(255,255,255,0.2);"></i>
                </div>
            </div>
        </div>
    </header>

    <section id="ozellikler" class="py-5">
        <div class="container py-5">
            <div class="text-center mb-5">
                <h6 class="text-primary fw-bold text-uppercase">Neler Yapabilirsiniz?</h6>
                <h2 class="fw-bold">Profesyonel Bakım Yönetimi</h2>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="icon-box"><i class="bi bi-exclamation-triangle"></i></div>
                        <h4>Arıza Takibi</h4>
                        <p class="text-muted">Makinelerinizdeki arızaları anlık bildirin, teknisyen atayın ve çözüm sürecini adım adım izleyin.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="icon-box"><i class="bi bi-calendar-check"></i></div>
                        <h4>Periyodik Bakım</h4>
                        <p class="text-muted">Bakım takviminizi oluşturun. Zamanı gelen bakımları sistem size otomatik hatırlatsın.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="icon-box"><i class="bi bi-box-seam"></i></div>
                        <h4>Stok Entegrasyonu</h4>
                        <p class="text-muted">Bakımda kullanılan parçalar deponuzdan otomatik düşsün. Maliyetleri kuruşu kuruşuna takip edin.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="hakkimizda" class="about-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-4 mb-lg-0">
                    <div class="p-5 bg-white rounded-4 shadow-sm border border-primary border-opacity-10">
                        <i class="bi bi-quote fs-1 text-primary mb-3"></i>
                        <h3 class="fw-bold mb-4">Biz Kimiz?</h3>
                        <p class="lead text-dark">Mechlo, endüstriyel işletmelerin bakım süreçlerini dijitalleştirmek için tasarlanmış yeni nesil bir SaaS çözümüdür.</p>
                        <p class="text-muted">Amacımız, fabrikalardaki kağıt-kalem ile yürütülen bakım süreçlerini ortadan kaldırmak; arıza sürelerini (Downtime) en aza indirmek ve işletmelere şeffaf, ölçülebilir bir yönetim paneli sunmaktır.</p>
                    </div>
                </div>
                <div class="col-lg-6 ps-lg-5">
                    <div class="row g-4">
                        <div class="col-6">
                            <div class="h2 fw-bold text-primary">50+</div>
                            <p class="text-muted">Kayıtlı Şirket</p>
                        </div>
                        <div class="col-6">
                            <div class="h2 fw-bold text-primary">1000+</div>
                            <p class="text-muted">Yönetilen Makine</p>
                        </div>
                        <div class="col-6">
                            <div class="h2 fw-bold text-primary">%99</div>
                            <p class="text-muted">Müşteri Memnuniyeti</p>
                        </div>
                        <div class="col-6">
                            <div class="h2 fw-bold text-primary">7/24</div>
                            <p class="text-muted">Kesintisiz Destek</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="text-center">
        <div class="container">
            <div class="mb-3">
                <i class="bi bi-cpu-fill fs-3"></i> 
                <span class="fw-bold fs-4 ms-2">Mechlo</span>
            </div>
            <p class="mb-0 text-white-50">&copy; 2025 Mechlo Teknik Servis Yazılımları. Tüm hakları saklıdır.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>