DROP TABLE IF EXISTS Pemberian_Gift, Stok, Pengembalian_Galon, Pinjaman_Galon, Pembayaran, Pengiriman, Detail_Pesanan, Pesanan, Gift, Event, Kurir, Gudang, Produk, Pelanggan CASCADE;

CREATE TABLE Pelanggan (
  PelangganID     SERIAL PRIMARY KEY,
  Nama_Pelanggan  VARCHAR(100) NOT NULL,
  Alamat          VARCHAR(255) NOT NULL,
  No_Hp_Pelanggan VARCHAR(15)  NOT NULL,
  Tipe_Pelanggan  VARCHAR(10)  NOT NULL DEFAULT 'Umum',
  Tanggal_Daftar  DATE         NOT NULL DEFAULT CURRENT_DATE,
  CONSTRAINT uq_pelanggan_hp   UNIQUE (No_Hp_Pelanggan),
  CONSTRAINT ck_pelanggan_tipe CHECK (Tipe_Pelanggan IN ('Langganan','Umum'))
);

CREATE TABLE Produk (
  ProdukID    SERIAL PRIMARY KEY,
  Nama_Produk VARCHAR(100)  NOT NULL,
  Jenis       VARCHAR(30)   NOT NULL,
  Ukuran      VARCHAR(20)   NOT NULL,
  Harga       DECIMAL(12,2) NOT NULL,
  CONSTRAINT ck_produk_harga CHECK (Harga > 0)
);

CREATE TABLE Gudang (
  GudangID         SERIAL PRIMARY KEY,
  Nama_Gudang      VARCHAR(100) NOT NULL,
  Alamat           VARCHAR(255) NULL,
  Penanggung_Jawab VARCHAR(100) NULL,
  CONSTRAINT uq_gudang_nama UNIQUE (Nama_Gudang)
);

CREATE TABLE Kurir (
  KurirID        SERIAL PRIMARY KEY,
  Nama_Kurir     VARCHAR(100) NOT NULL,
  No_Hp_Kurir    VARCHAR(15)  NOT NULL,
  Plat_Kendaraan VARCHAR(12)  NOT NULL,
  CONSTRAINT uq_kurir_hp   UNIQUE (No_Hp_Kurir),
  CONSTRAINT uq_kurir_plat UNIQUE (Plat_Kendaraan)
);

CREATE TABLE Event (
  EventID       SERIAL PRIMARY KEY,
  Nama_Event    VARCHAR(100) NOT NULL,
  Tanggal_Event DATE         NOT NULL,
  Keterangan    VARCHAR(255) NULL
);

CREATE TABLE Gift (
  GiftID       SERIAL PRIMARY KEY,
  Nama_Gift    VARCHAR(100)  NOT NULL,
  Stok_Gift    INT           NOT NULL DEFAULT 0,
  Harga_Satuan DECIMAL(12,2) NOT NULL,
  CONSTRAINT ck_gift_stok  CHECK (Stok_Gift >= 0),
  CONSTRAINT ck_gift_harga CHECK (Harga_Satuan >= 0)
);

CREATE TABLE Pesanan (
  PesananID      SERIAL PRIMARY KEY,
  PelangganID    INT           NOT NULL,
  GudangID       INT           NOT NULL,
  Tanggal_Pesan  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  Total_Harga    DECIMAL(12,2) NOT NULL DEFAULT 0,
  Status_Pesanan VARCHAR(10)   NOT NULL DEFAULT 'Baru',
  CONSTRAINT fk_pesanan_pelanggan FOREIGN KEY (PelangganID)
    REFERENCES Pelanggan(PelangganID) ON UPDATE CASCADE ON DELETE NO ACTION,
  CONSTRAINT fk_pesanan_gudang FOREIGN KEY (GudangID)
    REFERENCES Gudang(GudangID) ON UPDATE CASCADE ON DELETE NO ACTION,
  CONSTRAINT ck_pesanan_total  CHECK (Total_Harga >= 0),
  CONSTRAINT ck_pesanan_status CHECK (Status_Pesanan IN ('Baru','Diproses','Dikirim','Selesai','Dibatalkan'))
);

CREATE TABLE Detail_Pesanan (
  Detail_PesananID SERIAL PRIMARY KEY,
  PesananID        INT           NOT NULL,
  ProdukID         INT           NOT NULL,
  Jumlah           INT           NOT NULL,
  Subtotal         DECIMAL(12,2) NOT NULL DEFAULT 0,
  CONSTRAINT uq_detail_pesanan_produk UNIQUE (PesananID, ProdukID),
  CONSTRAINT fk_detail_pesanan FOREIGN KEY (PesananID)
    REFERENCES Pesanan(PesananID) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detail_produk FOREIGN KEY (ProdukID)
    REFERENCES Produk(ProdukID) ON UPDATE CASCADE ON DELETE NO ACTION,
  CONSTRAINT ck_detail_jumlah CHECK (Jumlah > 0)
);

