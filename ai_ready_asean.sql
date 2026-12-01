CREATE TABLE Institusi (
	idInstitusi CHAR(5) PRIMARY KEY,
	namaInstitusi VARCHAR(100) NOT NULL,
	alamat TEXT NOT NULL,
	noTelepon VARCHAR(20) NOT NULL,
	email VARCHAR(100) UNIQUE NOT NULL
);

-- 2. Tabel Peserta (Sudah dipastikan tanda komanya lengkap)
CREATE TABLE Peserta (
    idPeserta CHAR(6) PRIMARY KEY,
    idInstitusi CHAR(5) NOT NULL,
    namaPeserta VARCHAR(100) NOT NULL,
    kategoriPeserta VARCHAR(20) NOT NULL DEFAULT 'Siswa',
    alamat TEXT,
    noTelepon VARCHAR(20),
    email VARCHAR(100) UNIQUE NOT NULL,
    CONSTRAINT fk_peserta_institusi FOREIGN KEY (idInstitusi) 
        REFERENCES Institusi(idInstitusi) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_kategori_peserta CHECK (kategoriPeserta IN ('Siswa', 'Edukator', 'Orang Tua', 'Komunitas'))
);

-- 3. Tabel Program
CREATE TABLE Program (
    idProgram CHAR(5) PRIMARY KEY,
    namaProgram VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    tanggalMulai DATE NOT NULL,
    tanggalSelesai DATE NOT NULL,
    CONSTRAINT chk_tanggal_program CHECK (tanggalSelesai >= tanggalMulai)
);

-- 4. Tabel Keikutsertaan
CREATE TABLE Keikutsertaan (
    idKeikutsertaan SERIAL PRIMARY KEY,
    idPeserta CHAR(6) NOT NULL,
    idProgram CHAR(5) NOT NULL,
    tanggalDaftar DATE NOT NULL DEFAULT CURRENT_DATE,
    status VARCHAR(20) NOT NULL DEFAULT 'Aktif',
    CONSTRAINT fk_ikut_peserta FOREIGN KEY (idPeserta) 
        REFERENCES Peserta(idPeserta) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_ikut_program FOREIGN KEY (idProgram) 
        REFERENCES Program(idProgram) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT uq_peserta_program UNIQUE (idPeserta, idProgram),
    CONSTRAINT chk_status_ikut CHECK (status IN ('Terdaftar', 'Aktif', 'Lulus', 'Batal'))
);

-- 5. Tabel Sesi
CREATE TABLE Sesi (
    idSesi CHAR(5) PRIMARY KEY,
    idProgram CHAR(5) NOT NULL,
    namaSesi VARCHAR(100) NOT NULL,
    tanggal DATE NOT NULL,
    waktuMulai TIME NOT NULL,
    waktuSelesai TIME NOT NULL,
    lokasi VARCHAR(100) NOT NULL,
    CONSTRAINT fk_sesi_program FOREIGN KEY (idProgram) 
        REFERENCES Program(idProgram) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_waktu_sesi CHECK (waktuSelesai > waktuMulai)
);

-- 6. Tabel Fasilitator
CREATE TABLE Fasilitator (
    idFasilitator CHAR(5) PRIMARY KEY,
    namaFasilitator VARCHAR(100) NOT NULL,
    keahlian VARCHAR(100) NOT NULL,
    noTelepon VARCHAR(20) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL
);

-- 7. Tabel Fasilitator_Sesi
CREATE TABLE Fasilitator_Sesi (
    idFasilitatorSesi SERIAL PRIMARY KEY,
    idFasilitator CHAR(5) NOT NULL,
    idSesi CHAR(5) NOT NULL,
    peran VARCHAR(50) NOT NULL DEFAULT 'Pemateri',
    CONSTRAINT fk_fasesi_fasilitator FOREIGN KEY (idFasilitator) 
        REFERENCES Fasilitator(idFasilitator) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_fasesi_sesi FOREIGN KEY (idSesi) 
        REFERENCES Sesi(idSesi) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT uq_fasilitator_sesi UNIQUE (idFasilitator, idSesi),
    CONSTRAINT chk_peran_fasilitator CHECK (peran IN ('Master Trainer', 'Pemateri', 'Pendamping', 'Moderator'))
);

