<?php
require_once 'config/config.php';
requireRole(['admin']);

require_once 'models/Pengaturan.php';

$database = new Database();
$db = $database->getConnection();

$pengaturan = new Pengaturan($db);

$message = '';
$message_type = '';

$default_colors = [
    'warna_primary' => '#667eea',
    'warna_secondary' => '#764ba2',
    'warna_sidebar' => '#2c3e50',
    'warna_sidebar_header' => '#34495e',
    'warna_success' => '#27ae60',
    'warna_danger' => '#e74c3c',
    'warna_warning' => '#f39c12',
    'warna_info' => '#3498db',
];

if ($_POST && isset($_POST['action']) && $_POST['action'] === 'update') {
    $settings = [
        'nama_toko' => sanitizeInput($_POST['nama_toko'] ?? ''),
        'alamat_toko' => sanitizeInput($_POST['alamat_toko'] ?? ''),
        'telepon_toko' => sanitizeInput($_POST['telepon_toko'] ?? ''),
        'email_toko' => sanitizeInput($_POST['email_toko'] ?? ''),
        'ppn_persen' => sanitizeInput($_POST['ppn_persen'] ?? '10'),
        'footer_struk' => sanitizeInput($_POST['footer_struk'] ?? ''),
        'warna_primary' => sanitizeInput($_POST['warna_primary'] ?? $default_colors['warna_primary']),
        'warna_secondary' => sanitizeInput($_POST['warna_secondary'] ?? $default_colors['warna_secondary']),
        'warna_sidebar' => sanitizeInput($_POST['warna_sidebar'] ?? $default_colors['warna_sidebar']),
        'warna_sidebar_header' => sanitizeInput($_POST['warna_sidebar_header'] ?? $default_colors['warna_sidebar_header']),
        'warna_success' => sanitizeInput($_POST['warna_success'] ?? $default_colors['warna_success']),
        'warna_danger' => sanitizeInput($_POST['warna_danger'] ?? $default_colors['warna_danger']),
        'warna_warning' => sanitizeInput($_POST['warna_warning'] ?? $default_colors['warna_warning']),
        'warna_info' => sanitizeInput($_POST['warna_info'] ?? $default_colors['warna_info'])
    ];

    if ($pengaturan->updateAll($settings)) {
        $message = 'Pengaturan berhasil diperbarui!';
        $message_type = 'success';
    } else {
        $message = 'Gagal memperbarui pengaturan!';
        $message_type = 'error';
    }
}