CREATE TABLE Pengiriman (
  PengirimanID   SERIAL PRIMARY KEY,
  PesananID      INT         NOT NULL,
  KurirID        INT         NOT NULL,
  Tanggal_Kirim  TIMESTAMP   NULL,
  Tanggal_Terima TIMESTAMP   NULL,
  Status_Kirim   VARCHAR(10) NOT NULL DEFAULT 'Diproses',
  CONSTRAINT uq_pengiriman_pesanan UNIQUE (PesananID),
  CONSTRAINT fk_pengiriman_pesanan FOREIGN KEY (PesananID)
    REFERENCES Pesanan(PesananID) ON UPDATE CASCADE ON DELETE NO ACTION,
  CONSTRAINT fk_pengiriman_kurir FOREIGN KEY (KurirID)
    REFERENCES Kurir(KurirID) ON UPDATE CASCADE ON DELETE NO ACTION,
  CONSTRAINT ck_pengiriman_tgl    CHECK (Tanggal_Terima >= Tanggal_Kirim),
  CONSTRAINT ck_pengiriman_status CHECK (Status_Kirim IN ('Diproses','Dikirim','Diterima','Gagal'))
);

CREATE TABLE Pembayaran (
  PembayaranID       SERIAL PRIMARY KEY,
  PesananID          INT           NOT NULL,
  Tanggal_Pembayaran DATE          NOT NULL,
  Metode_Pembayaran  VARCHAR(10)   NOT NULL,
  Jumlah_Pembayaran  DECIMAL(12,2) NOT NULL,
  Status_Pembayaran  VARCHAR(10)   NOT NULL DEFAULT 'Sebagian',
  CONSTRAINT fk_pembayaran_pesanan FOREIGN KEY (PesananID)
    REFERENCES Pesanan(PesananID) ON UPDATE CASCADE ON DELETE NO ACTION,
  CONSTRAINT ck_pembayaran_metode CHECK (Metode_Pembayaran IN ('Tunai','Transfer','QRIS')),
  CONSTRAINT ck_pembayaran_jumlah CHECK (Jumlah_Pembayaran > 0),
  CONSTRAINT ck_pembayaran_status CHECK (Status_Pembayaran IN ('Sebagian','Lunas'))
);

CREATE TABLE Pinjaman_Galon (
  PinjamanID      SERIAL PRIMARY KEY,
  PelangganID     INT           NOT NULL,
  PengirimanID    INT           NOT NULL,
  Jumlah_Galon    INT           NOT NULL,
  Deposit         DECIMAL(12,2) NOT NULL,
  Tanggal_Pinjam  DATE          NOT NULL,
  Status_Pinjaman VARCHAR(10)   NOT NULL DEFAULT 'Dipinjam',
  CONSTRAINT fk_pinjaman_pelanggan FOREIGN KEY (PelangganID)
    REFERENCES Pelanggan(PelangganID) ON UPDATE CASCADE ON DELETE NO ACTION,
  CONSTRAINT fk_pinjaman_pengiriman FOREIGN KEY (PengirimanID)
    REFERENCES Pengiriman(PengirimanID) ON UPDATE CASCADE ON DELETE NO ACTION,
  CONSTRAINT ck_pinjaman_jumlah  CHECK (Jumlah_Galon > 0),
  CONSTRAINT ck_pinjaman_deposit CHECK (Deposit >= 0),
  CONSTRAINT ck_pinjaman_status  CHECK (Status_Pinjaman IN ('Dipinjam','Sebagian','Lunas'))
);

CREATE TABLE Pengembalian_Galon (
  PengembalianID  SERIAL PRIMARY KEY,
  PinjamanID      INT         NOT NULL,
  KurirID         INT         NULL,
  Tanggal_Kembali DATE        NOT NULL,
  Jumlah_Kembali  INT         NOT NULL,
  Kondisi         VARCHAR(10) NOT NULL,
  CONSTRAINT fk_pengembalian_pinjaman FOREIGN KEY (PinjamanID)
    REFERENCES Pinjaman_Galon(PinjamanID) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_pengembalian_kurir FOREIGN KEY (KurirID)
    REFERENCES Kurir(KurirID) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT ck_pengembalian_jumlah  CHECK (Jumlah_Kembali > 0),
  CONSTRAINT ck_pengembalian_kondisi CHECK (Kondisi IN ('Baik','Rusak','Hilang'))
);