-- 8. Tabel Materi
CREATE TABLE Materi (
    idMateri CHAR(5) PRIMARY KEY,
    idSesi CHAR(5) NOT NULL,
    namaMateri VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    fileMateri VARCHAR(255) NOT NULL,
    CONSTRAINT fk_materi_sesi FOREIGN KEY (idSesi) 
        REFERENCES Sesi(idSesi) ON UPDATE CASCADE ON DELETE CASCADE
);

-- 9. Tabel Assessment
CREATE TABLE Assessment (
    idAssessment CHAR(5) PRIMARY KEY,
    idSesi CHAR(5) NOT NULL,
    namaAssessment VARCHAR(100) NOT NULL,
    jenisAssessment VARCHAR(50) NOT NULL,
    deskripsi TEXT,
    nilaiMaksimal NUMERIC(5,2) NOT NULL DEFAULT 100.00,
    CONSTRAINT fk_assessment_sesi FOREIGN KEY (idSesi) 
        REFERENCES Sesi(idSesi) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_nilai_maks CHECK (nilaiMaksimal > 0)
);

-- 10. Tabel Hasil_Assessment
CREATE TABLE Hasil_Assessment (
    idHasil SERIAL PRIMARY KEY,
    idAssessment CHAR(5) NOT NULL,
    idPeserta CHAR(6) NOT NULL,
    nilai NUMERIC(5,2) NOT NULL DEFAULT 0.00,
    keterangan VARCHAR(50),
    CONSTRAINT fk_hasil_assessment FOREIGN KEY (idAssessment) 
        REFERENCES Assessment(idAssessment) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_hasil_peserta FOREIGN KEY (idPeserta) 
        REFERENCES Peserta(idPeserta) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT uq_hasil_peserta UNIQUE (idAssessment, idPeserta),
    CONSTRAINT chk_nilai_valid CHECK (nilai >= 0 AND nilai <= 100)
);

-- 11. Tabel Kehadiran
CREATE TABLE Kehadiran (
    idKehadiran SERIAL PRIMARY KEY,
    idPeserta CHAR(6) NOT NULL,
    idSesi CHAR(5) NOT NULL,
    waktuHadir TIME,
    statusKehadiran VARCHAR(20) NOT NULL DEFAULT 'Hadir',
    CONSTRAINT fk_hadir_peserta FOREIGN KEY (idPeserta) 
        REFERENCES Peserta(idPeserta) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_hadir_sesi FOREIGN KEY (idSesi) 
        REFERENCES Sesi(idSesi) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT uq_hadir_peserta_sesi UNIQUE (idPeserta, idSesi),
    CONSTRAINT chk_status_hadir CHECK (statusKehadiran IN ('Hadir', 'Izin', 'Sakit', 'Alpa'))
);

-- 12. Tabel Sertifikat
CREATE TABLE Sertifikat (
    idSertifikat SERIAL PRIMARY KEY,
    idPeserta CHAR(6) NOT NULL,
    idProgram CHAR(5) NOT NULL,
    nomorSertifikat VARCHAR(50) UNIQUE NOT NULL,
    tanggalTerbit DATE NOT NULL DEFAULT CURRENT_DATE,
    CONSTRAINT fk_sertifikat_peserta FOREIGN KEY (idPeserta) 
        REFERENCES Peserta(idPeserta) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_sertifikat_program FOREIGN KEY (idProgram) 
        REFERENCES Program(idProgram) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT uq_sertifikat_peserta_program UNIQUE (idPeserta, idProgram)
);

