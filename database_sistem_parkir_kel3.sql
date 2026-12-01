-- a. CREATE
-- 1. Tabel Pengguna
CREATE TABLE Pengguna (
    ID_Pengguna VARCHAR(15) PRIMARY KEY,
    Nama VARCHAR(50) NOT NULL,
    Nomor_Induk VARCHAR(20) UNIQUE NOT NULL,
    Fakultas_Asal VARCHAR(50) NOT NULL,
    Peran VARCHAR(20) NOT NULL
);

-- 2. Tabel Pengguna_Mahasiswa
CREATE TABLE Pengguna_Mahasiswa (
    ID_Pengguna VARCHAR(15) PRIMARY KEY,
    FOREIGN KEY (ID_Pengguna)
        REFERENCES Pengguna(ID_Pengguna)
);

-- 3. Tabel Pengguna_Dosen
CREATE TABLE Pengguna_Dosen (
    ID_Pengguna VARCHAR(15) PRIMARY KEY,
    FOREIGN KEY (ID_Pengguna)
        REFERENCES Pengguna(ID_Pengguna)
);

-- 4. Tabel Pengguna_Staf
CREATE TABLE Pengguna_Staf (
    ID_Pengguna VARCHAR(15) PRIMARY KEY,
    FOREIGN KEY (ID_Pengguna)
        REFERENCES Pengguna(ID_Pengguna)
);

-- 5. Tabel Kendaraan
CREATE TABLE Kendaraan (
    Plat_Nomor VARCHAR(15) PRIMARY KEY,
    ID_Pengguna VARCHAR(15) NOT NULL,
    Jenis_Kendaraan VARCHAR(20) NOT NULL,
    Merek VARCHAR(30) NOT NULL,
    Warna VARCHAR(20) NOT NULL,
    FOREIGN KEY (ID_Pengguna)
        REFERENCES Pengguna(ID_Pengguna)
);

-- 6. Tabel Gedung_Fakultas
CREATE TABLE Gedung_Fakultas (
    ID_Gedung VARCHAR(10) PRIMARY KEY,
    Nama_Gedung VARCHAR(50) UNIQUE NOT NULL,
    Fakultas VARCHAR(50) NOT NULL
);

-- 7. Tabel Zona_Parkir_Gedung
CREATE TABLE Zona_Parkir_Gedung (
    ID_Zona VARCHAR(10) PRIMARY KEY,
    ID_Gedung VARCHAR(10) NOT NULL,
    Nama_Zona VARCHAR(50) NOT NULL,
    Jenis_Peruntukan VARCHAR(30) NOT NULL,
    Kapasitas_Maksimal INT NOT NULL
        CHECK (Kapasitas_Maksimal > 0),
    FOREIGN KEY (ID_Gedung)
        REFERENCES Gedung_Fakultas(ID_Gedung)
);

-- 8. Tabel Hak_Akses_Zona
CREATE TABLE Hak_Akses_Zona (
    ID_Akses VARCHAR(10) PRIMARY KEY,
    ID_Zona VARCHAR(10) NOT NULL,
    Peran_Diizinkan VARCHAR(20) NOT NULL,
    Fakultas_Diizinkan VARCHAR(50) NOT NULL,
    FOREIGN KEY (ID_Zona)
        REFERENCES Zona_Parkir_Gedung(ID_Zona)
);

-- 9. Tabel Petugas_Gedung
CREATE TABLE Petugas_Gedung (
    ID_Petugas VARCHAR(10) PRIMARY KEY,
    ID_Gedung VARCHAR(10) NOT NULL,
    Nama_Petugas VARCHAR(50) NOT NULL,
    FOREIGN KEY (ID_Gedung)
        REFERENCES Gedung_Fakultas(ID_Gedung)
);