CREATE TABLE Stok (
  StokID         SERIAL PRIMARY KEY,
  GudangID       INT       NOT NULL,
  ProdukID       INT       NOT NULL,
  Jumlah_Stok    INT       NOT NULL DEFAULT 0,
  Stok_Minimum   INT       NOT NULL DEFAULT 0,
  Tanggal_Update TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_stok_gudang_produk UNIQUE (GudangID, ProdukID),
  CONSTRAINT fk_stok_gudang FOREIGN KEY (GudangID)
    REFERENCES Gudang(GudangID) ON UPDATE CASCADE ON DELETE NO ACTION,
  CONSTRAINT fk_stok_produk FOREIGN KEY (ProdukID)
    REFERENCES Produk(ProdukID) ON UPDATE CASCADE ON DELETE NO ACTION,
  CONSTRAINT ck_stok_jumlah CHECK (Jumlah_Stok >= 0),
  CONSTRAINT ck_stok_min    CHECK (Stok_Minimum >= 0)
);

CREATE TABLE Pemberian_Gift (
  Pemberian_GiftID SERIAL PRIMARY KEY,
  EventID          INT  NOT NULL,
  PelangganID      INT  NOT NULL,
  GiftID           INT  NOT NULL,
  Jumlah           INT  NOT NULL,
  Tanggal_Diberikan DATE NOT NULL,
  CONSTRAINT uq_gift_event_pelanggan UNIQUE (EventID, PelangganID),
  CONSTRAINT fk_pg_event FOREIGN KEY (EventID)
    REFERENCES Event(EventID) ON UPDATE CASCADE ON DELETE NO ACTION,
  CONSTRAINT fk_pg_pelanggan FOREIGN KEY (PelangganID)
    REFERENCES Pelanggan(PelangganID) ON UPDATE CASCADE ON DELETE NO ACTION,
  CONSTRAINT fk_pg_gift FOREIGN KEY (GiftID)
    REFERENCES Gift(GiftID) ON UPDATE CASCADE ON DELETE NO ACTION,
  CONSTRAINT ck_pg_jumlah CHECK (Jumlah > 0)
);

-- B Index
CREATE INDEX idx_pelanggan_nama       ON Pelanggan(Nama_Pelanggan);
CREATE INDEX idx_pelanggan_tipe       ON Pelanggan(Tipe_Pelanggan);
CREATE INDEX idx_produk_nama          ON Produk(Nama_Produk);
CREATE INDEX idx_pesanan_tanggal      ON Pesanan(Tanggal_Pesan);
CREATE INDEX idx_pesanan_status       ON Pesanan(Status_Pesanan);
CREATE INDEX idx_pengiriman_status    ON Pengiriman(Status_Kirim);
CREATE INDEX idx_pembayaran_pesanan_tgl ON Pembayaran(PesananID, Tanggal_Pembayaran);
CREATE INDEX idx_pinjaman_status      ON Pinjaman_Galon(Status_Pinjaman);
CREATE INDEX idx_pengembalian_kondisi ON Pengembalian_Galon(Kondisi);
CREATE INDEX idx_pesanan_pelanggan_tgl ON Pesanan(PelangganID, Tanggal_Pesan);

-- C Data Contoh
INSERT INTO Pelanggan (Nama_Pelanggan, Alamat, No_Hp_Pelanggan, Tipe_Pelanggan, Tanggal_Daftar) VALUES
('Warung Bu Ratna',          'Jl. Babakan Raya No. 12, Dramaga, Bogor', '081234560001', 'Langganan', '2026-01-10'),
('Toko Sumber Rejeki',       'Jl. Raya Dramaga No. 45, Bogor',          '081234560002', 'Langganan', '2026-01-15'),
('Kantin Fakultas MIPA',     'Kampus IPB Dramaga, Bogor',               '081234560003', 'Langganan', '2026-02-01'),
('Budi Santoso',             'Perum Bogor Baru Blok C5, Bogor',         '081234560004', 'Umum',      '2026-03-02'),
('Masjid Al-Hidayah',        'Jl. Ciomas Raya No. 3, Ciomas, Bogor',    '081234560005', 'Langganan', '2026-03-20'),
('Catering Dapur Nusantara', 'Jl. Pajajaran No. 88, Bogor',             '081234560006', 'Langganan', '2026-04-05'),
('Siti Aminah',              'Jl. Cibanteng No. 7, Dramaga, Bogor',     '081234560007', 'Umum',      '2026-05-12'),
('Rizky Pratama',            'Jl. Raya Cibinong No. 21, Cibinong',      '081234560008', 'Umum',      '2026-06-01');

INSERT INTO Produk (Nama_Produk, Jenis, Ukuran, Harga) VALUES
('Galon Isi Ulang 19 L',            'Galon', '19 L',    20000),
('Galon Isi Ulang 12 L',            'Galon', '12 L',    15000),
('Air Kemasan Botol 600 mL (dus)',  'Botol', '600 mL',  45000),
('Air Kemasan Botol 1500 mL (dus)', 'Botol', '1500 mL', 60000),
('Air Kemasan Botol 330 mL (dus)',  'Botol', '330 mL',  35000);