-- Pembuatan Index untuk Optimasi Pencarian (Sesuai Komponen Penilaian Fase 3)
CREATE INDEX idx_peserta_institusi ON Peserta(idInstitusi);
CREATE INDEX idx_sesi_program ON Sesi(idProgram);
CREATE INDEX idx_kehadiran_sesi ON Kehadiran(idSesi);
CREATE INDEX idx_hasil_assessment ON Hasil_Assessment(idAssessment);


-- 1. Insert 5 Data Institusi
INSERT INTO Institusi (idInstitusi, namaInstitusi, alamat, noTelepon, email) VALUES
('I01', 'SMAN 1 Bogor', 'Jl. Ir. H. Juanda No. 16, Bogor', '02518321758', 'info@sman1bogor.sch.id'),
('I02', 'SMPN 5 Bogor', 'Jl. Dadali No. 10, Bogor', '02518331521', 'admin@smpn5bogor.sch.id'),
('I03', 'SMAN 3 Jakarta', 'Jl. Setiabudi II, Jakarta Selatan', '0215254663', 'humas@sman3jkt.sch.id'),
('I04', 'SMKN 1 Depok', 'Jl. Bhakti Suci No. 100, Depok', '02187907233', 'kontak@smkn1depok.sch.id'),
('I05', 'Komunitas Guru Penggerak Bogor', 'Jl. Pajajaran No. 45, Bogor', '081288990011', 'kgpbogor@komunitas.id');

-- 2. Insert 5 Data Peserta
INSERT INTO Peserta (idPeserta, idInstitusi, namaPeserta, kategoriPeserta, alamat, noTelepon, email) VALUES
('PS01', 'I01', 'Rani Putri', 'Siswa', 'Bogor Tengah', '081211112221', 'rani.putri@gmail.com'),
('PS02', 'I01', 'Budi Santoso', 'Edukator', 'Bogor Utara', '081211112222', 'budi.santoso@sman1bogor.sch.id'),
('PS03', 'I02', 'Citra Dewi', 'Siswa', 'Tanah Sareal, Bogor', '081211112223', 'citra.dewi@gmail.com'),
('PS04', 'I03', 'Hendra Wijaya', 'Orang Tua', 'Setiabudi, Jakarta', '081211112224', 'hendra.wijaya@yahoo.com'),
('PS05', 'I05', 'Siti Nurhaliza', 'Komunitas', 'Cibinong, Bogor', '081211112225', 'siti.nur@kgpbogor.id');

-- 3. Insert 5 Data Program
INSERT INTO Program (idProgram, namaProgram, deskripsi, tanggalMulai, tanggalSelesai) VALUES
('P01', 'AI Ready ASEAN Batch 1', 'Literasi AI dasar dan etika untuk sekolah', '2026-09-01', '2026-09-30'),
('P02', 'AI Ready ASEAN Batch 2', 'Pengembangan literasi AI lanjutan dan studi kasus', '2026-10-01', '2026-10-31'),
('P03', 'ToT AI for Educators', 'Training of Trainers khusus guru dan pendidik', '2026-11-01', '2026-11-25'),
('P04', 'AI Parenting Workshop', 'Edukasi pendampingan AI aman bagi orang tua murid', '2026-12-01', '2026-12-15'),
('P05', 'Kaizen AI Community Bootcamp', 'Aplikasi AI praktis untuk masalah komunitas harian', '2027-01-10', '2027-01-31');

-- 4. Insert 5 Data Keikutsertaan
INSERT INTO Keikutsertaan (idPeserta, idProgram, tanggalDaftar, status) VALUES
('PS01', 'P01', '2026-08-20', 'Lulus'),
('PS02', 'P01', '2026-08-21', 'Lulus'),
('PS03', 'P01', '2026-08-22', 'Aktif'),
('PS04', 'P04', '2026-11-25', 'Aktif'),
('PS05', 'P03', '2026-10-25', 'Terdaftar');