-- 10. Tabel Sesi_Parkir_Gedung
CREATE TABLE Sesi_Parkir_Gedung (
    ID_Sesi VARCHAR(20) PRIMARY KEY,
    Plat_Nomor VARCHAR(15) NOT NULL,
    ID_Zona VARCHAR(10) NOT NULL,
    ID_Petugas VARCHAR(10) NOT NULL,
    Waktu_Masuk_Gedung TIMESTAMP NOT NULL,
    Waktu_Keluar_Gedung TIMESTAMP,
    Status VARCHAR(20) NOT NULL,

    FOREIGN KEY (Plat_Nomor)
        REFERENCES Kendaraan(Plat_Nomor),

    FOREIGN KEY (ID_Zona)
        REFERENCES Zona_Parkir_Gedung(ID_Zona),

    FOREIGN KEY (ID_Petugas)
        REFERENCES Petugas_Gedung(ID_Petugas),

    CONSTRAINT cek_waktu_parkir
        CHECK (
            Waktu_Keluar_Gedung IS NULL
            OR Waktu_Keluar_Gedung >= Waktu_Masuk_Gedung
        )
);

-- 11. Tabel Pelanggaran_Hak_Zona (Entitas Lemah)
CREATE TABLE Pelanggaran_Hak_Zona (
    ID_Sesi VARCHAR(20) PRIMARY KEY,
    Jenis_Pelanggaran VARCHAR(50) NOT NULL,
    Waktu_Catat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ID_Sesi)
        REFERENCES Sesi_Parkir_Gedung(ID_Sesi)
        ON DELETE CASCADE
);

-- INDEX untuk mempercepat JOIN dan pencarian pada foreign key
CREATE INDEX idx_kendaraan_pengguna ON Kendaraan(ID_Pengguna);
CREATE INDEX idx_zona_gedung ON Zona_Parkir_Gedung(ID_Gedung);
CREATE INDEX idx_akses_zona ON Hak_Akses_Zona(ID_Zona);
CREATE INDEX idx_petugas_gedung ON Petugas_Gedung(ID_Gedung);
CREATE INDEX idx_sesi_plat ON Sesi_Parkir_Gedung(Plat_Nomor);
CREATE INDEX idx_sesi_zona ON Sesi_Parkir_Gedung(ID_Zona);
CREATE INDEX idx_sesi_status ON Sesi_Parkir_Gedung(Status);

INSERT INTO Pengguna (ID_Pengguna, Nama, Nomor_Induk, Fakultas_Asal, Peran) VALUES
('USR001', 'Andi Prakoso', 'M0401251101', 'SSMI', 'Mahasiswa'),
('USR002', 'Bunga Lestari', 'H2401251102', 'FEM', 'Mahasiswa'),
('USR003', 'Citra Maharani', 'F3401251103', 'FATETA', 'Mahasiswa'),
('USR004', 'Dimas Aditya', 'A4401251104', 'FAPERTA', 'Mahasiswa'),
('USR005', 'Eka Putri', 'C5401251105', 'FPIK', 'Mahasiswa'),
('USR006', 'Dr. Hendra Wijaya', '198503122010011001', 'SSMI', 'Dosen'),
('USR007', 'Dr. Sari Kusuma', '198107242008122002', 'FEM', 'Dosen'),
('USR008', 'Prof. Bambang Hartono', '197508152000031003', 'FATETA', 'Dosen'),
('USR009', 'Dr. Rina Anggraini', '198809092014042004', 'FAPERTA', 'Dosen'),
('USR010', 'Dr. Agus Salim', '198212302009011005', 'FPIK', 'Dosen'),
('USR011', 'Slamet Riyadi', '199001172015011006', 'SSMI', 'Staf'),
('USR012', 'Wulan Sari', '199205232016012007', 'FEM', 'Staf'),
('USR013', 'Teguh Prasetyo', '198911112013011008', 'FATETA', 'Staf'),
('USR014', 'Nurul Hidayah', '199307292017012009', 'FAPERTA', 'Staf'),
('USR015', 'Ferry Gunawan', '198604052011011010', 'FPIK', 'Staf');

INSERT INTO Pengguna_Mahasiswa (ID_Pengguna) VALUES
('USR001'), ('USR002'), ('USR003'), ('USR004'), ('USR005');

INSERT INTO Pengguna_Dosen (ID_Pengguna) VALUES
('USR006'), ('USR007'), ('USR008'), ('USR009'), ('USR010');

INSERT INTO Pengguna_Staf (ID_Pengguna) VALUES
('USR011'), ('USR012'), ('USR013'), ('USR014'), ('USR015');