INSERT INTO Gudang (Nama_Gudang, Alamat, Penanggung_Jawab) VALUES
('Gudang Utama Dramaga', 'Jl. Raya Dramaga Km 3, Bogor', 'Pak Hendra'),
('Gudang Bogor Kota',    'Jl. Suryakencana No. 20, Bogor','Bu Maya'),
('Gudang Ciomas',        'Jl. Ciomas Raya No. 50, Bogor', 'Pak Dedi'),
('Gudang Cibinong',      'Jl. Raya Bogor Km 43, Cibinong','Pak Rudi'),
('Gudang Tajur',         'Jl. Raya Tajur No. 9, Bogor',   'Bu Lina');

INSERT INTO Kurir (Nama_Kurir, No_Hp_Kurir, Plat_Kendaraan) VALUES
('Agus Setiawan',  '081300000001', 'F 1234 AB'),
('Bambang Hermawan','081300000002','F 2345 BC'),
('Cecep Suryana',  '081300000003', 'F 3456 CD'),
('Dani Kurniawan', '081300000004', 'F 4567 DE'),
('Eko Prasetyo',   '081300000005', 'F 5678 EF');

INSERT INTO Event (Nama_Event, Tanggal_Event, Keterangan) VALUES
('Hari Pelanggan Nasional 2026',     '2026-09-04', 'Apresiasi pelanggan langganan'),
('Bazar Kampus IPB',                 '2026-10-10', 'Stand bazar di kampus'),
('Jalan Sehat Warga Dramaga',        '2026-10-18', 'Sponsor air minum'),
('Tabligh Akbar Masjid Al-Hidayah',  '2026-10-25', 'Pesanan besar untuk acara'),
('Syukuran Gudang Ciomas',           '2026-11-01', 'Pembukaan gudang baru');

INSERT INTO Gift (Nama_Gift, Stok_Gift, Harga_Satuan) VALUES
('Tumbler',       100, 30000),
('Tote Bag',      200, 15000),
('Payung',         50, 45000),
('Sajadah',        40, 60000),
('Kalender Meja', 300, 10000);

INSERT INTO Pesanan (PelangganID, GudangID, Tanggal_Pesan, Status_Pesanan) VALUES
(1,1,'2026-10-05 08:15:00','Selesai'),
(2,1,'2026-10-07 09:30:00','Selesai'),
(3,2,'2026-10-12 10:00:00','Selesai'),
(4,1,'2026-10-18 14:20:00','Selesai'),
(5,3,'2026-10-25 07:45:00','Dikirim'),
(6,2,'2026-10-30 11:10:00','Diproses'),
(7,1,'2026-11-02 16:00:00','Baru'),
(1,1,'2026-11-04 08:30:00','Dikirim'),
(8,3,'2026-11-05 13:00:00','Dibatalkan'),
(2,1,'2026-11-07 09:00:00','Baru');

INSERT INTO Detail_Pesanan (PesananID, ProdukID, Jumlah) VALUES
(1,1,10),(1,3,2),
(2,3,10),(2,4,2),
(3,1,30),(3,4,20),
(4,1,2),
(5,1,40),(5,2,20),
(6,3,30),(6,5,20),
(7,1,3),
(8,1,10),(8,5,2),
(9,2,10),
(10,3,10),(10,4,5);

-- Sinkronisasi Subtotal dan Total_Harga data contoh (PostgreSQL compatible)
UPDATE Detail_Pesanan d 
   SET Subtotal = d.Jumlah * pr.Harga
FROM Produk pr WHERE pr.ProdukID = d.ProdukID;

UPDATE Pesanan p
   SET Total_Harga = sub.total
FROM (
    SELECT PesananID, COALESCE(SUM(Subtotal),0) AS total 
    FROM Detail_Pesanan 
    GROUP BY PesananID
) sub 
WHERE p.PesananID = sub.PesananID;

INSERT INTO Pengiriman (PesananID, KurirID, Tanggal_Kirim, Tanggal_Terima, Status_Kirim) VALUES
(1,1,'2026-10-05 10:00:00','2026-10-05 12:00:00','Diterima'),
(2,1,'2026-10-07 11:00:00','2026-10-07 13:30:00','Diterima'),
(3,2,'2026-10-12 13:00:00','2026-10-12 16:00:00','Diterima'),
(4,3,'2026-10-18 15:00:00','2026-10-18 16:00:00','Diterima'),
(5,2,'2026-10-25 09:00:00',NULL,'Dikirim'),
(8,4,'2026-11-04 10:00:00',NULL,'Dikirim'),
(6,3,NULL,NULL,'Diproses');

