<?php
require_once 'config/config.php';
requireRole(['admin', 'gudang']);

require_once 'models/Pembelian.php';

$database = new Database();
$db = $database->getConnection();

$pembelian = new Pembelian($db);

$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$search = trim((string)($_GET['search'] ?? ''));
$status_filter = trim((string)($_GET['status'] ?? ''));

$filter_warning = '';
if ($start_date > $end_date) {
    $filter_warning = 'Tanggal mulai lebih besar dari tanggal selesai. Tanggal otomatis disesuaikan.';
    $temp = $start_date;
    $start_date = $end_date;
    $end_date = $temp;
}

$stmt = $pembelian->getLaporanPembelian($start_date, $end_date);

$total_pembelian = 0;
$total_transaksi = 0;
$total_pending = 0;
$total_completed = 0;
$laporan_data = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $noFaktur = (string)($row['no_faktur'] ?? '');
    $namaVendor = (string)($row['nama_vendor'] ?? '');
    $statusRow = strtolower((string)($row['status'] ?? 'pending'));

    if ($search !== '') {
        $needle = strtolower($search);
        $matchFaktur = stripos($noFaktur, $needle) !== false;
        $matchVendor = stripos($namaVendor, $needle) !== false;
        if (!$matchFaktur && !$matchVendor) {
            continue;
        }
    }

    if ($status_filter !== '' && $status_filter !== 'all') {
        if ($status_filter === 'completed' && $statusRow !== 'completed') {
            continue;
        }
        if ($status_filter === 'pending' && $statusRow !== 'pending') {
            continue;
        }
    }

    $nominal = (float)($row['total_harga'] ?? 0);
    $total_pembelian += $nominal;
    $total_transaksi++;

    if ($statusRow === 'completed') {
        $total_completed++;
    } else {
        $total_pending++;
    }

    $row['status_normalized'] = $statusRow;
    $laporan_data[] = $row;
}

$rata_rata = $total_transaksi > 0 ? ($total_pembelian / $total_transaksi) : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pembelian - <?php echo htmlspecialchars(APP_NAME); ?></title>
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

        .main-content,
        .main-content *,
        .main-content *::before,
        .main-content *::after {
            animation: none !important;
            transition: none !important;
        }

        .dashboard-card,
        .dashboard-card:hover,
        .table-container,
        .table-container:hover,
        .btn,
        .btn:hover {
            transform: none !important;
        }

        .dashboard-card .card-header {
            gap: 0;
        }

        .filter-form-row {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: flex-end;
        }

        .filter-form-row .form-group {
            margin-bottom: 0;
            min-width: 165px;
            flex: 1 1 165px;
        }

        .filter-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .status-pill {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 700;
        }

        .status-pill.selesai {
            background: #dcfce7;
            color: #15803d;
            border: 1px solid #86efac;
        }

        .status-pill.pending {
            background: #fef3c7;
            color: #b45309;
            border: 1px solid #fcd34d;
        }

        .status-summary-inline {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 6px;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        @media print {
            .sidebar,
            .top-nav,
            .form-container,
            .btn,
            .no-print {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
            }

            .content {
                padding: 0 !important;
            }

            .table-container {
                box-shadow: none !important;
                border: 1px solid #000 !important;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <?php
        $role = $_SESSION['user_role'];
        require_once 'sidebar.php';
        ?>

        <main class="main-content">
            <header class="top-nav">
                <h1>Laporan Pembelian</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['nama_lengkap'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></div>
                        <div class="user-role"><?php echo ucfirst(htmlspecialchars($_SESSION['user_role'])); ?></div>
                    </div>
                </div>
            </header>

            <div class="content">
                <?php if ($filter_warning): ?>
                    <div class="alert alert-warning" style="margin-bottom: 1rem;">
                        <?php echo htmlspecialchars($filter_warning); ?>
                    </div>
                <?php endif; ?>

                <div class="form-container">
                    <h3>Filter & Pencarian Laporan</h3>
                    <form method="GET" class="filter-form-row">
                        <div class="form-group">
                            <label for="search">Cari No. Faktur / Vendor</label>
                            <input type="text" id="search" name="search"
                                   placeholder="Contoh: FKT-2026... atau PT Maju"
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="form-group">
                            <label for="status">Status Pembelian</label>
                            <select id="status" name="status">
                                <option value="all" <?php echo ($status_filter === '' || $status_filter === 'all') ? 'selected' : ''; ?>>Semua Status</option>
                                <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Selesai</option>
                                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="start_date">Tanggal Mulai</label>
                            <input type="date" id="start_date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>">
                        </div>
                        <div class="form-group">
                            <label for="end_date">Tanggal Selesai</label>
                            <input type="date" id="end_date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>">
                        </div>
                        <div class="filter-actions">
                            <button type="submit" class="btn btn-primary">Filter</button>
                            <a href="laporan_pembelian.php" class="btn btn-secondary">Reset</a>
                            <button type="button" onclick="window.print()" class="btn btn-secondary">Cetak</button>
                        </div>
                    </form>
                </div>

                <div class="dashboard-grid">
                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-title">Total Pembelian</div>
                        </div>
                        <div class="card-value"><?php echo formatCurrency($total_pembelian); ?></div>
                        <div class="card-subtitle">Periode: <?php echo date('d/m/Y', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date)); ?></div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-title">Total Transaksi</div>
                        </div>
                        <div class="card-value"><?php echo (int)$total_transaksi; ?></div>
                        <div class="card-subtitle">Jumlah transaksi sesuai filter</div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-title">Rata-rata per Transaksi</div>
                        </div>
                        <div class="card-value"><?php echo formatCurrency($rata_rata); ?></div>
                        <div class="card-subtitle">Nilai rata-rata per faktur</div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-title">Ringkasan Status</div>
                        </div>
                        <div class="card-value">Selesai: <?php echo (int)$total_completed; ?> | Pending: <?php echo (int)$total_pending; ?></div>
                        <div class="status-summary-inline">
                            <span class="status-pill selesai">Selesai: <?php echo (int)$total_completed; ?></span>
                            <span class="status-pill pending">Pending: <?php echo (int)$total_pending; ?></span>
                        </div>
                    </div>
                </div>

                <div class="table-container">
                    <div class="table-header">
                        <h3 class="table-title">Detail Laporan Pembelian</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>No. Faktur</th>
                                    <th>Vendor</th>
                                    <th>User</th>
                                    <th>Total Harga</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                    <th class="no-print">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($laporan_data)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; padding: 20px; color: #666;">
                                            Tidak ada data pembelian yang sesuai dengan filter atau pencarian
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($laporan_data as $row): ?>
                                    <?php $isCompleted = ($row['status_normalized'] === 'completed'); ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['no_faktur']); ?></td>
                                        <td><?php echo htmlspecialchars($row['nama_vendor'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($row['user_name'] ?? '-'); ?></td>
                                        <td><?php echo formatCurrency($row['total_harga']); ?></td>
                                        <td>
                                            <span class="status-pill <?php echo $isCompleted ? 'selesai' : 'pending'; ?>">
                                                <?php echo $isCompleted ? 'Selesai' : 'Pending'; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($row['tanggal_pembelian'])); ?></td>
                                        <td class="no-print">
                                            <a href="struk_pembelian.php?id=<?php echo (int)$row['id']; ?>"
                                               class="btn btn-info btn-sm" target="_blank">Struk</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>