INSERT INTO Kendaraan (Plat_Nomor, ID_Pengguna, Jenis_Kendaraan, Merek, Warna) VALUES
('F 1101 AA', 'USR001', 'Motor', 'Honda Beat', 'Hitam'),
('F 2202 BB', 'USR002', 'Motor', 'Yamaha Mio', 'Merah'),
('F 3303 CC', 'USR003', 'Motor', 'Honda Vario', 'Putih'),
('F 4404 DD', 'USR004', 'Motor', 'Suzuki Satria', 'Biru'),
('F 5505 EE', 'USR005', 'Motor', 'Honda Scoopy', 'Cokelat'),
('F 1606 FA', 'USR006', 'Mobil', 'Toyota Avanza', 'Silver'),
('F 2707 FB', 'USR007', 'Mobil', 'Honda Brio', 'Putih'),
('F 3808 FC', 'USR008', 'Mobil', 'Daihatsu Xenia', 'Hitam'),
('F 4909 FD', 'USR009', 'Mobil', 'Suzuki Ertiga', 'Abu-abu'),
('F 5010 FE', 'USR010', 'Mobil', 'Toyota Rush', 'Merah'),
('F 6111 GA', 'USR011', 'Motor', 'Honda Vario', 'Hitam'),
('F 7212 GB', 'USR012', 'Motor', 'Yamaha NMAX', 'Biru'),
('F 8313 GC', 'USR013', 'Motor', 'Honda PCX', 'Putih'),
('F 9414 GD', 'USR014', 'Mobil', 'Mitsubishi Xpander', 'Putih'),
('F 1015 GE', 'USR015', 'Motor', 'Yamaha Fino', 'Merah');

INSERT INTO Gedung_Fakultas (ID_Gedung, Nama_Gedung, Fakultas) VALUES
('GD001', 'Gedung SSMI', 'SSMI'),
('GD002', 'Gedung FEM', 'FEM'),
('GD003', 'Gedung FATETA', 'FATETA'),
('GD004', 'Gedung FAPERTA', 'FAPERTA'),
('GD005', 'Gedung FPIK', 'FPIK');

INSERT INTO Zona_Parkir_Gedung (ID_Zona, ID_Gedung, Nama_Zona, Jenis_Peruntukan, Kapasitas_Maksimal) VALUES
('ZN001', 'GD001', 'Zona A Mahasiswa SSMI', 'Mahasiswa', 200),
('ZN002', 'GD001', 'Zona B Dosen SSMI', 'Dosen', 30),
('ZN003', 'GD002', 'Zona A Mahasiswa FEM', 'Mahasiswa', 150),
('ZN004', 'GD002', 'Zona B Dosen dan Staf FEM', 'Dosen dan Staf', 40),
('ZN005', 'GD003', 'Zona A Mahasiswa FATETA', 'Mahasiswa', 180),
('ZN006', 'GD003', 'Zona B Dosen FATETA', 'Dosen', 25),
('ZN007', 'GD004', 'Zona A Mahasiswa FAPERTA', 'Mahasiswa', 120),
('ZN008', 'GD005', 'Zona A Dosen dan Staf FPIK', 'Dosen dan Staf', 35);

INSERT INTO Hak_Akses_Zona (ID_Akses, ID_Zona, Peran_Diizinkan, Fakultas_Diizinkan) VALUES
('AK001', 'ZN001', 'Mahasiswa', 'SSMI'),
('AK002', 'ZN002', 'Dosen', 'SSMI'),
('AK003', 'ZN003', 'Mahasiswa', 'FEM'),
('AK004', 'ZN004', 'Dosen', 'FEM'),
('AK005', 'ZN004', 'Staf', 'FEM'),
('AK006', 'ZN005', 'Mahasiswa', 'FATETA'),
('AK007', 'ZN006', 'Dosen', 'FATETA'),
('AK008', 'ZN007', 'Mahasiswa', 'FAPERTA'),
('AK009', 'ZN008', 'Dosen', 'FPIK'),
('AK010', 'ZN008', 'Staf', 'FPIK');

INSERT INTO Petugas_Gedung (ID_Petugas, ID_Gedung, Nama_Petugas) VALUES
('PT001', 'GD001', 'Asep Suryana'),
('PT002', 'GD002', 'Maman Sudirman'),
('PT003', 'GD003', 'Yanto Hermawan'),
('PT004', 'GD004', 'Dadang Kurniawan'),
('PT005', 'GD005', 'Ujang Saepudin');