INSERT INTO Pembayaran (PesananID, Tanggal_Pembayaran, Metode_Pembayaran, Jumlah_Pembayaran, Status_Pembayaran) VALUES
(1,'2026-10-05','Tunai',   290000,'Lunas'),
(2,'2026-10-07','Transfer',570000,'Lunas'),
(3,'2026-10-12','Transfer',1000000,'Sebagian'),
(4,'2026-10-18','Tunai',    40000,'Lunas'),
(5,'2026-10-25','Transfer',500000,'Sebagian'),
(5,'2026-11-01','Transfer',300000,'Sebagian'),
(8,'2026-11-04','QRIS',    270000,'Lunas'),
(10,'2026-11-07','Transfer',200000,'Sebagian');

INSERT INTO Pinjaman_Galon (PelangganID, PengirimanID, Jumlah_Galon, Deposit, Tanggal_Pinjam, Status_Pinjaman) VALUES
(1,1,10,500000,'2026-10-05','Sebagian'),
(3,3,30,1500000,'2026-10-12','Lunas'),
(4,4,2,100000,'2026-10-18','Lunas'),
(5,5,60,3000000,'2026-10-25','Dipinjam'),
(1,6,10,500000,'2026-11-04','Sebagian');

INSERT INTO Pengembalian_Galon (PinjamanID, KurirID, Tanggal_Kembali, Jumlah_Kembali, Kondisi) VALUES
(1,1,   '2026-10-20', 3,'Baik'),
(1,NULL,'2026-10-28', 1,'Rusak'),
(2,2,   '2026-10-25',20,'Baik'),
(2,2,   '2026-11-05',10,'Baik'),
(3,3,   '2026-10-30', 2,'Baik'),
(5,4,   '2026-11-10', 5,'Baik');

INSERT INTO Stok (GudangID, ProdukID, Jumlah_Stok, Stok_Minimum) VALUES
(1,1,120,50),(1,2,60,20),(1,3,80,40),(1,4,25,30),(1,5,50,20),
(2,1,70,40),(2,2,30,15),(2,3,35,40),(2,4,60,30),(2,5,45,20),
(3,1,15,30),(3,2,25,15),(3,3,50,30),(3,4,40,20),(3,5,10,10);

INSERT INTO Pemberian_Gift (EventID, PelangganID, GiftID, Jumlah, Tanggal_Diberikan) VALUES
(1,1,2, 1,'2026-09-04'),
(1,2,2, 1,'2026-09-04'),
(2,3,1,10,'2026-10-10'),
(2,2,3, 5,'2026-10-10'),
(3,1,5,20,'2026-10-18'),
(4,5,4,30,'2026-10-25'),
(5,6,5,25,'2026-11-01');

-- D Fungsi n Trigger

CREATE OR REPLACE FUNCTION fn_trg_detail_pesanan()
RETURNS TRIGGER AS $$
DECLARE
  v_harga DECIMAL(12,2);
BEGIN
  SELECT Harga INTO v_harga FROM Produk WHERE ProdukID = NEW.ProdukID;
  NEW.Subtotal := NEW.Jumlah * v_harga;
  RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_detail_bi_bu
BEFORE INSERT OR UPDATE ON Detail_Pesanan
FOR EACH ROW EXECUTE FUNCTION fn_trg_detail_pesanan();

CREATE OR REPLACE FUNCTION fn_trg_total_pesanan()
RETURNS TRIGGER AS $$
DECLARE
  v_target_id INT;
BEGIN
  IF (TG_OP = 'DELETE') THEN
    v_target_id := OLD.PesananID;
  ELSE
    v_target_id := NEW.PesananID;
  END IF;

  UPDATE Pesanan 
     SET Total_Harga = (SELECT COALESCE(SUM(Subtotal),0) FROM Detail_Pesanan WHERE PesananID = v_target_id)
   WHERE PesananID = v_target_id;
   
  IF (TG_OP = 'DELETE') THEN
    RETURN OLD;
  END IF;
  RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_detail_after_change
AFTER INSERT OR UPDATE OR DELETE ON Detail_Pesanan
FOR EACH ROW EXECUTE FUNCTION fn_trg_total_pesanan();

CREATE OR REPLACE FUNCTION fn_trg_pembayaran()
RETURNS TRIGGER AS $$
DECLARE
  v_total  DECIMAL(12,2);
  v_status VARCHAR(10);
  v_bayar  DECIMAL(12,2);
