
CREATE DATABASE IF NOT EXISTS sistem_peminjaman;
USE sistem_peminjaman;

CREATE TABLE kategori_aset (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL,
    tipe_aset ENUM('Sarana', 'Prasarana') NOT NULL,
    denda_terlambat DECIMAL(10,2) DEFAULT 0.00
);

CREATE TABLE pengguna (
    id_pengguna INT AUTO_INCREMENT PRIMARY KEY,
    nim_nip VARCHAR(30) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    no_hp VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staf', 'dosen', 'mahasiswa') NOT NULL
);

CREATE TABLE aset (
    id_aset INT AUTO_INCREMENT PRIMARY KEY,
    id_kategori INT NOT NULL,
    kode_aset VARCHAR(50) NOT NULL UNIQUE,
    nama_aset VARCHAR(150) NOT NULL,
    lokasi VARCHAR(150) NOT NULL,
    kapasitas INT DEFAULT 0,
    jumlah_total INT NOT NULL,
    jumlah_tersedia INT NOT NULL,
    FOREIGN KEY (id_kategori)
        REFERENCES kategori_aset(id_kategori)
        ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE peminjaman (
    id_peminjaman INT AUTO_INCREMENT PRIMARY KEY,
    id_pengguna INT NOT NULL,
    id_petugas INT NULL,
    keperluan TEXT NOT NULL,
    tanggal_pengajuan DATE NOT NULL,
    tanggal_digunakan DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    status ENUM('diajukan', 'disetujui', 'dipinjam', 'selesai', 'ditolak')
        DEFAULT 'diajukan',
    FOREIGN KEY (id_pengguna)
        REFERENCES pengguna(id_pengguna)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_petugas)
        REFERENCES pengguna(id_pengguna)
        ON DELETE SET NULL ON UPDATE CASCADE
);

CREATE TABLE detail_peminjaman (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_peminjaman INT NOT NULL,
    id_aset INT NOT NULL,
    jumlah INT NOT NULL,
    FOREIGN KEY (id_peminjaman)
        REFERENCES peminjaman(id_peminjaman)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_aset)
        REFERENCES aset(id_aset)
        ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE pengembalian (
    id_pengembalian INT AUTO_INCREMENT PRIMARY KEY,
    id_peminjaman INT NOT NULL UNIQUE,
    id_petugas INT NOT NULL,
    tanggal_kembali DATETIME NOT NULL,
    denda DECIMAL(10,2) DEFAULT 0.00,
    FOREIGN KEY (id_peminjaman)
        REFERENCES peminjaman(id_peminjaman)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_petugas)
        REFERENCES pengguna(id_pengguna)
        ON DELETE CASCADE ON UPDATE CASCADE
);