$settings = $pengaturan->getAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Aplikasi - <?php echo htmlspecialchars(APP_NAME); ?></title>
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

        .form-container,
        .form-container:hover,
        .btn,
        .btn:hover {
            transform: none !important;
        }

        .theme-header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }

        .color-control-row {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .color-control-row input[type="color"] {
            width: 68px;
            height: 40px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            padding: 0;
            background: transparent;
        }

        .color-control-row input[type="text"].hex-input {
            flex: 1;
            padding: 10px;
            border: 2px solid #e1e1e1;
            border-radius: 5px;
            font-family: monospace;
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
                <h1>Pengaturan Aplikasi</h1>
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
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($message_type); ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="form-container">
                    <h2>Pengaturan Umum</h2>
                    <form method="POST" id="pengaturanForm">
                        <input type="hidden" name="action" value="update">

                        <div class="form-group">
                            <label for="nama_toko">Nama Toko</label>
                            <input type="text" id="nama_toko" name="nama_toko"
                                   value="<?php echo htmlspecialchars($settings['nama_toko'] ?? APP_NAME); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="alamat_toko">Alamat Toko</label>
                            <textarea id="alamat_toko" name="alamat_toko" rows="3"><?php echo htmlspecialchars($settings['alamat_toko'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="telepon_toko">Telepon</label>
                                <input type="text" id="telepon_toko" name="telepon_toko"
                                       value="<?php echo htmlspecialchars($settings['telepon_toko'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="email_toko">Email</label>
                                <input type="email" id="email_toko" name="email_toko"
                                       value="<?php echo htmlspecialchars($settings['email_toko'] ?? ''); ?>">
                            </div>
                        </div>

                        <hr style="margin: 30px 0; border: none; border-top: 2px solid #e1e1e1;">

                        <h3 style="margin-bottom: 20px;">Pengaturan Pajak</h3>

                        <div class="form-group">
                            <label for="ppn_persen">PPN (%)</label>
                            <input type="number" id="ppn_persen" name="ppn_persen"
                                   value="<?php echo htmlspecialchars($settings['ppn_persen'] ?? '10'); ?>"
                                   min="0" max="100" step="0.1" required>
                            <small style="color: #666; display: block; margin-top: 5px;">
                                Persentase Pajak Pertambahan Nilai (PPN) yang akan diterapkan pada setiap transaksi penjualan
                            </small>
                        </div>

                        <hr style="margin: 30px 0; border: none; border-top: 2px solid #e1e1e1;">

                        <h3 style="margin-bottom: 20px;">Pengaturan Struk</h3>

                        <div class="form-group">
                            <label for="footer_struk">Footer Struk</label>
                            <textarea id="footer_struk" name="footer_struk" rows="3"
                                      placeholder="Contoh: Terima kasih atas kunjungan Anda!"><?php echo htmlspecialchars($settings['footer_struk'] ?? 'Terima kasih atas kunjungan Anda!'); ?></textarea>
                            <small style="color: #666; display: block; margin-top: 5px;">
                                Teks yang akan ditampilkan di bagian bawah struk
                            </small>
                        </div>

                        <hr style="margin: 30px 0; border: none; border-top: 2px solid #e1e1e1;">

                        <div class="theme-header-row">
                            <h3 style="margin: 0;">Pengaturan Warna Tema</h3>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="resetAllColors(true)">
                                Kembalikan Warna Awal
                            </button>
                        </div>

                        <?php
                        $color_fields = [
                            ['key' => 'warna_primary', 'label' => 'Warna Primary', 'hint' => 'Warna utama untuk tombol, link, dan elemen aktif'],
                            ['key' => 'warna_secondary', 'label' => 'Warna Secondary', 'hint' => 'Warna sekunder untuk gradient dan accent'],
                            ['key' => 'warna_sidebar', 'label' => 'Warna Sidebar', 'hint' => 'Warna latar belakang menu sidebar'],
                            ['key' => 'warna_sidebar_header', 'label' => 'Warna Header Sidebar', 'hint' => 'Warna bagian atas/header sidebar'],
                            ['key' => 'warna_success', 'label' => 'Warna Success', 'hint' => 'Warna status berhasil / stok aman'],
                            ['key' => 'warna_danger', 'label' => 'Warna Danger', 'hint' => 'Warna peringatan / stok habis'],
                            ['key' => 'warna_warning', 'label' => 'Warna Warning', 'hint' => 'Warna status pending / perhatian'],
                            ['key' => 'warna_info', 'label' => 'Warna Info', 'hint' => 'Warna tombol atau label informasi'],
                        ];

                        for ($i = 0; $i < count($color_fields); $i += 2):
                        ?>
                        <div class="form-row">
                            <?php for ($j = $i; $j < $i + 2 && $j < count($color_fields); $j++): ?>
                                <?php
                                $f = $color_fields[$j];
                                $k = $f['key'];
                                $val = $settings[$k] ?? $default_colors[$k];
                                $def = $default_colors[$k];
                                ?>
                                <div class="form-group">
                                    <label for="<?php echo htmlspecialchars($k); ?>"><?php echo htmlspecialchars($f['label']); ?></label>
                                    <div class="color-control-row">
                                        <input type="color" id="<?php echo htmlspecialchars($k); ?>" name="<?php echo htmlspecialchars($k); ?>"
                                               value="<?php echo htmlspecialchars($val); ?>"
                                               data-default="<?php echo htmlspecialchars($def); ?>">
                                        <input type="text" class="hex-input" id="<?php echo htmlspecialchars($k); ?>_hex"
                                               value="<?php echo htmlspecialchars($val); ?>"
                                               data-target="<?php echo htmlspecialchars($k); ?>">
                                        <button type="button" class="btn btn-secondary btn-sm"
                                                onclick="resetSingleColor('<?php echo htmlspecialchars($k); ?>', '<?php echo htmlspecialchars($def); ?>')">
                                            Reset
                                        </button>
                                    </div>
                                    <small style="color: #666; display: block; margin-top: 5px;">
                                        <?php echo htmlspecialchars($f['hint']); ?> (Default: <?php echo htmlspecialchars($def); ?>)
                                    </small>
                                </div>
                            <?php endfor; ?>
                        </div>
                        <?php endfor; ?>

                        <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                            <strong>Tips:</strong> Gunakan color picker untuk memilih warna, klik <strong>Reset</strong> pada warna tertentu, atau klik <strong>Kembalikan Warna Awal</strong> untuk mengembalikan semua warna ke bawaan awal lalu klik <strong>Simpan Pengaturan</strong>.
                        </div>

                        <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 20px;">
                            <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
                            <button type="button" class="btn btn-secondary" onclick="resetAllColors(false)">Kembalikan Warna Awal</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script>
        const DEFAULT_COLORS = <?php echo json_encode($default_colors); ?>;

        document.querySelectorAll('input[type="color"]').forEach(colorInput => {
            colorInput.addEventListener('input', function() {
                const hexInput = document.getElementById(this.id + '_hex');
                if (hexInput) {
                    hexInput.value = this.value;
                }
            });
        });

        document.querySelectorAll('input.hex-input').forEach(hexInput => {
            hexInput.addEventListener('input', function() {
                const targetId = this.dataset.target;
                const colorInput = document.getElementById(targetId);
                if (colorInput && /^#[0-9A-Fa-f]{6}$/.test(this.value.trim())) {
                    colorInput.value = this.value.trim();
                }
            });
        });

        function resetSingleColor(inputId, defaultHex) {
            const colorInput = document.getElementById(inputId);
            const hexInput = document.getElementById(inputId + '_hex');
            if (colorInput) {
                colorInput.value = defaultHex;
            }
            if (hexInput) {
                hexInput.value = defaultHex;
            }
        }

        function resetAllColors(autoSave) {
            if (!confirm('Kembalikan semua warna tema ke tampilan awal?')) {
                return;
            }

            Object.entries(DEFAULT_COLORS).forEach(([key, hex]) => {
                resetSingleColor(key, hex);
            });

            if (autoSave) {
                const form = document.getElementById('pengaturanForm');
                if (form) {
                    form.submit();
                }
            }
        }
    </script>
</body>
</html>