BEGIN
  SELECT Total_Harga, Status_Pesanan INTO v_total, v_status
    FROM Pesanan WHERE PesananID = NEW.PesananID;
    
  IF v_status = 'Dibatalkan' THEN
    RAISE EXCEPTION 'Pesanan yang dibatalkan tidak dapat dibayar';
  END IF;
  
  SELECT COALESCE(SUM(Jumlah_Pembayaran),0) INTO v_bayar
    FROM Pembayaran WHERE PesananID = NEW.PesananID;
    
  IF v_bayar + NEW.Jumlah_Pembayaran > v_total THEN
    RAISE EXCEPTION 'Total pembayaran melebihi Total_Harga pesanan';
  END IF;
  
  IF v_bayar + NEW.Jumlah_Pembayaran = v_total THEN
    NEW.Status_Pembayaran := 'Lunas';
  ELSE
    NEW.Status_Pembayaran := 'Sebagian';
  END IF;
  
  RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_pembayaran_bi
BEFORE INSERT ON Pembayaran
FOR EACH ROW EXECUTE FUNCTION fn_trg_pembayaran();

CREATE OR REPLACE FUNCTION fn_trg_pesanan_status()
RETURNS TRIGGER AS $$
BEGIN
  IF OLD.Status_Pesanan IN ('Selesai','Dibatalkan') AND NEW.Status_Pesanan <> OLD.Status_Pesanan THEN
    RAISE EXCEPTION 'Pesanan berstatus final tidak dapat diubah statusnya';
  END IF;

  IF OLD.Status_Pesanan = 'Baru' AND NEW.Status_Pesanan IN ('Diproses','Dikirim','Selesai') THEN
    IF EXISTS (SELECT 1
                 FROM Detail_Pesanan d
                 LEFT JOIN Stok s ON s.GudangID = NEW.GudangID AND s.ProdukID = d.ProdukID
                WHERE d.PesananID = NEW.PesananID
                  AND COALESCE(s.Jumlah_Stok,0) < d.Jumlah) THEN
      RAISE EXCEPTION 'Stok gudang tidak mencukupi untuk memproses pesanan';
    END IF;
    
    UPDATE Stok s 
       SET Jumlah_Stok = s.Jumlah_Stok - d.Jumlah
     FROM Detail_Pesanan d 
     WHERE s.GudangID = NEW.GudangID AND s.ProdukID = d.ProdukID AND d.PesananID = NEW.PesananID;
  END IF;

  IF OLD.Status_Pesanan IN ('Diproses','Dikirim') AND NEW.Status_Pesanan = 'Dibatalkan' THEN
    UPDATE Stok s 
       SET Jumlah_Stok = s.Jumlah_Stok + d.Jumlah
     FROM Detail_Pesanan d 
     WHERE s.GudangID = NEW.GudangID AND s.ProdukID = d.ProdukID AND d.PesananID = NEW.PesananID;
  END IF;

  RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_pesanan_bu
BEFORE UPDATE ON Pesanan
FOR EACH ROW EXECUTE FUNCTION fn_trg_pesanan_status();

CREATE OR REPLACE FUNCTION fn_trg_pengiriman_bi()
RETURNS TRIGGER AS $$
DECLARE
  v_status VARCHAR(10);
BEGIN
  SELECT Status_Pesanan INTO v_status FROM Pesanan WHERE PesananID = NEW.PesananID;
  IF v_status = 'Dibatalkan' THEN
    RAISE EXCEPTION 'Pesanan yang dibatalkan tidak dapat dikirim';
  END IF;
  IF NEW.Status_Kirim IN ('Dikirim','Diterima') AND NEW.Tanggal_Kirim IS NULL THEN
    NEW.Tanggal_Kirim := CURRENT_TIMESTAMP;
  END IF;
  IF NEW.Status_Kirim = 'Diterima' AND NEW.Tanggal_Terima IS NULL THEN
    NEW.Tanggal_Terima := CURRENT_TIMESTAMP;
  END IF;
  RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_pengiriman_bi
BEFORE INSERT ON Pengiriman
FOR EACH ROW EXECUTE FUNCTION fn_trg_pengiriman_bi();

CREATE OR REPLACE FUNCTION fn_trg_pengiriman_bu()
RETURNS TRIGGER AS $$
BEGIN
  IF NEW.Status_Kirim IN ('Dikirim','Diterima') AND NEW.Tanggal_Kirim IS NULL THEN
    NEW.Tanggal_Kirim := CURRENT_TIMESTAMP;
  END IF;
  IF NEW.Status_Kirim = 'Diterima' AND NEW.Tanggal_Terima IS NULL THEN
    NEW.Tanggal_Terima := CURRENT_TIMESTAMP;
  END IF;
  RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_pengiriman_bu
BEFORE UPDATE ON Pengiriman
FOR EACH ROW EXECUTE FUNCTION fn_trg_pengiriman_bu();