INSERT INTO Sesi_Parkir_Gedung (ID_Sesi, Plat_Nomor, ID_Zona, ID_Petugas, Waktu_Masuk_Gedung, Waktu_Keluar_Gedung, Status) VALUES
-- sesi sesuai hak akses
('SP-20260504-01', 'F 1101 AA', 'ZN001', 'PT001', '2026-05-04 07:30:00', '2026-05-04 15:45:00', 'Selesai'),
('SP-20260504-02', 'F 1606 FA', 'ZN002', 'PT001', '2026-05-04 08:00:00', '2026-05-04 16:30:00', 'Selesai'),
('SP-20260504-03', 'F 2202 BB', 'ZN003', 'PT002', '2026-05-04 08:15:00', '2026-05-04 12:00:00', 'Selesai'),
('SP-20260505-01', 'F 3808 FC', 'ZN006', 'PT003', '2026-05-05 07:45:00', '2026-05-05 17:00:00', 'Selesai'),
('SP-20260505-02', 'F 4404 DD', 'ZN007', 'PT004', '2026-05-05 09:00:00', NULL, 'Aktif'),
('SP-20260505-03', 'F 5010 FE', 'ZN008', 'PT005', '2026-05-05 08:30:00', NULL, 'Aktif'),
('SP-20260507-01', 'F 2707 FB', 'ZN004', 'PT002', '2026-05-07 08:05:00', '2026-05-07 15:30:00', 'Selesai'),
-- sesi yang melanggar hak akses zona
('SP-20260506-01', 'F 3303 CC', 'ZN006', 'PT003', '2026-05-06 10:00:00', '2026-05-06 13:20:00', 'Selesai'),
('SP-20260506-02', 'F 5505 EE', 'ZN008', 'PT005', '2026-05-06 09:10:00', '2026-05-06 11:40:00', 'Selesai'),
('SP-20260506-03', 'F 6111 GA', 'ZN001', 'PT001', '2026-05-06 07:50:00', '2026-05-06 16:10:00', 'Selesai'),
('SP-20260506-04', 'F 7212 GB', 'ZN003', 'PT002', '2026-05-06 08:20:00', '2026-05-06 14:00:00', 'Selesai'),
('SP-20260506-05', 'F 9414 GD', 'ZN005', 'PT003', '2026-05-06 09:30:00', NULL, 'Aktif');

INSERT INTO Pelanggaran_Hak_Zona (ID_Sesi, Jenis_Pelanggaran, Waktu_Catat) VALUES
('SP-20260506-01', 'Mahasiswa parkir di zona khusus dosen', '2026-05-06 10:05:00'),
('SP-20260506-02', 'Mahasiswa parkir di zona dosen dan staf', '2026-05-06 09:15:00'),
('SP-20260506-03', 'Staf parkir di zona khusus mahasiswa', '2026-05-06 07:55:00'),
('SP-20260506-04', 'Staf parkir di zona khusus mahasiswa', '2026-05-06 08:25:00'),
('SP-20260506-05', 'Staf parkir di zona fakultas lain', '2026-05-06 09:35:00');

-- 1. Menampilkan sisa kapasitas slot parkir dan jumlah kendaraan parkir aktif di suatu gedung/zona.
SELECT 
    g.Nama_Gedung, 
    z.Nama_Zona, 
    z.Kapasitas_Maksimal,
        
    -- Menghitung total kendaraan yang sedang parkir aktif di masing-masing zona
    COUNT(s.ID_Sesi) AS Jumlah_Kendaraan_Parkir_Aktif,
    
    -- Menghitung sisa slot kosong dengan mengurangkan kapasitas maksimal zona dengan jumlah kendaraan aktif
    (z.Kapasitas_Maksimal - COUNT(s.ID_Sesi)) AS Sisa_Slot_Kosong
FROM Zona_Parkir_Gedung z
JOIN Gedung_Fakultas g ON z.ID_Gedung = g.ID_Gedung
LEFT JOIN Sesi_Parkir_Gedung s ON z.ID_Zona = s.ID_Zona AND s.STATUS = 'Aktif'
GROUP BY g.Nama_Gedung, z.Nama_Zona, z.Kapasitas_Maksimal;

