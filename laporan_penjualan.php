<?php
require_once 'config/config.php';
requireRole(['admin', 'kasir']);

require_once 'models/Penjualan.php';

$database = new Database();
$db = $database->getConnection();

$penjualan = new Penjualan($db);

$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

$filter_warning = '';
if ($start_date > $end_date) {
    $filter_warning = 'Tanggal mulai lebih besar dari tanggal selesai. Tanggal otomatis disesuaikan.';
    $temp = $start_date;
    $start_date = $end_date;
    $end_date = $temp;
}

$stmt = $penjualan->getLaporanPenjualan($start_date, $end_date);

$total_penjualan = 0;
$total_diskon = 0;
$total_transaksi = 0;
$laporan_data = [];
$daily_sales = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $nominal = (float)($row['total_harga'] ?? 0);
    $diskon = (float)($row['diskon'] ?? 0);

    $total_penjualan += $nominal;
    $total_diskon += $diskon;
    $total_transaksi++;
    $laporan_data[] = $row;

    $tgl_key = date('Y-m-d', strtotime($row['tanggal_penjualan']));
    if (!isset($daily_sales[$tgl_key])) {
        $daily_sales[$tgl_key] = [
            'label' => date('d/m', strtotime($tgl_key)),
            'total' => 0,
            'count' => 0
        ];
    }
    $daily_sales[$tgl_key]['total'] += $nominal;
    $daily_sales[$tgl_key]['count'] += 1;
}

ksort($daily_sales);
$chart_labels = array_column($daily_sales, 'label');
$chart_totals = array_column($daily_sales, 'total');
$chart_counts = array_column($daily_sales, 'count');

$rata_rata = $total_transaksi > 0 ? ($total_penjualan / $total_transaksi) : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - <?php echo htmlspecialchars(APP_NAME); ?></title>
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
        .chart-container,
        .chart-container:hover,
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
            min-width: 170px;
            flex: 1 1 170px;
        }

        .filter-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .chart-container {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 18px 20px;
            margin: 20px 0;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 14px;
        }

        .chart-title {
            margin: 0;
            font-size: 1.05rem;
            font-weight: 600;
            color: #14532d;
        }

        .chart-subtitle {
            font-size: 0.85rem;
            color: #6b7280;
        }

        .chart-canvas-wrap {
            position: relative;
            height: 290px;
            width: 100%;
            overflow: hidden;
        }

        .chart-empty {
            text-align: center;
            padding: 36px 16px;
            color: #6b7280;
            font-size: 0.92rem;
            background: #f9fafb;
            border-radius: 8px;
            border: 1px dashed #d1d5db;
        }

        .print-header {
            display: none;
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

            .print-header {
                display: block;
                margin-bottom: 16px;
                padding-bottom: 10px;
                border-bottom: 1px solid #333;
            }

            .print-header h2 {
                margin: 0 0 4px;
                font-size: 18px;
            }

            .print-header p {
                margin: 0;
                font-size: 13px;
                color: #333;
            }

            .dashboard-grid {
                display: grid !important;
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 10px !important;
                margin-bottom: 14px !important;
            }

            .dashboard-card,
            .chart-container,
            .table-container {
                box-shadow: none !important;
                border: 1px solid #ccc !important;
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
                <h1>Laporan Penjualan</h1>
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
                <div class="print-header">
                    <h2>Laporan Penjualan - <?php echo htmlspecialchars(APP_NAME); ?></h2>
                    <p>Periode: <?php echo date('d/m/Y', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date)); ?></p>
                </div>

                <?php if ($filter_warning): ?>
                    <div class="alert alert-warning" style="margin-bottom: 1rem;">
                        <?php echo htmlspecialchars($filter_warning); ?>
                    </div>
                <?php endif; ?>

                <div class="form-container">
                    <h3>Filter Periode</h3>
                    <form method="GET" class="filter-form-row">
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
                            <button type="button" onclick="window.print()" class="btn btn-secondary">Cetak</button>
                        </div>
                    </form>
                </div>

                <div class="dashboard-grid">
                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-title">Total Penjualan</div>
                        </div>
                        <div class="card-value"><?php echo formatCurrency($total_penjualan); ?></div>
                        <div class="card-subtitle"><?php echo date('d/m/Y', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date)); ?></div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-title">Total Transaksi</div>
                        </div>
                        <div class="card-value"><?php echo (int)$total_transaksi; ?></div>
                        <div class="card-subtitle">Transaksi tercatat</div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-title">Rata-rata per Transaksi</div>
                        </div>
                        <div class="card-value"><?php echo formatCurrency($rata_rata); ?></div>
                        <div class="card-subtitle">Nilai rata-rata per struk</div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-title">Total Diskon</div>
                        </div>
                        <div class="card-value"><?php echo formatCurrency($total_diskon); ?></div>
                        <div class="card-subtitle">Potongan harga diberikan</div>
                    </div>
                </div>

                <div class="chart-container">
                    <div class="chart-header">
                        <h3 class="chart-title">Grafik Penjualan Harian</h3>
                        <span class="chart-subtitle">Periode <?php echo date('d/m/Y', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date)); ?></span>
                    </div>

                    <?php if (empty($chart_labels)): ?>
                        <div class="chart-empty">Belum ada data penjualan untuk ditampilkan dalam grafik pada periode ini.</div>
                    <?php else: ?>
                        <div class="chart-canvas-wrap">
                            <canvas id="salesChart"></canvas>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="table-container">
                    <div class="table-header">
                        <h3 class="table-title">Detail Transaksi</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>No. Transaksi</th>
                                    <th>Kasir</th>
                                    <th>Diskon</th>
                                    <th>Total Harga</th>
                                    <th>Total Bayar</th>
                                    <th>Kembalian</th>
                                    <th>Tanggal</th>
                                    <th class="no-print">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($laporan_data)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; padding: 20px; color: #666;">
                                            Tidak ada data penjualan pada periode ini
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($laporan_data as $row): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['no_transaksi']); ?></td>
                                        <td><?php echo htmlspecialchars($row['kasir']); ?></td>
                                        <td><?php echo formatCurrency($row['diskon'] ?? 0); ?></td>
                                        <td><?php echo formatCurrency($row['total_harga']); ?></td>
                                        <td><?php echo formatCurrency($row['total_bayar']); ?></td>
                                        <td><?php echo formatCurrency($row['kembalian']); ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($row['tanggal_penjualan'])); ?></td>
                                        <td class="no-print">
                                            <a href="struk.php?id=<?php echo (int)$row['id']; ?>"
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

    <?php if (!empty($chart_labels)): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        (function() {
            const canvas = document.getElementById('salesChart');
            if (!canvas || typeof Chart === 'undefined') {
                return;
            }

            const labels = <?php echo json_encode($chart_labels); ?>;
            const totals = <?php echo json_encode($chart_totals); ?>;
            const counts = <?php echo json_encode($chart_counts); ?>;

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Total Penjualan (Rp)',
                        data: totals,
                        backgroundColor: 'rgba(22, 163, 74, 0.78)',
                        borderColor: '#15803d',
                        borderWidth: 1.5,
                        borderRadius: 6,
                        maxBarThickness: 44
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltip: {
                            enabled: true,
                            animation: false,
                            callbacks: {
                                label: function(context) {
                                    const val = Number(context.parsed.y || 0);
                                    const tx = counts[context.dataIndex] || 0;
                                    return 'Rp ' + new Intl.NumberFormat('id-ID').format(val) + ' (' + tx + ' transaksi)';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                                }
                            }
                        }
                    }
                }
            });
        })();
    </script>
    <?php endif; ?>
</body>
</html>