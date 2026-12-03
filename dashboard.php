<?php
require_once 'config/config.php';
requireLogin();

require_once 'models/User.php';
require_once 'models/Barang.php';
require_once 'models/Penjualan.php';
require_once 'models/Pembelian.php';

$database = new Database();
$db = $database->getConnection();

$role = $_SESSION['user_role'];
$stats = [];

if ($role === 'admin' || $role === 'kasir') {
    $penjualan = new Penjualan($db);
    $total_penjualan_hari = $penjualan->getTotalPenjualanHari();
    $total_penjualan_bulan = $penjualan->getTotalPenjualanBulan();
    $total_transaksi_hari = $penjualan->getTotalTransaksiHari();
}

if ($role === 'admin' || $role === 'gudang') {
    $barang = new Barang($db);
    $total_barang = $barang->getTotalbarang();
    $barang_expired = $barang->getbarangExpired();
    $stok_minimum = $barang->getStokMinimum();

    $pembelian = new Pembelian($db);
    $total_pembelian_bulan = $pembelian->getTotalPembelianBulan();
}

$recent_penjualan = [];
$recent_pembelian = [];

if ($role === 'admin' || $role === 'kasir') {
    $stmt = $penjualan->readRecent(5);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $recent_penjualan[] = $row;
    }
}

if ($role === 'admin' || $role === 'gudang') {
    $stmt = $pembelian->readRecent(5);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $recent_pembelian[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dynamic.php">
    <style>
        .sidebar i,
        .sidebar svg,
        .sidebar .menu-icon,
        .sidebar .nav-icon,
        .sidebar .icon,
        nav.sidebar i,
        nav.sidebar svg,
        aside i,
        aside svg {
            display: none !important;
        }

        .card-badge-code {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            background: #dcfce7;
            color: #15803d;
        }

        .card-icon.warning .card-badge-code {
            background: #fef3c7;
            color: #b45309;
        }

        .card-icon.danger .card-badge-code {
            background: #fee2e2;
            color: #b91c1c;
        }

        .card-icon.info .card-badge-code {
            background: #e0f2fe;
            color: #0369a1;
        }

        .simple-welcome {
            margin-bottom: 1rem;
            padding: 0.85rem 1rem;
            border-radius: 8px;
        }

        .recent-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 1.25rem;
            margin-top: 1.25rem;
        }
    </style>
</head>
<body>
    <div class="main-container">
        <?php require_once 'sidebar.php'; ?>

        <main class="main-content">
            <header class="top-nav">
                <h1>Dashboard</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['nama_lengkap'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></div>
                        <div class="user-role"><?php echo ucfirst($_SESSION['user_role']); ?></div>
                    </div>
                </div>
            </header>

            <div class="content">
                <div class="alert alert-info simple-welcome">
                    Halo, <strong><?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></strong> (<?php echo ucfirst($_SESSION['user_role']); ?>). Pilih menu di samping untuk mulai bekerja.
                </div>

                <div class="dashboard-grid">
                    <?php if ($role === 'admin' || $role === 'kasir'): ?>
                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon primary">
                                <span class="card-badge-code">RP</span>
                            </div>
                            <div class="card-title">Penjualan Hari Ini</div>
                        </div>
                        <div class="card-value"><?php echo formatCurrency($total_penjualan_hari ?? 0); ?></div>
                        <div class="card-subtitle">Pendapatan hari ini</div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon success">
                                <span class="card-badge-code">TX</span>
                            </div>
                            <div class="card-title">Transaksi Hari Ini</div>
                        </div>
                        <div class="card-value"><?php echo (int)($total_transaksi_hari ?? 0); ?></div>
                        <div class="card-subtitle">Jumlah transaksi hari ini</div>
                    </div>
                    <?php endif; ?>

                    <?php if ($role === 'admin' || $role === 'gudang'): ?>
                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon warning">
                                <span class="card-badge-code">BRG</span>
                            </div>
                            <div class="card-title">Total Barang</div>
                        </div>
                        <div class="card-value"><?php echo (int)($total_barang ?? 0); ?></div>
                        <div class="card-subtitle">Jenis barang terdaftar</div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon danger">
                                <span class="card-badge-code">STK</span>
                            </div>
                            <div class="card-title">Stok Minimum</div>
                        </div>
                        <div class="card-value"><?php echo (int)($stok_minimum ?? 0); ?></div>
                        <div class="card-subtitle">Barang perlu restok</div>
                    </div>
                    <?php endif; ?>

                    <?php if ($role === 'admin'): ?>
                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon info">
                                <span class="card-badge-code">BLN</span>
                            </div>
                            <div class="card-title">Penjualan Bulan Ini</div>
                        </div>
                        <div class="card-value"><?php echo formatCurrency($total_penjualan_bulan ?? 0); ?></div>
                        <div class="card-subtitle">Pendapatan bulan ini</div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon primary">
                                <span class="card-badge-code">PBL</span>
                            </div>
                            <div class="card-title">Pembelian Bulan Ini</div>
                        </div>
                        <div class="card-value"><?php echo formatCurrency($total_pembelian_bulan ?? 0); ?></div>
                        <div class="card-subtitle">Belanja stok bulan ini</div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="recent-grid">
                    <?php if ($role === 'admin' || $role === 'kasir'): ?>
                    <div class="table-container">
                        <div class="table-header">
                            <h3 class="table-title">Penjualan Terbaru</h3>
                        </div>
                        <div>
                            <?php if (empty($recent_penjualan)): ?>
                                <p style="padding: 16px; text-align: center; color: #666;">Belum ada data penjualan</p>
                            <?php else: ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>No. Transaksi</th>
                                            <th>Total</th>
                                            <th>Waktu</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_penjualan as $row): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['no_transaksi']); ?></td>
                                            <td><?php echo formatCurrency($row['total_harga']); ?></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($row['tanggal_penjualan'])); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($role === 'admin' || $role === 'gudang'): ?>
                    <div class="table-container">
                        <div class="table-header">
                            <h3 class="table-title">Pembelian Terbaru</h3>
                        </div>
                        <div>
                            <?php if (empty($recent_pembelian)): ?>
                                <p style="padding: 16px; text-align: center; color: #666;">Belum ada data pembelian</p>
                            <?php else: ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>No. Faktur</th>
                                            <th>Total</th>
                                            <th>Tanggal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_pembelian as $row): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['no_faktur']); ?></td>
                                            <td><?php echo formatCurrency($row['total_harga']); ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($row['tanggal_pembelian'])); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>