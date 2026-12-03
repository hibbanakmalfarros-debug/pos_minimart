<?php
require_once 'config/config.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Sistem Point of Sale Minimarket</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.55;
            color: #1f2937;
            background-color: #f8fafc;
            overflow-x: hidden;
        }

        .navbar {
            background: #ffffff;
            border-bottom: 1px solid #e5e7eb;
            padding: 0.85rem 0;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .nav-container {
            max-width: 1140px;
            margin: 0 auto;
            padding: 0 1.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
        }

        .logo {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.2rem;
            font-weight: 700;
            color: #15803d;
            text-decoration: none;
        }

        .nav-links {
            display: flex;
            gap: 1.25rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .nav-links a {
            color: #374151;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 500;
            transition: color 0.2s;
        }

        .nav-links a:hover {
            color: #16a34a;
        }

        .btn-login {
            background: #16a34a;
            color: #ffffff !important;
            padding: 0.45rem 1.15rem;
            border-radius: 8px;
            font-weight: 600;
            transition: background 0.2s, transform 0.2s;
        }

        .btn-login:hover {
            background: #15803d;
            transform: translateY(-1px);
        }

        .hero {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            color: #14532d;
            padding: 6.25rem 1.25rem 3.5rem;
            margin-top: 56px;
            border-bottom: 1px solid #bbf7d0;
        }

        .hero-content {
            max-width: 760px;
            margin: 0 auto;
            text-align: center;
        }

        .hero-badge {
            display: inline-block;
            background: #ffffff;
            color: #15803d;
            border: 1px solid #86efac;
            padding: 0.25rem 0.75rem;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 0.9rem;
        }

        .hero h1 {
            font-size: 2.25rem;
            line-height: 1.25;
            margin-bottom: 0.85rem;
            color: #14532d;
        }

        .hero p {
            font-size: 1.05rem;
            color: #374151;
            margin-bottom: 1.5rem;
        }

        .hero-buttons {
            display: flex;
            gap: 0.85rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-primary {
            background: #16a34a;
            color: #ffffff;
            padding: 0.7rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.98rem;
            transition: background 0.2s, transform 0.2s;
            display: inline-block;
        }

        .btn-primary:hover {
            background: #15803d;
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: #ffffff;
            color: #15803d;
            padding: 0.7rem 1.5rem;
            border: 1px solid #16a34a;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.98rem;
            transition: background 0.2s, color 0.2s;
            display: inline-block;
        }

        .btn-secondary:hover {
            background: #16a34a;
            color: #ffffff;
        }

        .container {
            max-width: 1140px;
            margin: 0 auto;
            padding: 0 1.25rem;
        }

        .features {
            padding: 3rem 0;
            background: #ffffff;
        }

        .section-title {
            text-align: center;
            font-size: 1.65rem;
            margin-bottom: 1.75rem;
            color: #111827;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 1.25rem;
        }

        .feature-card {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            padding: 1.35rem;
            border-radius: 12px;
            transition: transform 0.2s, box-shadow 0.2s, border-color 0.2s;
        }

        .feature-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(21, 128, 61, 0.08);
            border-color: #86efac;
        }

        .feature-icon {
            font-size: 1.6rem;
            margin-bottom: 0.5rem;
        }

        .feature-card h3 {
            font-size: 1.1rem;
            margin-bottom: 0.4rem;
            color: #14532d;
        }

        .feature-card p {
            color: #4b5563;
            font-size: 0.92rem;
        }

        .stats {
            background: #15803d;
            color: #ffffff;
            padding: 2rem 0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            text-align: center;
        }

        .stat-item h3 {
            font-size: 1.75rem;
            margin-bottom: 0.2rem;
        }

        .stat-item p {
            font-size: 0.92rem;
            opacity: 0.92;
        }

        .support-section {
            padding: 2.75rem 0;
            background: #f8fafc;
        }

        .support-box {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-left: 4px solid #16a34a;
            border-radius: 12px;
            padding: 1.5rem;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
        }

        .support-box h2 {
            font-size: 1.35rem;
            color: #111827;
            margin-bottom: 0.35rem;
        }

        .support-box p {
            color: #4b5563;
            font-size: 0.95rem;
        }

        .support-contact {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            font-size: 0.92rem;
            color: #1f2937;
        }

        .footer {
            background: #111827;
            color: #d1d5db;
            padding: 1.5rem 0;
            text-align: center;
            font-size: 0.9rem;
        }

        .footer p + p {
            margin-top: 0.35rem;
            color: #9ca3af;
        }

        @media (max-width: 768px) {
            .hero {
                padding: 5.5rem 1rem 2.75rem;
            }

            .hero h1 {
                font-size: 1.75rem;
            }

            .hero p {
                font-size: 0.96rem;
            }

            .nav-links {
                gap: 0.75rem;
            }

            .features,
            .support-section {
                padding: 2.25rem 0;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="#" class="logo">🛒 <?php echo APP_NAME; ?></a>
            <div class="nav-links">
                <a href="#features">Fitur</a>
                <a href="#support">Bantuan</a>
                <a href="login.php" class="btn-login">Masuk</a>
            </div>
        </div>
    </nav>

    <section class="hero">
        <div class="hero-content">
            <span class="hero-badge">Solusi Kasir & Stok Minimarket</span>
            <h1>Kelola Minimart Lebih Cepat & Tertata</h1>
            <p>Sistem Point of Sale untuk membantu kasir dan pengelola minimarket mencatat transaksi, memantau stok barang, dan menyusun laporan harian.</p>
            <div class="hero-buttons">
                <a href="login.php" class="btn-primary">Masuk ke Sistem</a>
                <a href="#features" class="btn-secondary">Lihat Fitur</a>
            </div>
        </div>
    </section>

    <section class="features" id="features">
        <div class="container">
            <h2 class="section-title">Fitur Utama</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">🧾</div>
                    <h3>Kasir & Transaksi</h3>
                    <p>Proses transaksi harian, pencarian produk cepat, diskon, dan cetak struk dengan alur yang sederhana.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">📦</div>
                    <h3>Stok & Pembelian</h3>
                    <p>Pantau ketersediaan barang, catat stok masuk dari supplier, dan cegah kehabisan produk laris.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">📊</div>
                    <h3>Laporan Penjualan</h3>
                    <p>Rekap penjualan dan pembelian secara berkala untuk memantau performa minimarket dengan jelas.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">👥</div>
                    <h3>Hak Akses Pengguna</h3>
                    <p>Pembagian peran pengguna (seperti Admin, Kasir, dan Gudang) agar pengelolaan data lebih aman.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="stats">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item">
                    <h3>Cepat</h3>
                    <p>Alur Kasir Praktis</p>
                </div>
                <div class="stat-item">
                    <h3>Terpantau</h3>
                    <p>Stok & Barang Masuk</p>
                </div>
                <div class="stat-item">
                    <h3>Terstruktur</h3>
                    <p>Laporan & Riwayat</p>
                </div>
                <div class="stat-item">
                    <h3>Fleksibel</h3>
                    <p>Akses Multi-Perangkat</p>
                </div>
            </div>
        </div>
    </section>

    <section class="support-section" id="support">
        <div class="container">
            <div class="support-box">
                <div>
                    <h2>Butuh Bantuan Penggunaan?</h2>
                    <p>Jika mengalami kendala login, input barang, atau pengaturan akun, hubungi tim bantuan atau admin sistem.</p>
                </div>
                <div class="support-contact">
                    <span><strong>Email Bantuan:</strong> support@minimart-pos.local</span>
                    <span><strong>Jam Layanan:</strong> Senin – Sabtu, 08.00 – 20.00 WIB</span>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. Hak cipta dilindungi.</p>
            <p>Kontak bantuan: support@minimart-pos.local</p>
        </div>
    </footer>

    <script>
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                const targetId = this.getAttribute('href');
                if (targetId && targetId !== '#') {
                    const target = document.querySelector(targetId);
                    if (target) {
                        e.preventDefault();
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                }
            });
        });
    </script>
</body>
</html>