-- 2. Menampilkan daftar kendaraan terdaftar lengkap dengan identitas pemilik (civitas akademika) dan jenis kendaraannya
SELECT 
    -- Menampilkan informasi identitas pemilik dari tabel Pengguna
    p.Nama, 
    p.Nomor_Induk, 
    p.Peran, 
    p.Fakultas_Asal,
    
    -- Menampilkan informasi spesifik kendaraan dari tabel Kendaraan yang berelasi
    k.Plat_Nomor, 
    k.Jenis_Kendaraan,
    k.Merek,
    k.Warna
FROM Pengguna p
-- Melakukan INNER JOIN antara tabel Pengguna dan Kendaraan berdasarkan ID pemilik
JOIN Kendaraan k ON p.ID_Pengguna = k.ID_Pengguna;

-- 3. Menampilkan daftar pelanggaran hak zona parkir beserta jenis pelanggaran dan identitas civitas yang melanggar
SELECT 
    -- Menampilkan identitas pemilik, lokasi, serta waktu
    p.id_sesi,
    s.plat_nomor, 
    us.nama AS nama_pemilik,
    us.peran AS peran_pemilik,
    us.fakultas_asal,
    z.nama_zona,
    p.jenis_pelanggaran, 
    p.waktu_catat
FROM pelanggaran_hak_zona p
-- Menghubungkan data pelanggaran dengan tabel sesi parkir
JOIN sesi_parkir_gedung s ON p.id_sesi = s.id_sesi
-- Menghubungkan sesi parkir ke data kendaraan berdasarkan plat nomor
JOIN kendaraan k ON s.plat_nomor = k.plat_nomor
-- Menghubungkan kendaraan ke data pengguna (pemilik) untuk mengetahui identitas civitas akademika
JOIN pengguna us ON k.id_pengguna = us.id_pengguna
-- Menghubungkan sesi parkir ke tabel zona untuk mengetahui lokasi spesifik zona parkir terkait
JOIN zona_parkir_gedung z ON s.id_zona = z.id_zona
ORDER BY p.waktu_catat DESC;


-- 4. Menampilkan riwayat sesi parkir individu kendaraan tertentu secara spesifik
SELECT 
    -- Menampilkan informasi detail sesi dan status parkir kendaraan
    s.ID_Sesi, 
    s.Plat_Nomor, 
    z.Nama_Zona, 
    s.Waktu_Masuk_Gedung, 
    s.Waktu_Keluar_Gedung, 
    s.STATUS
FROM Sesi_Parkir_Gedung s
-- Menghubungkan sesi parkir dengan data zona untuk mengetahui lokasi spesifik
JOIN Zona_Parkir_Gedung z ON s.ID_Zona = z.ID_Zona
-- Menyaring data hanya untuk plat nomor kendaraan tertentu yang ingin dilacak riwayatnya
WHERE s.Plat_Nomor = 'F 1101 AA';

-- 5. Menampilkan laporan rekapitulasi jumlah kendaraan harian yang masuk di masing-masing gedung fakultas
SELECT 
    -- Menampilkan nama gedung dan mengonversi waktu masuk menjadi tanggal harian
    g.Nama_Gedung, 
    DATE(s.Waktu_Masuk_Gedung) AS Tanggal,
    
    -- Menghitung total kendaraan yang masuk per hari pada masing-masing gedung
    COUNT(s.ID_Sesi) AS Total_Kendaraan_Harian
 
FROM Sesi_Parkir_Gedung s
-- Menghubungkan sesi parkir ke zona lalu ke gedung fakultas terkait
JOIN Zona_Parkir_Gedung z ON s.ID_Zona = z.ID_Zona
JOIN Gedung_Fakultas g ON z.ID_Gedung = g.ID_Gedung
-- Mengelompokkan data berdasarkan gedung dan tanggal harian
GROUP BY g.Nama_Gedung, DATE(s.Waktu_Masuk_Gedung)
-- Mengurutkan hasil dari tanggal terbaru ke terlama serta berdasarkan nama gedung
ORDER BY Tanggal DESC, g.Nama_Gedung;

