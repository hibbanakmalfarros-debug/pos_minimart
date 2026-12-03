<?php
class Penjualan {
    private $conn;
    private $table_name = "penjualan";

    public $id;
    public $no_transaksi;
    public $user_id;
    public $customer_id;
    public $diskon;
    public $ppn;
    public $total_harga;
    public $total_bayar;
    public $kembalian;
    public $note;
    public $tanggal_penjualan;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                  SET no_transaksi = :no_transaksi,
                      user_id = :user_id,
                      customer_id = :customer_id,
                      diskon = :diskon,
                      ppn = :ppn,
                      total_harga = :total_harga,
                      total_bayar = :total_bayar,
                      kembalian = :kembalian,
                      note = :note";

        $stmt = $this->conn->prepare($query);

        $no_transaksi = trim((string)$this->no_transaksi);
        $user_id = (int)$this->user_id;
        $customer_id = !empty($this->customer_id) ? (int)$this->customer_id : null;
        $diskon = is_numeric($this->diskon) ? (float)$this->diskon : 0;
        $ppn = is_numeric($this->ppn) ? (float)$this->ppn : 0;
        $total_harga = is_numeric($this->total_harga) ? (float)$this->total_harga : 0;
        $total_bayar = is_numeric($this->total_bayar) ? (float)$this->total_bayar : 0;
        $kembalian = is_numeric($this->kembalian) ? (float)$this->kembalian : 0;
        $note = ($this->note !== null && trim((string)$this->note) !== '') ? trim((string)$this->note) : null;

        $stmt->bindParam(':no_transaksi', $no_transaksi);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':customer_id', $customer_id, $customer_id === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':diskon', $diskon);
        $stmt->bindValue(':ppn', $ppn);
        $stmt->bindValue(':total_harga', $total_harga);
        $stmt->bindValue(':total_bayar', $total_bayar);
        $stmt->bindValue(':kembalian', $kembalian);
        $stmt->bindValue(':note', $note, $note === null ? PDO::PARAM_NULL : PDO::PARAM_STR);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    public function readAll() {
        $query = "SELECT p.*, u.nama_lengkap AS kasir
                  FROM " . $this->table_name . " p
                  LEFT JOIN users u ON p.user_id = u.id
                  ORDER BY p.tanggal_penjualan DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt;
    }

    public function readOne() {
        $query = "SELECT p.*, u.nama_lengkap AS kasir
                  FROM " . $this->table_name . " p
                  LEFT JOIN users u ON p.user_id = u.id
                  WHERE p.id = :id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->no_transaksi = $row['no_transaksi'];
            $this->user_id = $row['user_id'];
            $this->customer_id = $row['customer_id'];
            $this->diskon = $row['diskon'];
            $this->ppn = $row['ppn'];
            $this->total_harga = $row['total_harga'];
            $this->total_bayar = $row['total_bayar'];
            $this->kembalian = $row['kembalian'];
            $this->note = $row['note'];
            $this->tanggal_penjualan = $row['tanggal_penjualan'];
            return true;
        }

        return false;
    }

    public function readRecent($limit = 10) {
        $limit = max(1, (int)$limit);
        $query = "SELECT p.*, u.nama_lengkap AS kasir
                  FROM " . $this->table_name . " p
                  LEFT JOIN users u ON p.user_id = u.id
                  ORDER BY p.tanggal_penjualan DESC
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt;
    }

    public function getDetailPenjualan($penjualan_id) {
        $query = "SELECT dp.*, b.nama_barang, b.kode_barang
                  FROM detail_penjualan dp
                  LEFT JOIN barang b ON dp.barang_id = b.id
                  WHERE dp.penjualan_id = :penjualan_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':penjualan_id', $penjualan_id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt;
    }

    public function getTotalPenjualanHari() {
        $query = "SELECT COALESCE(SUM(total_harga), 0) AS total
                  FROM " . $this->table_name . "
                  WHERE DATE(tanggal_penjualan) = CURDATE()";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'] ?? 0;
    }

    public function getTotalPenjualanBulan() {
        $query = "SELECT COALESCE(SUM(total_harga), 0) AS total
                  FROM " . $this->table_name . "
                  WHERE MONTH(tanggal_penjualan) = MONTH(CURDATE())
                  AND YEAR(tanggal_penjualan) = YEAR(CURDATE())";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'] ?? 0;
    }

    public function getTotalTransaksiHari() {
        $query = "SELECT COUNT(*) AS total
                  FROM " . $this->table_name . "
                  WHERE DATE(tanggal_penjualan) = CURDATE()";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)($row['total'] ?? 0);
    }

    public function getLaporanPenjualan($start_date, $end_date) {
        $query = "SELECT p.*, u.nama_lengkap AS kasir
                  FROM " . $this->table_name . " p
                  LEFT JOIN users u ON p.user_id = u.id
                  WHERE DATE(p.tanggal_penjualan) BETWEEN :start_date AND :end_date
                  ORDER BY p.tanggal_penjualan DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();

        return $stmt;
    }

    public function generateNoTransaksi() {
        $prefix = 'TRX' . date('Ymd');
        $like = $prefix . '%';

        $query = "SELECT MAX(no_transaksi) AS max_no
                  FROM " . $this->table_name . "
                  WHERE no_transaksi LIKE :prefix";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':prefix', $like);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $next_number = 1;
        if (!empty($row['max_no'])) {
            $last_seq = (int)substr($row['max_no'], strlen($prefix));
            $next_number = $last_seq + 1;
        }

        return $prefix . str_pad($next_number, 4, '0', STR_PAD_LEFT);
    }
}
?>