-- 5. Insert 5 Data Sesi
INSERT INTO Sesi (idSesi, idProgram, namaSesi, tanggal, waktuMulai, waktuSelesai, lokasi) VALUES
('S01', 'P01', 'Dasar AI', '2026-09-05', '08:00:00', '10:00:00', 'Aula SMAN 1 Bogor'),
('S02', 'P01', 'Etika AI', '2026-09-12', '08:00:00', '10:30:00', 'Ruang Lab Komputer'),
('S03', 'P02', 'Prompt Engineering Efektif', '2026-10-10', '09:00:00', '11:30:00', 'Zoom Meeting'),
('S04', 'P03', 'Kurikulum AI untuk Guru', '2026-11-08', '13:00:00', '15:30:00', 'Aula Dinas Pendidikan'),
('S05', 'P04', 'Keamanan Data Anak di Era AI', '2026-12-05', '09:00:00', '11:00:00', 'Aula SMAN 3 Jakarta');

-- 6. Insert 5 Data Fasilitator
INSERT INTO Fasilitator (idFasilitator, namaFasilitator, keahlian, noTelepon, email) VALUES
('F01', 'Aisyah Ananda Amsyir', 'Master Trainer & AI Ethics', '081310002001', 'aisyah@kaizenimpact.id'),
('F02', 'Dimas Pratama', 'Literasi Digital & Prompting', '081310002002', 'dimas@kaizenimpact.id'),
('F03', 'Nadia Kusuma', 'Machine Learning Dasar', '081310002003', 'nadia@kaizenimpact.id'),
('F04', 'Reza Rahadian Putra', 'EdTech & Kurikulum Sekolah', '081310002004', 'reza@kaizenimpact.id'),
('F05', 'Farah Quinnisa', 'Keamanan Siber & Privasi Data', '081310002005', 'farah@kaizenimpact.id');

-- 7. Insert 5 Data Fasilitator_Sesi
INSERT INTO Fasilitator_Sesi (idFasilitator, idSesi, peran) VALUES
('F01', 'S01', 'Master Trainer'),
('F01', 'S02', 'Pemateri'),
('F02', 'S02', 'Pendamping'),
('F04', 'S04', 'Pemateri'),
('F05', 'S05', 'Pemateri');

-- 8. Insert 5 Data Materi
INSERT INTO Materi (idMateri, idSesi, namaMateri, deskripsi, fileMateri) VALUES
('M01', 'S01', 'Pengantar AI', 'Konsep dasar kecerdasan buatan sehari-hari', 'modul_pengantar_ai.pdf'),
('M02', 'S02', 'AI Bertanggung Jawab', 'Prinsip penggunaan AI yang etis dan aman', 'modul_etika_ai.pdf'),
('M03', 'S02', 'Studi Kasus Etika AI', 'Diskusi kasus bias dan hoaks dari AI', 'studi_kasus_etika.pptx'),
('M04', 'S03', 'Panduan Prompting', 'Teknik menyusun instruksi AI yang presisi', 'panduan_prompting.pdf'),
('M05', 'S04', 'Desain Ajar Berbasis AI', 'Template integrasi AI untuk RPP guru', 'template_rpp_ai.docx');

-- 9. Insert 5 Data Assessment
INSERT INTO Assessment (idAssessment, idSesi, namaAssessment, jenisAssessment, deskripsi, nilaiMaksimal) VALUES
('A01', 'S01', 'Kuis Dasar AI', 'Multiple Choice', 'Uji pemahaman konsep dasar AI', 100.00),
('A02', 'S02', 'Kuis Etika AI', 'Studi Kasus', 'Evaluasi analisis etika penggunaan AI', 100.00),
('A03', 'S03', 'Praktik Prompting', 'Praktik Langsung', 'Penilaian ketepatan prompt peserta', 100.00),
('A04', 'S04', 'Microteaching AI', 'Presentasi', 'Simulasi mengajar literasi AI oleh guru', 100.00),
('A05', 'S05', 'Post-Test Parenting AI', 'Multiple Choice', 'Evaluasi pemahaman keamanan digital keluarga', 100.00);