CREATE OR REPLACE FUNCTION fn_trg_pengiriman_sync_pesanan()
RETURNS TRIGGER AS $$
BEGIN
  IF NEW.Status_Kirim = 'Dikirim' THEN
    UPDATE Pesanan SET Status_Pesanan = 'Dikirim'
     WHERE PesananID = NEW.PesananID AND Status_Pesanan IN ('Baru','Diproses');
  ELSIF NEW.Status_Kirim = 'Diterima' THEN
    UPDATE Pesanan SET Status_Pesanan = 'Selesai'
     WHERE PesananID = NEW.PesananID AND Status_Pesanan IN ('Baru','Diproses','Dikirim');
  END IF;
  RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_pengiriman_ai_au
AFTER INSERT OR UPDATE ON Pengiriman
FOR EACH ROW EXECUTE FUNCTION fn_trg_pengiriman_sync_pesanan();

CREATE OR REPLACE FUNCTION fn_trg_pinjaman_galon()
RETURNS TRIGGER AS $$
DECLARE
  v_pel INT;
BEGIN
  SELECT p.PelangganID INTO v_pel
    FROM Pengiriman g JOIN Pesanan p ON p.PesananID = g.PesananID
   WHERE g.PengirimanID = NEW.PengirimanID;
  IF v_pel IS NOT NULL AND v_pel <> NEW.PelangganID THEN
    RAISE EXCEPTION 'Peminjam harus sama dengan pelanggan pada pesanan pengiriman tersebut';
  END IF;
  RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_pinjaman_bi
BEFORE INSERT ON Pinjaman_Galon
FOR EACH ROW EXECUTE FUNCTION fn_trg_pinjaman_galon();

CREATE OR REPLACE FUNCTION fn_trg_pengembalian_galon()
RETURNS TRIGGER AS $$
DECLARE
  v_jml     INT;
  v_kembali INT;
BEGIN
  SELECT Jumlah_Galon INTO v_jml FROM Pinjaman_Galon WHERE PinjamanID = NEW.PinjamanID;
  SELECT COALESCE(SUM(Jumlah_Kembali),0) INTO v_kembali
    FROM Pengembalian_Galon WHERE PinjamanID = NEW.PinjamanID;
  IF v_kembali + NEW.Jumlah_Kembali > v_jml THEN
    RAISE EXCEPTION 'Jumlah pengembalian melebihi jumlah galon yang dipinjam';
  END IF;
  RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_pengembalian_bi
BEFORE INSERT ON Pengembalian_Galon
FOR EACH ROW EXECUTE FUNCTION fn_trg_pengembalian_galon();

CREATE OR REPLACE FUNCTION fn_trg_status_pinjaman_sync()
RETURNS TRIGGER AS $$
DECLARE
  v_target_id INT;
  v_total_kembali INT;
  v_jml_galon INT;
BEGIN
  IF (TG_OP = 'DELETE') THEN
    v_target_id := OLD.PinjamanID;
  ELSE
    v_target_id := NEW.PinjamanID;
  END IF;

  SELECT Jumlah_Galon INTO v_jml_galon FROM Pinjaman_Galon WHERE PinjamanID = v_target_id;
  SELECT COALESCE(SUM(Jumlah_Kembali),0) INTO v_total_kembali FROM Pengembalian_Galon WHERE PinjamanID = v_target_id;

  UPDATE Pinjaman_Galon 
     SET Status_Pinjaman = CASE
           WHEN v_total_kembali = 0 THEN 'Dipinjam'
           WHEN v_total_kembali >= v_jml_galon THEN 'Lunas' 
           ELSE 'Sebagian' END
   WHERE PinjamanID = v_target_id;

  IF (TG_OP = 'DELETE') THEN
    RETURN OLD;
  END IF;
  RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_pengembalian_ai_ad
AFTER INSERT OR DELETE ON Pengembalian_Galon
FOR EACH ROW EXECUTE FUNCTION fn_trg_status_pinjaman_sync();

CREATE OR REPLACE FUNCTION fn_trg_gift()
RETURNS TRIGGER AS $$
DECLARE
  v_tipe VARCHAR(10);
  v_stok INT;
BEGIN
  IF (TG_OP = 'INSERT') THEN
    SELECT Tipe_Pelanggan INTO v_tipe FROM Pelanggan WHERE PelangganID = NEW.PelangganID;
    IF v_tipe <> 'Langganan' THEN
      RAISE EXCEPTION 'Gift hanya dapat diberikan kepada pelanggan Langganan';
    END IF;
    SELECT Stok_Gift INTO v_stok FROM Gift WHERE GiftID = NEW.GiftID;
    IF v_stok < NEW.Jumlah THEN
      RAISE EXCEPTION 'Stok gift tidak mencukupi';
    END IF;
    UPDATE Gift SET Stok_Gift = Stok_Gift - NEW.Jumlah WHERE GiftID = NEW.GiftID;
    RETURN NEW;
  ELSIF (TG_OP = 'DELETE') THEN
    UPDATE Gift SET Stok_Gift = Stok_Gift + OLD.Jumlah WHERE GiftID = OLD.GiftID;
    RETURN OLD;
  END IF;
  RETURN NULL;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_gift_bi
