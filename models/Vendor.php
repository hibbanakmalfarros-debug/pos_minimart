<?php
class Vendor {
    private $conn;
    private $table_name = "vendor";
    private $has_pic_column = null;

    public $id;
    public $nama_vendor;
    public $penanggung_jawab;
    public $alamat;
    public $telepon;
    public $email;
    public $lastError = '';

    public function __construct($db) {
        $this->conn = $db;
    }

    private function hasPenanggungJawabColumn(): bool {
        if ($this->has_pic_column !== null) {
            return $this->has_pic_column;
        }

        try {
            $stmt = $this->conn->prepare("SHOW COLUMNS FROM " . $this->table_name . " LIKE 'penanggung_jawab'");
            $stmt->execute();
            $this->has_pic_column = $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            $this->has_pic_column = false;
        }

        return $this->has_pic_column;
    }

    public function isDuplicate(string $namaVendor, string $email = '', ?int $excludeId = null): bool {
        $this->lastError = '';
        $namaClean = trim($namaVendor);
        $emailClean = trim($email);

        if ($namaClean !== '') {
            $sqlNama = "SELECT id FROM " . $this->table_name . " WHERE LOWER(TRIM(nama_vendor)) = LOWER(:nama_vendor)";
            if ($excludeId !== null && $excludeId > 0) {
                $sqlNama .= " AND id != :exclude_id";
            }
            $sqlNama .= " LIMIT 1";

            $stmtNama = $this->conn->prepare($sqlNama);
            $stmtNama->bindParam(':nama_vendor', $namaClean);
            if ($excludeId !== null && $excludeId > 0) {
                $stmtNama->bindParam(':exclude_id', $excludeId, PDO::PARAM_INT);
            }
            $stmtNama->execute();

            if ($stmtNama->fetch(PDO::FETCH_ASSOC)) {
                $this->lastError = 'Nama vendor sudah terdaftar!';
                return true;
            }
        }

        if ($emailClean !== '') {
            $sqlEmail = "SELECT id FROM " . $this->table_name . " WHERE LOWER(TRIM(email)) = LOWER(:email)";
            if ($excludeId !== null && $excludeId > 0) {
                $sqlEmail .= " AND id != :exclude_id";
            }
            $sqlEmail .= " LIMIT 1";

            $stmtEmail = $this->conn->prepare($sqlEmail);
            $stmtEmail->bindParam(':email', $emailClean);
            if ($excludeId !== null && $excludeId > 0) {
                $stmtEmail->bindParam(':exclude_id', $excludeId, PDO::PARAM_INT);
            }
            $stmtEmail->execute();

            if ($stmtEmail->fetch(PDO::FETCH_ASSOC)) {
                $this->lastError = 'Email vendor sudah digunakan oleh vendor lain!';
                return true;
            }
        }

        return false;
    }

    public function create() {
        $namaClean = htmlspecialchars(strip_tags(trim((string)$this->nama_vendor)));
        $picClean = htmlspecialchars(strip_tags(trim((string)($this->penanggung_jawab ?? ''))));
        $alamatClean = htmlspecialchars(strip_tags(trim((string)$this->alamat)));
        $teleponClean = htmlspecialchars(strip_tags(trim((string)$this->telepon)));
        $emailClean = htmlspecialchars(strip_tags(trim((string)$this->email)));

        if ($this->isDuplicate($namaClean, $emailClean, null)) {
            return false;
        }

        $hasPic = $this->hasPenanggungJawabColumn();
        if ($hasPic) {
            $query = "INSERT INTO " . $this->table_name . "
                      (nama_vendor, penanggung_jawab, alamat, telepon, email)
                      VALUES (:nama_vendor, :penanggung_jawab, :alamat, :telepon, :email)";
        } else {
            $query = "INSERT INTO " . $this->table_name . "
                      (nama_vendor, alamat, telepon, email)
                      VALUES (:nama_vendor, :alamat, :telepon, :email)";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':nama_vendor', $namaClean);
        if ($hasPic) {
            $stmt->bindParam(':penanggung_jawab', $picClean);
        }
        $stmt->bindParam(':alamat', $alamatClean);
        $stmt->bindParam(':telepon', $teleponClean);
        $stmt->bindParam(':email', $emailClean);

        if ($stmt->execute()) {
            $this->nama_vendor = $namaClean;
            $this->penanggung_jawab = $picClean;
            $this->alamat = $alamatClean;
            $this->telepon = $teleponClean;
            $this->email = $emailClean;
            return true;
        }

        $this->lastError = 'Gagal menyimpan data vendor ke database!';
        return false;
    }

    public function readAll() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY nama_vendor ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt;
    }

    public function readOne() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $idClean = (int)$this->id;
        $stmt->bindParam(':id', $idClean, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->id = $row['id'];
            $this->nama_vendor = $row['nama_vendor'];
            $this->penanggung_jawab = $row['penanggung_jawab'] ?? '';
            $this->alamat = $row['alamat'];
            $this->telepon = $row['telepon'];
            $this->email = $row['email'];
            return true;
        }
        return false;
    }

    public function update() {
        $idClean = (int)$this->id;
        $namaClean = htmlspecialchars(strip_tags(trim((string)$this->nama_vendor)));
        $picClean = htmlspecialchars(strip_tags(trim((string)($this->penanggung_jawab ?? ''))));
        $alamatClean = htmlspecialchars(strip_tags(trim((string)$this->alamat)));
        $teleponClean = htmlspecialchars(strip_tags(trim((string)$this->telepon)));
        $emailClean = htmlspecialchars(strip_tags(trim((string)$this->email)));

        if ($this->isDuplicate($namaClean, $emailClean, $idClean)) {
            return false;
        }

        $hasPic = $this->hasPenanggungJawabColumn();
        if ($hasPic) {
            $query = "UPDATE " . $this->table_name . "
                      SET nama_vendor = :nama_vendor,
                          penanggung_jawab = :penanggung_jawab,
                          alamat = :alamat,
                          telepon = :telepon,
                          email = :email
                      WHERE id = :id";
        } else {
            $query = "UPDATE " . $this->table_name . "
                      SET nama_vendor = :nama_vendor,
                          alamat = :alamat,
                          telepon = :telepon,
                          email = :email
                      WHERE id = :id";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':nama_vendor', $namaClean);
        if ($hasPic) {
            $stmt->bindParam(':penanggung_jawab', $picClean);
        }
        $stmt->bindParam(':alamat', $alamatClean);
        $stmt->bindParam(':telepon', $teleponClean);
        $stmt->bindParam(':email', $emailClean);
        $stmt->bindParam(':id', $idClean, PDO::PARAM_INT);

        if ($stmt->execute()) {
            $this->id = $idClean;
            $this->nama_vendor = $namaClean;
            $this->penanggung_jawab = $picClean;
            $this->alamat = $alamatClean;
            $this->telepon = $teleponClean;
            $this->email = $emailClean;
            return true;
        }

        $this->lastError = 'Gagal memperbarui data vendor!';
        return false;
    }

    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $idClean = (int)$this->id;
        $stmt->bindParam(':id', $idClean, PDO::PARAM_INT);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
}