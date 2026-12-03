<?php
$current_page = basename($_SERVER['PHP_SELF']);
$role = $role ?? ($_SESSION['user_role'] ?? '');
?>
<style>
    nav.sidebar {
        background: linear-gradient(180deg, #14532d 0%, #166534 100%) !important;
        color: #ffffff !important;
        border-right: 1px solid #15803d !important;
    }

    nav.sidebar .sidebar-header {
        background: rgba(20, 83, 45, 0.55) !important;
        border-bottom: 1px solid rgba(187, 247, 208, 0.2) !important;
    }

    nav.sidebar .sidebar-header h2 {
        color: #ffffff !important;
    }

    nav.sidebar .nav-link {
        color: #dcfce7 !important;
        border-radius: 8px;
        transition: background-color 0.2s ease, color 0.2s ease;
    }

    nav.sidebar .nav-link:hover {
        background-color: rgba(255, 255, 255, 0.14) !important;
        color: #ffffff !important;
    }

    nav.sidebar .nav-link.active {
        background-color: #16a34a !important;
        color: #ffffff !important;
        font-weight: 600;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.14);
    }

    nav.sidebar .sidebar-logout-item {
        margin-top: 12px;
        padding-top: 12px;
        border-top: 1px solid rgba(187, 247, 208, 0.22);
    }

    nav.sidebar i,
    nav.sidebar svg,
    nav.sidebar .menu-icon,
    nav.sidebar .nav-icon,
    nav.sidebar .icon {
        display: none !important;
    }
</style>

<nav class="sidebar">
    <div class="sidebar-header">
        <h2><?php echo htmlspecialchars(APP_NAME); ?></h2>
    </div>

    <ul class="sidebar-nav">
        <li class="nav-item">
            <a href="dashboard.php" class="nav-link <?php echo ($current_page === 'dashboard.php') ? 'active' : ''; ?>">
                Dashboard
            </a>
        </li>

        <?php if ($role === 'admin' || $role === 'kasir'): ?>
        <li class="nav-item">
            <a href="penjualan.php" class="nav-link <?php echo ($current_page === 'penjualan.php') ? 'active' : ''; ?>">
                Penjualan
            </a>
        </li>
        <li class="nav-item">
            <a href="laporan_penjualan.php" class="nav-link <?php echo ($current_page === 'laporan_penjualan.php') ? 'active' : ''; ?>">
                Laporan Penjualan
            </a>
        </li>
        <?php endif; ?>

        <?php if ($role === 'admin' || $role === 'gudang'): ?>
        <li class="nav-item">
            <a href="barang.php" class="nav-link <?php echo ($current_page === 'barang.php') ? 'active' : ''; ?>">
                Data Barang
            </a>
        </li>
        <li class="nav-item">
            <a href="pembelian.php" class="nav-link <?php echo ($current_page === 'pembelian.php') ? 'active' : ''; ?>">
                Pembelian
            </a>
        </li>
        <li class="nav-item">
            <a href="laporan_pembelian.php" class="nav-link <?php echo ($current_page === 'laporan_pembelian.php') ? 'active' : ''; ?>">
                Laporan Pembelian
            </a>
        </li>
        <li class="nav-item">
            <a href="stok.php" class="nav-link <?php echo ($current_page === 'stok.php') ? 'active' : ''; ?>">
                Manajemen Stok
            </a>
        </li>
        <?php endif; ?>

        <?php if ($role === 'admin'): ?>
        <li class="nav-item">
            <a href="kategori.php" class="nav-link <?php echo ($current_page === 'kategori.php') ? 'active' : ''; ?>">
                Kategori Barang
            </a>
        </li>
        <li class="nav-item">
            <a href="vendor.php" class="nav-link <?php echo ($current_page === 'vendor.php') ? 'active' : ''; ?>">
                Vendor
            </a>
        </li>
        <li class="nav-item">
            <a href="customer.php" class="nav-link <?php echo ($current_page === 'customer.php') ? 'active' : ''; ?>">
                Customer
            </a>
        </li>
        <li class="nav-item">
            <a href="users.php" class="nav-link <?php echo ($current_page === 'users.php') ? 'active' : ''; ?>">
                Manajemen User
            </a>
        </li>
        <li class="nav-item">
            <a href="pengaturan.php" class="nav-link <?php echo ($current_page === 'pengaturan.php') ? 'active' : ''; ?>">
                Pengaturan
            </a>
        </li>
        <?php endif; ?>

        <li class="nav-item sidebar-logout-item">
            <a href="logout.php" class="nav-link <?php echo ($current_page === 'logout.php') ? 'active' : ''; ?>">
                Logout
            </a>
        </li>
    </ul>
</nav>