-- 10. Insert 5 Data Hasil_Assessment
INSERT INTO Hasil_Assessment (idAssessment, idPeserta, nilai, keterangan) VALUES
('A01', 'PS01', 85.00, 'Lulus Memuaskan'),
('A02', 'PS01', 90.00, 'Lulus Sangat Memuaskan'),
('A01', 'PS02', 78.50, 'Lulus'),
('A02', 'PS02', 88.00, 'Lulus Memuaskan'),
('A01', 'PS03', 70.00, 'Lulus Cukup');

-- 11. Insert 5 Data Kehadiran
INSERT INTO Kehadiran (idPeserta, idSesi, waktuHadir, statusKehadiran) VALUES
('PS01', 'S01', '07:55:00', 'Hadir'),
('PS01', 'S02', '08:05:00', 'Hadir'),
('PS02', 'S01', '08:00:00', 'Hadir'),
('PS02', 'S02', '07:50:00', 'Hadir'),
('PS03', 'S01', NULL, 'Izin');

-- 12. Insert 5 Data Sertifikat
INSERT INTO Sertifikat (idPeserta, idProgram, nomorSertifikat, tanggalTerbit) VALUES
('PS01', 'P01', 'CERT-2026-001', '2026-09-30'),
('PS02', 'P01', 'CERT-2026-002', '2026-09-30'),
('PS03', 'P02', 'CERT-2026-003', '2026-10-31'),
('PS04', 'P04', 'CERT-2026-004', '2026-12-15'),
('PS05', 'P03', 'CERT-2026-005', '2026-11-25');

-- 1. Menampilkan daftar peserta beserta nama institusi asal dan kategorinya (Relasi 2 Tabel + JOIN)
SELECT 
    p.namaPeserta, 
    p.kategoriPeserta, 
    i.namaInstitusi, 
    i.alamat 
FROM Peserta p
JOIN Institusi i ON p.idInstitusi = i.idInstitusi;

-- 2. Menampilkan jadwal sesi pelatihan lengkap dengan nama program dan fasilitator pengajarnya (Multi-Table JOIN)
SELECT 
    s.namaSesi, 
    pr.namaProgram, 
    s.tanggal, 
    f.namaFasilitator, 
    fs.peran
FROM Sesi s
JOIN Program pr ON s.idProgram = pr.idProgram
JOIN Fasilitator_Sesi fs ON s.idSesi = fs.idSesi
JOIN Fasilitator f ON fs.idFasilitator = f.idFasilitator;

-- 3. Menampilkan jumlah peserta berdasarkan kategori peserta (Fungsi Agregat & GROUP BY)
SELECT 
    kategoriPeserta, 
    COUNT(*) AS jumlah_peserta
FROM Peserta
GROUP BY kategoriPeserta
ORDER BY jumlah_peserta DESC;

-- 4. Menampilkan rata-rata dan nilai tertinggi dari setiap assessment (Fungsi Agregat AVG, MAX & JOIN)
SELECT 
    a.namaAssessment, 
    ROUND(AVG(ha.nilai), 2) AS rata_rata_nilai, 
    MAX(ha.nilai) AS nilai_tertinggi
FROM Hasil_Assessment ha
JOIN Assessment a ON ha.idAssessment = a.idAssessment
GROUP BY a.namaAssessment;

-- 5. Menampilkan daftar peserta yang status keikutsertaannya 'Lulus' pada program tertentu (Penyaringan WHERE)
SELECT 
    p.namaPeserta, 
    pr.namaProgram, 
    k.tanggalDaftar, 
    k.status
FROM Keikutsertaan k
JOIN Peserta p ON k.idPeserta = p.idPeserta
JOIN Program pr ON k.idProgram = pr.idProgram
WHERE k.status = 'Lulus';