BEFORE INSERT ON Pemberian_Gift
FOR EACH ROW EXECUTE FUNCTION fn_trg_gift();

CREATE TRIGGER trg_gift_ai_ad
AFTER INSERT OR DELETE ON Pemberian_Gift
FOR EACH ROW EXECUTE FUNCTION fn_trg_gift();


-- E View
CREATE OR REPLACE VIEW v_piutang AS
SELECT p.PesananID, pl.PelangganID, pl.Nama_Pelanggan, pl.Tipe_Pelanggan, p.Tanggal_Pesan,
       p.Status_Pesanan, p.Total_Harga,
       COALESCE(SUM(b.Jumlah_Pembayaran),0) AS Total_Dibayar,
       p.Total_Harga - COALESCE(SUM(b.Jumlah_Pembayaran),0) AS Sisa_Tagihan
FROM Pesanan p
JOIN Pelanggan pl ON pl.PelangganID = p.PelangganID
LEFT JOIN Pembayaran b ON b.PesananID = p.PesananID
WHERE p.Status_Pesanan <> 'Dibatalkan'
GROUP BY p.PesananID, pl.PelangganID, pl.Nama_Pelanggan, pl.Tipe_Pelanggan,
         p.Tanggal_Pesan, p.Status_Pesanan, p.Total_Harga
HAVING (p.Total_Harga - COALESCE(SUM(b.Jumlah_Pembayaran),0)) > 0;

CREATE OR REPLACE VIEW v_stok_alert AS
SELECT g.Nama_Gudang, pr.Nama_Produk, s.Jumlah_Stok, s.Stok_Minimum,
       (s.Stok_Minimum - s.Jumlah_Stok) AS Kekurangan, s.Tanggal_Update
FROM Stok s
JOIN Gudang g  ON g.GudangID  = s.GudangID
JOIN Produk pr ON pr.ProdukID = s.ProdukID
WHERE s.Jumlah_Stok < s.Stok_Minimum;

CREATE OR REPLACE VIEW v_galon_beredar AS
SELECT pl.PelangganID, pl.Nama_Pelanggan,
       SUM(pj.Jumlah_Galon) AS Total_Dipinjam,
       COALESCE(SUM(k.kembali),0) AS Total_Kembali,
       SUM(pj.Jumlah_Galon) - COALESCE(SUM(k.kembali),0) AS Galon_Beredar,
       SUM(CASE WHEN pj.Status_Pinjaman <> 'Lunas' THEN pj.Deposit ELSE 0 END) AS Deposit_Ditahan
FROM Pinjaman_Galon pj
JOIN Pelanggan pl ON pl.PelangganID = pj.PelangganID
LEFT JOIN (SELECT PinjamanID, SUM(Jumlah_Kembali) AS kembali
             FROM Pengembalian_Galon GROUP BY PinjamanID) k ON k.PinjamanID = pj.PinjamanID
GROUP BY pl.PelangganID, pl.Nama_Pelanggan
HAVING (SUM(pj.Jumlah_Galon) - COALESCE(SUM(k.kembali),0)) > 0;

CREATE OR REPLACE VIEW v_status_pesanan AS
SELECT p.PesananID, pl.Nama_Pelanggan, g.Nama_Gudang, p.Tanggal_Pesan, p.Total_Harga,
       p.Status_Pesanan,
       k.Nama_Kurir, pg.Status_Kirim, pg.Tanggal_Kirim, pg.Tanggal_Terima,
       COALESCE(b.dibayar,0) AS Total_Dibayar,
       p.Total_Harga - COALESCE(b.dibayar,0) AS Sisa_Tagihan,
       CASE WHEN COALESCE(b.dibayar,0) = 0 THEN 'Belum Bayar'
            WHEN COALESCE(b.dibayar,0) < p.Total_Harga THEN 'Sebagian'
            ELSE 'Lunas' END AS Status_Bayar
FROM Pesanan p
JOIN Pelanggan pl ON pl.PelangganID = pl.PelangganID AND pl.PelangganID = p.PelangganID
JOIN Gudang g     ON g.GudangID     = p.GudangID
LEFT JOIN Pengiriman pg ON pg.PesananID = p.PesananID
LEFT JOIN Kurir k       ON k.KurirID    = pg.KurirID
LEFT JOIN (SELECT PesananID, SUM(Jumlah_Pembayaran) AS dibayar
             FROM Pembayaran GROUP BY PesananID) b ON b.PesananID = p.PesananID;