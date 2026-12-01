<?php
date_default_timezone_set('Asia/Jakarta');
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'db.php';

$pesan_aksi = '';

function eksekusi($conn, string $sql, array $params = [])
{
    return empty($params)
        ? @pg_query($conn, $sql)
        : @pg_query_params($conn, $sql, $params);
}

function ambil_baris($conn, string $sql, array $params = []): array
{
    $res = eksekusi($conn, $sql, $params);
    if (!$res) {
        return ['ok' => false, 'error' => pg_last_error($conn), 'rows' => []];
    }
    $rows = pg_fetch_all($res);
    return ['ok' => true, 'error' => null, 'rows' => is_array($rows) ? $rows : []];
}

// Deteksi kolom tabel pelanggan & pembayaran
$kolom_pelanggan_res = ambil_baris($conn, "
    SELECT column_name, data_type, is_nullable, column_default
    FROM information_schema.columns
    WHERE table_schema = 'public' AND table_name = 'pelanggan'
    ORDER BY ordinal_position
");
$kolom_pelanggan = array_column($kolom_pelanggan_res['rows'], 'column_name');

$kol_hp_pelanggan = null;
foreach (['no_hp', 'nohp', 'hp', 'telepon', 'no_telepon', 'notelp', 'no_telp', 'telp', 'nomor_hp', 'kontak'] as $kandidat_hp) {
    if (in_array($kandidat_hp, $kolom_pelanggan, true)) {
        $kol_hp_pelanggan = $kandidat_hp;
        break;
    }
}
if ($kol_hp_pelanggan === null) {
    foreach ($kolom_pelanggan as $kol_cek) {
        if (
            str_contains($kol_cek, 'hp') ||
            str_contains($kol_cek, 'telp') ||
            str_contains($kol_cek, 'phone') ||
            str_contains($kol_cek, 'wa') ||
            str_contains($kol_cek, 'kontak')
        ) {
            $kol_hp_pelanggan = $kol_cek;
            break;
        }
    }
}

$kolom_pembayaran_res = ambil_baris($conn, "
    SELECT column_name, data_type, is_nullable, column_default
    FROM information_schema.columns
    WHERE table_schema = 'public' AND table_name = 'pembayaran'
    ORDER BY ordinal_position
");

// =====================================================================
// PROSES TAMBAH / EDIT / HAPUS DATA
// =====================================================================

// 1. Tambah Pelanggan
if (isset($_POST['tambah_pelanggan'])) {
    $nama_pelanggan = trim($_POST['nama_pelanggan'] ?? '');
    $no_hp          = trim($_POST['no_hp'] ?? '');
    $alamat         = trim($_POST['alamat'] ?? '');
    $tipe_pelanggan = trim($_POST['tipe_pelanggan'] ?? '');

    if ($nama_pelanggan !== '' && $alamat !== '' && $tipe_pelanggan !== '') {
        $cols   = [];
        $params = [];

        if (in_array('nama_pelanggan', $kolom_pelanggan, true)) {
            $cols[]   = 'nama_pelanggan';
            $params[] = $nama_pelanggan;
        }
        if ($kol_hp_pelanggan !== null) {
            $cols[]   = $kol_hp_pelanggan;
            $params[] = $no_hp;
        }
        if (in_array('alamat', $kolom_pelanggan, true)) {
            $cols[]   = 'alamat';
            $params[] = $alamat;
        }
        if (in_array('tipe_pelanggan', $kolom_pelanggan, true)) {
            $cols[]   = 'tipe_pelanggan';
            $params[] = $tipe_pelanggan;
        }

        foreach ($kolom_pelanggan_res['rows'] as $k) {
            $cname = $k['column_name'];
            if ($cname === 'pelangganid' || in_array($cname, $cols, true)) {
                continue;
            }
            if ($k['is_nullable'] === 'NO' && $k['column_default'] === null) {
                if (str_contains($k['data_type'], 'date') || str_contains($k['data_type'], 'time')) {
                    $cols[]   = $cname;
                    $params[] = date('Y-m-d');
                } elseif (str_contains($k['data_type'], 'int') || str_contains($k['data_type'], 'numeric')) {
                    $cols[]   = $cname;
                    $params[] = 0;
                } else {
                    $cols[]   = $cname;
                    $params[] = '-';
                }
            }
        }

        $placeholders = [];
        foreach ($params as $idx => $_) {
            $placeholders[] = '$' . ($idx + 1);
        }

        $sql_ins = "INSERT INTO pelanggan (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $res = eksekusi($conn, $sql_ins, $params);

        if ($res) {
            $pesan_aksi = "<div class='notif ok'>Pelanggan \"" . htmlspecialchars($nama_pelanggan) . "\" berhasil disimpan.</div>";
        } else {
            $pesan_aksi = "<div class='notif err'>Gagal menyimpan pelanggan: " . htmlspecialchars(pg_last_error($conn)) . "</div>";
        }
    } else {
        $pesan_aksi = "<div class='notif err'>Nama pelanggan, alamat, dan tipe pelanggan wajib diisi.</div>";
    }
}

// 2. Edit Pelanggan
if (isset($_POST['update_pelanggan'])) {
    $pelanggan_id   = $_POST['pelanggan_id'] ?? '';
    $nama_pelanggan = trim($_POST['nama_pelanggan'] ?? '');
    $no_hp          = trim($_POST['no_hp'] ?? '');
    $alamat         = trim($_POST['alamat'] ?? '');
    $tipe_pelanggan = trim($_POST['tipe_pelanggan'] ?? '');

    if (ctype_digit((string)$pelanggan_id) && $nama_pelanggan !== '' && $tipe_pelanggan !== '') {
        $sets   = [];
        $params = [];
        $i      = 1;

        if (in_array('nama_pelanggan', $kolom_pelanggan, true)) {
            $sets[]   = "nama_pelanggan = $" . $i++;
            $params[] = $nama_pelanggan;
        }
        if ($kol_hp_pelanggan !== null) {
            $sets[]   = "{$kol_hp_pelanggan} = $" . $i++;
            $params[] = $no_hp;
        }
        if (in_array('alamat', $kolom_pelanggan, true) && $alamat !== '') {
            $sets[]   = "alamat = $" . $i++;
            $params[] = $alamat;
        }
        if (in_array('tipe_pelanggan', $kolom_pelanggan, true)) {
            $sets[]   = "tipe_pelanggan = $" . $i++;
            $params[] = $tipe_pelanggan;
        }

        $params[] = (int)$pelanggan_id;
        $sql_upd = "UPDATE pelanggan SET " . implode(', ', $sets) . " WHERE pelangganid = $" . $i;
        $res = eksekusi($conn, $sql_upd, $params);

        if ($res) {
            $pesan_aksi = "<div class='notif ok'>Data pelanggan #" . (int)$pelanggan_id . " berhasil diperbarui.</div>";
        } else {
            $pesan_aksi = "<div class='notif err'>Gagal memperbarui pelanggan: " . htmlspecialchars(pg_last_error($conn)) . "</div>";
        }
    } else {
        $pesan_aksi = "<div class='notif err'>Data edit pelanggan tidak valid.</div>";
    }
}

// 3. Hapus Pelanggan
if (isset($_GET['hapus_pelanggan']) && ctype_digit((string)$_GET['hapus_pelanggan'])) {
    $id_hapus = (int)$_GET['hapus_pelanggan'];
    $res = eksekusi($conn, "DELETE FROM pelanggan WHERE pelangganid = $1", [$id_hapus]);
    if ($res) {
        $pesan_aksi = "<div class='notif ok'>Pelanggan #" . $id_hapus . " berhasil dihapus.</div>";
    } else {
        $pesan_aksi = "<div class='notif err'>Gagal menghapus pelanggan: " . htmlspecialchars(pg_last_error($conn)) . "</div>";
    }
}

// 4. Tambah Pesanan
if (isset($_POST['tambah_pesanan'])) {
    $nama_input    = trim($_POST['nama_pelanggan_input'] ?? '');
    $pelanggan_id  = $_POST['pelanggan_id'] ?? '';
    $gudang_id     = $_POST['gudang_id'] ?? '';
    $tanggal_pesan = $_POST['tanggal_pesan'] ?? date('Y-m-d');
    $total_harga   = $_POST['total_harga'] ?? 0;
    $status        = trim($_POST['status_pesanan'] ?? 'Diproses');

    if ($nama_input !== '') {
        $cari_pl = ambil_baris(
            $conn,
            "SELECT pelangganid FROM pelanggan WHERE LOWER(nama_pelanggan) = LOWER($1) OR LOWER(nama_pelanggan) LIKE LOWER($2) ORDER BY pelangganid ASC LIMIT 1",
            [$nama_input, '%' . $nama_input . '%']
        );
        if (!empty($cari_pl['rows'])) {
            $pelanggan_id = $cari_pl['rows'][0]['pelangganid'];
        }
    }

    if (ctype_digit((string)$pelanggan_id) && ctype_digit((string)$gudang_id) && is_numeric($total_harga) && $total_harga >= 0 && $status !== '') {
        $res = eksekusi(
            $conn,
            "INSERT INTO pesanan (pelangganid, gudangid, tanggal_pesan, total_harga, status_pesanan)
             VALUES ($1, $2, $3, $4, $5)",
            [(int)$pelanggan_id, (int)$gudang_id, $tanggal_pesan, $total_harga, $status]
        );
        if ($res) {
            $pesan_aksi = "<div class='notif ok'>Transaksi pesanan baru berhasil dicatat.</div>";
        } else {
            $pesan_aksi = "<div class='notif err'>Gagal mencatat pesanan: " . htmlspecialchars(pg_last_error($conn)) . "</div>";
        }
    } else {
        $pesan_aksi = "<div class='notif err'>Nama pelanggan tidak ditemukan atau input pesanan belum valid.</div>";
    }
}

// 5. Edit Pesanan
if (isset($_POST['update_pesanan'])) {
    $pesanan_id    = $_POST['pesanan_id'] ?? '';
    $pelanggan_id  = $_POST['pelanggan_id'] ?? '';
    $gudang_id     = $_POST['gudang_id'] ?? '';
    $tanggal_pesan = $_POST['tanggal_pesan'] ?? '';
    $total_harga   = $_POST['total_harga'] ?? 0;
    $status        = trim($_POST['status_pesanan'] ?? '');

    if (ctype_digit((string)$pesanan_id) && ctype_digit((string)$pelanggan_id) && ctype_digit((string)$gudang_id) && is_numeric($total_harga) && $total_harga >= 0 && $status !== '') {
        $res = eksekusi(
            $conn,
            "UPDATE pesanan
             SET pelangganid = $1, gudangid = $2, tanggal_pesan = $3, total_harga = $4, status_pesanan = $5
             WHERE pesananid = $6",
            [(int)$pelanggan_id, (int)$gudang_id, $tanggal_pesan, $total_harga, $status, (int)$pesanan_id]
        );
        if ($res) {
            $pesan_aksi = "<div class='notif ok'>Pesanan #" . (int)$pesanan_id . " berhasil diperbarui.</div>";
        } else {
            $pesan_aksi = "<div class='notif err'>Gagal memperbarui pesanan: " . htmlspecialchars(pg_last_error($conn)) . "</div>";
        }
    } else {
        $pesan_aksi = "<div class='notif err'>Data edit pesanan tidak valid.</div>";
    }
}

// 6. Hapus Pesanan
if (isset($_GET['hapus_pesanan']) && ctype_digit((string)$_GET['hapus_pesanan'])) {
    $id_hapus = (int)$_GET['hapus_pesanan'];
    $res = eksekusi($conn, "DELETE FROM pesanan WHERE pesananid = $1", [$id_hapus]);
    if ($res) {
        $pesan_aksi = "<div class='notif ok'>Pesanan #" . $id_hapus . " berhasil dihapus.</div>";
    } else {
        $pesan_aksi = "<div class='notif err'>Gagal menghapus pesanan: " . htmlspecialchars(pg_last_error($conn)) . "</div>";
    }
}

// 7. Tambah Pembayaran / Tagihan
if (isset($_POST['tambah_pembayaran'])) {
    $pesanan_id      = $_POST['pesanan_id'] ?? '';
    $tanggal_bayar   = $_POST['tanggal_pembayaran'] ?? date('Y-m-d');
    $metode_bayar    = trim($_POST['metode_pembayaran'] ?? '');
    $jumlah_bayar    = $_POST['jumlah_pembayaran'] ?? 0;
    $status_bayar_in = trim($_POST['status_pembayaran'] ?? '');

    if (ctype_digit((string)$pesanan_id) && $tanggal_bayar !== '' && $metode_bayar !== '' && is_numeric($jumlah_bayar) && $jumlah_bayar > 0 && $status_bayar_in !== '') {
        $cols   = ['pesananid', 'tanggal_pembayaran', 'metode_pembayaran', 'jumlah_pembayaran', 'status_pembayaran'];
        $params = [(int)$pesanan_id, $tanggal_bayar, $metode_bayar, $jumlah_bayar, $status_bayar_in];

        foreach ($kolom_pembayaran_res['rows'] as $k) {
            $cname = $k['column_name'];
            if ($cname === 'pembayaranid' || in_array($cname, $cols, true)) {
                continue;
            }
            if ($k['is_nullable'] === 'NO' && $k['column_default'] === null) {
                if (str_contains($k['data_type'], 'date') || str_contains($k['data_type'], 'time')) {
                    $cols[]   = $cname;
                    $params[] = date('Y-m-d');
                } elseif (str_contains($k['data_type'], 'int') || str_contains($k['data_type'], 'numeric')) {
                    $cols[]   = $cname;
                    $params[] = 0;
                } else {
                    $cols[]   = $cname;
                    $params[] = '-';
                }
            }
        }

        $placeholders = [];
        foreach ($params as $idx => $_) {
            $placeholders[] = '$' . ($idx + 1);
        }

        $sql_bayar_ins = "INSERT INTO pembayaran (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $res = eksekusi($conn, $sql_bayar_ins, $params);

        if ($res) {
            $pesan_aksi = "<div class='notif ok'>Pembayaran untuk Pesanan #" . (int)$pesanan_id . " berhasil ditambahkan.</div>";
        } else {
            $pesan_aksi = "<div class='notif err'>Gagal menambah pembayaran: " . htmlspecialchars(pg_last_error($conn)) . "</div>";
        }
    } else {
        $pesan_aksi = "<div class='notif err'>Lengkapi semua kolom pembayaran.</div>";
    }
}

// 8. Edit Stok Gudang
if (isset($_POST['update_stok'])) {
    $stok_id      = $_POST['stok_id'] ?? '';
    $jumlah_stok  = $_POST['jumlah_stok'] ?? 0;
    $stok_minimum = $_POST['stok_minimum'] ?? 0;

    if (ctype_digit((string)$stok_id) && is_numeric($jumlah_stok) && $jumlah_stok >= 0 && is_numeric($stok_minimum) && $stok_minimum >= 0) {
        $res = eksekusi(
            $conn,
            "UPDATE stok SET jumlah_stok = $1, stok_minimum = $2 WHERE stokid = $3",
            [$jumlah_stok, $stok_minimum, (int)$stok_id]
        );
        if ($res) {
            $pesan_aksi = "<div class='notif ok'>Stok #" . (int)$stok_id . " berhasil diperbarui.</div>";
        } else {
            $pesan_aksi = "<div class='notif err'>Gagal memperbarui stok: " . htmlspecialchars(pg_last_error($conn)) . "</div>";
        }
    } else {
        $pesan_aksi = "<div class='notif err'>Nilai stok tidak valid.</div>";
    }
}

// 9. Hapus Stok Gudang
if (isset($_GET['hapus_stok']) && ctype_digit((string)$_GET['hapus_stok'])) {
    $id_hapus = (int)$_GET['hapus_stok'];
    $res = eksekusi($conn, "DELETE FROM stok WHERE stokid = $1", [$id_hapus]);
    if ($res) {
        $pesan_aksi = "<div class='notif ok'>Data stok #" . $id_hapus . " berhasil dihapus.</div>";
    } else {
        $pesan_aksi = "<div class='notif err'>Gagal menghapus stok: " . htmlspecialchars(pg_last_error($conn)) . "</div>";
    }
}

// 10. Tambah Pemberian Gift
if (isset($_POST['tambah_pemberian_gift'])) {
    $event_id_in     = $_POST['event_id'] ?? '';
    $pelanggan_id_in = $_POST['pelanggan_id'] ?? '';
    $gift_id_in      = $_POST['gift_id'] ?? '';
    $jumlah_in       = $_POST['jumlah'] ?? 0;
    $tgl_beri_in     = $_POST['tanggal_diberikan'] ?? date('Y-m-d');

    if (ctype_digit((string)$event_id_in) && ctype_digit((string)$pelanggan_id_in) && ctype_digit((string)$gift_id_in) && ctype_digit((string)$jumlah_in) && (int)$jumlah_in > 0 && $tgl_beri_in !== '') {
        $cek_pl = ambil_baris($conn, "SELECT nama_pelanggan, tipe_pelanggan FROM pelanggan WHERE pelangganid = $1", [(int)$pelanggan_id_in]);
        $pl_row = $cek_pl['rows'][0] ?? null;

        if (!$pl_row) {
            $pesan_aksi = "<div class='notif err'>Pelanggan tidak ditemukan.</div>";
        } elseif (strtolower((string)$pl_row['tipe_pelanggan']) !== 'langganan') {
            $pesan_aksi = "<div class='notif err'>Pemberian gift hanya diperuntukkan bagi pelanggan tipe Langganan.</div>";
        } else {
            $cek_duplikat = ambil_baris(
                $conn,
                "SELECT 1 FROM pemberian_gift WHERE eventid = $1 AND pelangganid = $2 LIMIT 1",
                [(int)$event_id_in, (int)$pelanggan_id_in]
            );
            if (!empty($cek_duplikat['rows'])) {
                $pesan_aksi = "<div class='notif err'>Ditolak: " . htmlspecialchars((string)$pl_row['nama_pelanggan']) . " sudah tercatat menerima gift pada event tersebut.</div>";
            } else {
                $cek_gf = ambil_baris($conn, "SELECT nama_gift, stok_gift FROM gift WHERE giftid = $1", [(int)$gift_id_in]);
                $gf_row = $cek_gf['rows'][0] ?? null;
                if (!$gf_row) {
                    $pesan_aksi = "<div class='notif err'>Data gift tidak ditemukan.</div>";
                } elseif ((int)$gf_row['stok_gift'] < (int)$jumlah_in) {
                    $pesan_aksi = "<div class='notif err'>Stok gift \"" . htmlspecialchars((string)$gf_row['nama_gift']) . "\" tidak mencukupi (tersisa " . (int)$gf_row['stok_gift'] . ").</div>";
                } else {
                    $res_ins = eksekusi(
                        $conn,
                        "INSERT INTO pemberian_gift (eventid, pelangganid, giftid, jumlah, tanggal_diberikan)
                         VALUES ($1, $2, $3, $4, $5)",
                        [(int)$event_id_in, (int)$pelanggan_id_in, (int)$gift_id_in, (int)$jumlah_in, $tgl_beri_in]
                    );
                    if ($res_ins) {
                        // Stok gift otomatis dikurangi oleh trigger PostgreSQL trg_gift_bi.
                        // Tidak perlu UPDATE gift manual di PHP agar stok tidak berkurang dua kali.
                        $pesan_aksi = "<div class='notif ok'>Alokasi gift untuk \"" . htmlspecialchars((string)$pl_row['nama_pelanggan']) . "\" berhasil dicatat.</div>";
                    } else {
                        $pesan_aksi = "<div class='notif err'>Gagal mencatat pemberian gift: " . htmlspecialchars(pg_last_error($conn)) . "</div>";
                    }
                }
            }
        }
    } else {
        $pesan_aksi = "<div class='notif err'>Lengkapi event, pelanggan langganan, gift, jumlah (> 0), dan tanggal pemberian.</div>";
    }
}

// 11. Hapus Pemberian Gift
if (isset($_GET['hapus_pemberian_gift']) && ctype_digit((string)$_GET['hapus_pemberian_gift'])) {
    $id_pg = (int)$_GET['hapus_pemberian_gift'];
    $res_del = eksekusi($conn, "DELETE FROM pemberian_gift WHERE pemberian_giftid = $1", [$id_pg]);
    if ($res_del) {
        // Stok gift otomatis dikembalikan oleh trigger PostgreSQL trg_gift_ai_ad.
        // Tidak perlu UPDATE gift manual di PHP agar stok tidak bertambah dua kali.
        $pesan_aksi = "<div class='notif ok'>Data pemberian gift #" . $id_pg . " berhasil dihapus.</div>";
    } else {
        $pesan_aksi = "<div class='notif err'>Gagal menghapus pemberian gift: " . htmlspecialchars(pg_last_error($conn)) . "</div>";
    }
}

// =====================================================================
// DATA FORM EDIT, DROPDOWN & QUERY
// =====================================================================
$edit_pelanggan = null;
if (isset($_GET['edit_pelanggan']) && ctype_digit((string)$_GET['edit_pelanggan'])) {
    $d = ambil_baris($conn, "SELECT * FROM pelanggan WHERE pelangganid = $1", [(int)$_GET['edit_pelanggan']]);
    $edit_pelanggan = $d['rows'][0] ?? null;
}

$edit_pesanan = null;
if (isset($_GET['edit_pesanan']) && ctype_digit((string)$_GET['edit_pesanan'])) {
    $d = ambil_baris($conn, "SELECT * FROM pesanan WHERE pesananid = $1", [(int)$_GET['edit_pesanan']]);
    $edit_pesanan = $d['rows'][0] ?? null;
}

$edit_stok = null;
if (isset($_GET['edit_stok']) && ctype_digit((string)$_GET['edit_stok'])) {
    $d = ambil_baris($conn, "SELECT * FROM stok WHERE stokid = $1", [(int)$_GET['edit_stok']]);
    $edit_stok = $d['rows'][0] ?? null;
}

$list_pelanggan = ambil_baris($conn, "SELECT pelangganid, nama_pelanggan, tipe_pelanggan FROM pelanggan ORDER BY nama_pelanggan ASC")['rows'];
$list_langganan = ambil_baris($conn, "SELECT pelangganid, nama_pelanggan FROM pelanggan WHERE LOWER(tipe_pelanggan) = 'langganan' ORDER BY nama_pelanggan ASC")['rows'];
$list_gudang    = ambil_baris($conn, "SELECT gudangid, nama_gudang FROM gudang ORDER BY nama_gudang ASC")['rows'];
$list_event     = ambil_baris($conn, "SELECT eventid, nama_event, tanggal_event FROM event ORDER BY tanggal_event DESC, eventid DESC")['rows'];
$list_gift      = ambil_baris($conn, "SELECT giftid, nama_gift, stok_gift, harga_satuan FROM gift ORDER BY nama_gift ASC")['rows'];
$list_pesanan_select = ambil_baris($conn, "
    SELECT p.pesananid, pl.nama_pelanggan, p.total_harga, p.status_pesanan
    FROM pesanan p
    JOIN pelanggan pl ON pl.pelangganid = p.pelangganid
    ORDER BY p.pesananid DESC
")['rows'];

$opsi_status_bayar_res = ambil_baris($conn, "
    SELECT DISTINCT status_pembayaran
    FROM pembayaran
    WHERE status_pembayaran IS NOT NULL AND TRIM(status_pembayaran) <> ''
    ORDER BY status_pembayaran ASC
");
$opsi_status_bayar = array_column($opsi_status_bayar_res['rows'], 'status_pembayaran');
foreach (['Lunas', 'Lunas Sebagian', 'Belum Lunas'] as $default_st_bayar) {
    if (!in_array($default_st_bayar, $opsi_status_bayar, true)) {
        $opsi_status_bayar[] = $default_st_bayar;
    }
}

$opsi_status_kirim_res = ambil_baris($conn, "
    SELECT DISTINCT status_kirim
    FROM pengiriman
    WHERE status_kirim IS NOT NULL AND TRIM(status_kirim) <> ''
    ORDER BY status_kirim ASC
");
$opsi_status_kirim = array_column($opsi_status_kirim_res['rows'], 'status_kirim');

$pesanan_id_filter = (isset($_GET['pesanan_id']) && ctype_digit((string)$_GET['pesanan_id'])) ? (int)$_GET['pesanan_id'] : 3;
$event_id_filter   = (isset($_GET['event_id']) && ctype_digit((string)$_GET['event_id'])) ? (int)$_GET['event_id'] : (!empty($list_event) ? (int)$list_event[0]['eventid'] : 4);

$kpi_pelanggan = ambil_baris($conn, "SELECT COUNT(*) AS total FROM pelanggan")['rows'][0]['total'] ?? 0;
$kpi_pesanan   = ambil_baris($conn, "SELECT COUNT(*) AS total FROM pesanan")['rows'][0]['total'] ?? 0;
$kpi_bayar     = ambil_baris($conn, "SELECT COALESCE(SUM(jumlah_pembayaran), 0) AS total FROM pembayaran")['rows'][0]['total'] ?? 0;
$kpi_galon     = ambil_baris($conn, "SELECT COALESCE(SUM(galon_beredar), 0) AS total FROM v_galon_beredar")['rows'][0]['total'] ?? 0;

$chart_status_bayar = ambil_baris($conn, "
    SELECT status_pembayaran, COUNT(*) AS jumlah
    FROM pembayaran
    GROUP BY status_pembayaran
    ORDER BY jumlah DESC
")['rows'];

// Query rekap stok per gudang, batas minimum, dan selisih kekurangan stok untuk grafik dashboard
$chart_stok_gudang = ambil_baris($conn, "
    SELECT g.nama_gudang,
           COALESCE(SUM(s.jumlah_stok), 0) AS total_stok,
           COALESCE(SUM(s.stok_minimum), 0) AS total_minimum,
           COALESCE(SUM(GREATEST(s.stok_minimum - s.jumlah_stok, 0)), 0) AS total_kekurangan
    FROM gudang g
    LEFT JOIN stok s ON s.gudangid = g.gudangid
    GROUP BY g.gudangid, g.nama_gudang
    ORDER BY g.nama_gudang ASC
")['rows'];

$d_klasifikasi_pelanggan = ambil_baris($conn, "SELECT tipe_pelanggan, COUNT(*) AS jumlah_pelanggan FROM pelanggan GROUP BY tipe_pelanggan");
$d_daftar_pelanggan      = ambil_baris($conn, "SELECT * FROM pelanggan ORDER BY pelangganid");
$d_pesanan               = ambil_baris($conn, "
    SELECT p.pesananid, pl.nama_pelanggan, g.nama_gudang, p.tanggal_pesan, p.total_harga, p.status_pesanan
    FROM pesanan p
    JOIN pelanggan pl ON pl.pelangganid = p.pelangganid
    JOIN gudang g     ON g.gudangid     = p.gudangid
    ORDER BY p.tanggal_pesan DESC, p.pesananid DESC
");
$d_detail_pesanan        = ambil_baris($conn, "
    SELECT d.pesananid, pl.nama_pelanggan, pr.nama_produk, d.jumlah, pr.harga, d.subtotal
    FROM detail_pesanan d
    JOIN pesanan p    ON p.pesananid    = d.pesananid
    JOIN pelanggan pl ON pl.pelangganid = p.pelangganid
    JOIN produk pr    ON pr.produkid    = d.produkid
    WHERE d.pesananid = $1
    ORDER BY d.pesananid, pr.nama_produk
", [$pesanan_id_filter]);
$d_pembayaran_cicilan    = ambil_baris($conn, "
    SELECT b.pesananid, pl.nama_pelanggan, b.tanggal_pembayaran, b.metode_pembayaran,
           b.jumlah_pembayaran,
           SUM(b.jumlah_pembayaran) OVER (PARTITION BY b.pesananid ORDER BY b.tanggal_pembayaran, b.pembayaranid) AS akumulasi_bayar,
           p.total_harga - SUM(b.jumlah_pembayaran) OVER (PARTITION BY b.pesananid ORDER BY b.tanggal_pembayaran, b.pembayaranid) AS sisa_tagihan,
           b.status_pembayaran
    FROM pembayaran b
    JOIN pesanan p    ON p.pesananid    = b.pesananid
    JOIN pelanggan pl ON pl.pelangganid = p.pelangganid
    ORDER BY b.pesananid, b.tanggal_pembayaran
");
$d_rekap_metode          = ambil_baris($conn, "SELECT metode_pembayaran, COUNT(*) AS jumlah_transaksi, SUM(jumlah_pembayaran) AS total_diterima FROM pembayaran GROUP BY metode_pembayaran");
$d_pengiriman_belum      = ambil_baris($conn, "
    SELECT p.pesananid, pl.nama_pelanggan, p.tanggal_pesan, p.status_pesanan,
           COALESCE(g.status_kirim, 'Belum ada penugasan kurir') AS status_kirim
    FROM pesanan p
    JOIN pelanggan pl ON pl.pelangganid = p.pelangganid
    LEFT JOIN pengiriman g ON g.pesananid = p.pesananid
    WHERE p.status_pesanan NOT IN ('Dibatalkan', 'Selesai')
      AND (g.pengirimanid IS NULL OR g.status_kirim IN ('Diproses', 'Gagal'))
");
$d_status_pengiriman     = ambil_baris($conn, "
    SELECT pesananid, nama_pelanggan, nama_kurir, status_kirim, tanggal_kirim, tanggal_terima, status_bayar
    FROM v_status_pesanan
    WHERE status_kirim IS NOT NULL
    ORDER BY pesananid
");
$d_stok_gudang           = ambil_baris($conn, "
    SELECT s.stokid, g.nama_gudang, pr.nama_produk, s.jumlah_stok, s.stok_minimum,
           CASE WHEN s.jumlah_stok < s.stok_minimum THEN 'DI BAWAH MINIMUM' ELSE 'Aman' END AS indikator
    FROM stok s
    JOIN gudang g  ON g.gudangid  = s.gudangid
    JOIN produk pr ON pr.produkid = s.produkid
    ORDER BY g.nama_gudang, pr.nama_produk
");
$d_stok_alert            = ambil_baris($conn, "SELECT nama_gudang, nama_produk, jumlah_stok, stok_minimum, kekurangan FROM v_stok_alert ORDER BY kekurangan DESC");
$d_galon_beredar         = ambil_baris($conn, "SELECT nama_pelanggan, total_dipinjam, total_kembali, galon_beredar, deposit_ditahan FROM v_galon_beredar ORDER BY galon_beredar DESC");
$d_kondisi_galon         = ambil_baris($conn, "SELECT kondisi, COUNT(*) AS jumlah_transaksi, SUM(jumlah_kembali) AS total_galon FROM pengembalian_galon GROUP BY kondisi");
$d_event                 = ambil_baris($conn, "SELECT * FROM event ORDER BY tanggal_event DESC, eventid DESC");
$d_gift                  = ambil_baris($conn, "SELECT giftid, nama_gift, stok_gift, harga_satuan FROM gift ORDER BY giftid ASC");
$d_alokasi_gift          = ambil_baris($conn, "
    SELECT pg.pemberian_giftid, e.nama_event, pl.nama_pelanggan, pl.tipe_pelanggan,
           gf.nama_gift, pg.jumlah, (pg.jumlah * gf.harga_satuan) AS total_biaya_gift, pg.tanggal_diberikan
    FROM pemberian_gift pg
    JOIN event e      ON e.eventid      = pg.eventid
    JOIN pelanggan pl ON pl.pelangganid = pg.pelangganid
    JOIN gift gf      ON gf.giftid      = pg.giftid
    ORDER BY pg.tanggal_diberikan DESC, pg.pemberian_giftid DESC
");
$d_belum_dapat_gift      = ambil_baris($conn, "
    SELECT pl.pelangganid, pl.nama_pelanggan, pl.tipe_pelanggan
    FROM pelanggan pl
    WHERE LOWER(pl.tipe_pelanggan) = 'langganan'
      AND NOT EXISTS (
          SELECT 1 FROM pemberian_gift pg
          WHERE pg.pelangganid = pl.pelangganid AND pg.eventid = $1
      )
    ORDER BY pl.nama_pelanggan ASC
", [$event_id_filter]);

function tampil_tabel_biasa(array $data, string $teks_kosong = 'Belum ada data untuk ditampilkan.'): void
{
    if (!$data['ok']) {
        echo "<p class='err'>Data belum dapat dimuat: " . htmlspecialchars((string)$data['error']) . "</p>";
        return;
    }
    if (empty($data['rows'])) {
        echo "<div class='empty-state'><div class='empty-title'>" . htmlspecialchars($teks_kosong) . "</div></div>";
        return;
    }
    echo "<div class='wrap'><table class='tabel-filter'><thead><tr>";
    foreach (array_keys($data['rows'][0]) as $kol) {
        echo "<th>" . htmlspecialchars((string)$kol) . "</th>";
    }
    echo "</tr></thead><tbody>";
    foreach ($data['rows'] as $baris) {
        $nama_val  = strtolower((string)($baris['nama_pelanggan'] ?? ''));
        $bayar_val = strtolower((string)($baris['status_pembayaran'] ?? ($baris['status_bayar'] ?? '')));
        $kirim_val = strtolower((string)($baris['status_kirim'] ?? ''));
        echo "<tr data-nama='" . htmlspecialchars($nama_val) . "' data-bayar='" . htmlspecialchars($bayar_val) . "' data-kirim='" . htmlspecialchars($kirim_val) . "'>";
        foreach ($baris as $nilai) {
            echo "<td>" . htmlspecialchars((string)($nilai ?? '')) . "</td>";
        }
        echo "</tr>";
    }
    echo "</tbody></table></div>";
}

$next_pelanggan_id = 1;
if ($d_daftar_pelanggan['ok'] && !empty($d_daftar_pelanggan['rows'])) {
    $ids = array_map(fn($r) => (int)($r['pelangganid'] ?? 0), $d_daftar_pelanggan['rows']);
    $next_pelanggan_id = max($ids) + 1;
}
$kode_pelanggan_auto = 'PL' . str_pad((string)$next_pelanggan_id, 3, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Distribusi Air Minum Rizvia</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <!-- Font Space Grotesk (judul) + Inter (konten & angka tabular) -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            /* Perpaduan berbagai shade biru + oranye pelengkap pada menu aktif */
            --navy-deep: #020817;
            --navy-main: #001f54;
            --blue-vivid: #2563eb;
            --blue-bright: #3b82f6;
            --blue-mid: #60a5fa;
            --blue-light: #93c5fd;
            --blue-soft: #dbeafe;
            --blue-tint: #eff6ff;
            --blue-border: #bfdbfe;
            --orange-pelengkap: #f97316;
            --red-kurang: #dc2626;
            --red-soft: #fee2e2;
            --bg-canvas: #f8fafc;
            --surface: #ffffff;
            --line-subtle: #dbeafe;
            --text-muted: #3b5998;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-size: 14.5px;
            line-height: 1.5;
            background: var(--bg-canvas);
            color: var(--navy-main);
            display: flex;
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }
        h1, h2, h3, .brand-title, .topbar-judul {
            font-family: 'Space Grotesk', 'Inter', sans-serif;
        }
        input, select, button, table, .kpi-value {
            font-family: 'Inter', sans-serif;
            font-variant-numeric: tabular-nums;
        }

        /* SIDEBAR KIRI */
        .sidebar {
            width: 256px;
            background: linear-gradient(180deg, var(--navy-deep) 0%, var(--navy-main) 100%);
            color: var(--surface);
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            border-right: 3px solid var(--blue-vivid);
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
        }
        .brand-box {
            padding: 18px 16px;
            border-bottom: 1px solid rgba(147, 197, 253, 0.22);
        }
        .brand-title {
            font-size: 16.5px;
            font-weight: 700;
            margin: 0;
            color: var(--surface);
            line-height: 1.3;
            letter-spacing: -0.015em;
        }
        .brand-sub {
            font-size: 12px;
            color: var(--blue-light);
            margin-top: 4px;
        }
        .nav-group-label {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--blue-light);
            padding: 14px 16px 6px 16px;
        }
        .nav-btn {
            width: 100%;
            text-align: left;
            background: transparent;
            color: var(--blue-soft);
            border: none;
            border-left: 4px solid transparent;
            border-radius: 0;
            padding: 10px 16px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .nav-btn:hover {
            background: rgba(59, 130, 246, 0.2);
            color: var(--surface);
        }
        /* Warna oranye digunakan sebagai pelengkap di sisi kiri menu yang dipilih */
        .nav-btn.aktif {
            background: var(--blue-vivid);
            border-left-color: var(--orange-pelengkap);
            color: var(--surface);
            font-weight: 700;
        }

        /* KONTEN KANAN */
        .main-shell {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }
        .topbar {
            background: var(--surface);
            border-bottom: 1px solid var(--blue-border);
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            position: sticky;
            top: 0;
            z-index: 20;
        }
        .topbar-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .toggle-sidebar {
            background: var(--blue-soft);
            color: var(--navy-main);
            padding: 6px 10px;
            border-radius: 6px;
            font-weight: 700;
        }
        .toggle-sidebar:hover {
            background: var(--blue-vivid);
            color: var(--surface);
        }
        .topbar-judul {
            font-size: 16px;
            font-weight: 700;
            color: var(--navy-main);
            margin: 0;
        }
        .topbar-right {
            font-size: 13px;
            font-weight: 600;
            color: var(--blue-vivid);
            white-space: nowrap;
        }

        .content-area {
            padding: 22px 26px 44px 26px;
        }
        .hero-header {
            margin-bottom: 16px;
        }
        .judul-utama {
            font-size: 30px;
            font-weight: 700;
            margin: 0 0 4px 0;
            color: var(--navy-main);
            letter-spacing: -0.025em;
            line-height: 1.2;
        }
        .deskripsi-utama {
            margin: 0;
            font-size: 14.5px;
            font-weight: 500;
            color: var(--text-muted);
        }
        .bar-cari {
            background: var(--blue-tint);
            border: 1px solid var(--blue-border);
            border-left: 4px solid var(--blue-vivid);
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 18px;
        }
        .judul-bagian {
            font-size: 21px;
            font-weight: 700;
            margin: 8px 0 14px 0;
            padding-bottom: 8px;
            border-bottom: 3px solid var(--blue-vivid);
            color: var(--navy-main);
            letter-spacing: -0.02em;
        }

        .grid-kpi {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(195px, 1fr));
            gap: 14px;
            margin-bottom: 16px;
        }
        .kpi-card {
            background: var(--surface);
            border: 1px solid var(--blue-border);
            border-left: 5px solid var(--blue-vivid);
            border-radius: 10px;
            padding: 14px 16px;
        }
        .kpi-card:nth-child(2) { border-left-color: var(--blue-bright); }
        .kpi-card:nth-child(3) { border-left-color: var(--navy-main); }
        .kpi-card:nth-child(4) { border-left-color: var(--blue-mid); }
        .kpi-label {
            font-size: 11.5px;
            font-weight: 700;
            color: var(--blue-vivid);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 6px;
        }
        .kpi-value {
            font-size: 22px;
            font-weight: 800;
            color: var(--navy-main);
            letter-spacing: -0.02em;
        }

        /* 4 GRAFIK DALAM SATU BARIS */
        .grid-grafik-empat {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }
        @media (max-width: 1280px) {
            .grid-grafik-empat {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 680px) {
            .grid-grafik-empat {
                grid-template-columns: minmax(0, 1fr);
            }
        }
        .kartu-grafik {
            margin-bottom: 0 !important;
            padding: 14px 15px !important;
        }
        .kartu-grafik .kartu-header h3 {
            font-size: 15px;
        }
        .kartu-grafik .ket {
            font-size: 12.5px;
            margin-bottom: 10px;
        }
        .canvas-box {
            position: relative;
            height: 225px;
            width: 100%;
        }

        .kartu {
            background: var(--surface);
            border: 1px solid var(--blue-border);
            border-radius: 10px;
            padding: 18px 20px;
            margin-bottom: 16px;
        }
        .kartu-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            padding-bottom: 12px;
            margin-bottom: 14px;
            border-bottom: 1px solid var(--blue-soft);
        }
        .kartu-header h3 {
            margin: 0;
            font-size: 17px;
            font-weight: 700;
            color: var(--navy-main);
            letter-spacing: -0.015em;
        }
        .ket {
            margin: 0 0 14px 0;
            color: var(--text-muted);
            font-size: 13.5px;
        }

        /* FORM 2 KOLOM BERSIH */
        .form-grid-2 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 18px;
            margin-bottom: 14px;
        }
        .form-subjudul {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--navy-main);
            margin: 0 0 10px 0;
            padding-bottom: 5px;
            border-bottom: 1px solid var(--blue-soft);
        }
        .field-group {
            margin-bottom: 11px;
        }
        .field-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--navy-main);
            margin-bottom: 4px;
        }
        .field-group input, .field-group select {
            width: 100%;
        }
        .form-footer-aksi {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            flex-wrap: wrap;
            padding-top: 10px;
            border-top: 1px solid var(--blue-soft);
        }

        form.form-baris, div.form-baris {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            margin-bottom: 14px;
        }
        input, select {
            padding: 7px 11px;
            font-size: 14px;
            border: 1px solid var(--blue-border);
            border-radius: 6px;
            background: var(--surface);
            color: var(--navy-main);
        }
        input[readonly] {
            background: var(--blue-tint);
            color: var(--blue-vivid);
            font-weight: 700;
        }
        input:focus, select:focus {
            outline: 2px solid rgba(37, 99, 235, 0.25);
            border-color: var(--blue-vivid);
        }
        button {
            padding: 7px 14px;
            font-size: 14px;
            font-weight: 600;
            border: none;
            border-radius: 6px;
            background: var(--blue-vivid);
            color: var(--surface);
            cursor: pointer;
        }
        button:hover {
            background: var(--navy-main);
        }
        .btn-batal {
            display: inline-block;
            padding: 7px 13px;
            border-radius: 6px;
            background: var(--blue-tint);
            border: 1px solid var(--blue-border);
            color: var(--navy-main);
            font-weight: 600;
            font-size: 14px;
            text-decoration: none;
        }
        .btn-batal:hover {
            background: var(--blue-soft);
        }

        .wrap { overflow-x: auto; }
        table {
            border-collapse: collapse;
            width: 100%;
            font-size: 14px;
            background: var(--surface);
        }
        th, td {
            border: 1px solid var(--blue-border);
            padding: 8px 10px;
            text-align: left;
            color: var(--navy-main);
        }
        th {
            background: var(--blue-soft);
            font-weight: 700;
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--navy-main);
        }
        tr:nth-child(even) td {
            background: var(--blue-tint);
        }
        .empty-state {
            text-align: center;
            padding: 28px 16px;
            background: var(--blue-tint);
            border: 1px dashed var(--blue-border);
            border-radius: 8px;
            color: var(--text-muted);
        }
        .empty-title {
            font-weight: 600;
            font-size: 14px;
        }
        .notif {
            padding: 11px 15px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-weight: 600;
        }
        .ok {
            background: var(--blue-soft);
            border: 1px solid var(--blue-vivid);
            color: var(--navy-main);
        }
        .err {
            background: var(--red-soft);
            border: 1px solid var(--red-kurang);
            color: #991b1b;
            padding: 9px 12px;
            border-radius: 8px;
        }
        .aksi a {
            display: inline-block;
            padding: 3px 8px;
            margin-right: 6px;
            border-radius: 5px;
            background: var(--blue-soft);
            color: var(--navy-main);
            font-weight: 600;
            font-size: 13px;
            text-decoration: none;
        }
        .aksi a:hover {
            background: var(--blue-vivid);
            color: var(--surface);
        }
        .tersembunyi { display: none !important; }
        .sidebar.collapsed { width: 0; overflow: hidden; border: none; }

        /* Penyempurnaan visual dan hierarki navigasi */
        :root {
            --navy-deep: #101d35;
            --navy-main: #18345b;
            --blue-vivid: #2864c8;
            --blue-bright: #4b83dc;
            --blue-soft: #eaf1fb;
            --blue-tint: #f6f9fe;
            --blue-border: #dce6f4;
            --bg-canvas: #f4f7fb;
            --text-muted: #64748b;
        }
        .sidebar { width: 264px; border-right: 1px solid rgba(255,255,255,.08); box-shadow: 8px 0 24px rgba(15,35,65,.06); }
        .brand-box { padding: 24px 20px; }
        .brand-title { font-size: 18px; letter-spacing: -.03em; }
        .brand-sub { color: #b8c9e5; }
        .nav-group-label { padding: 22px 20px 8px; color: #9db4d6; font-size: 10px; }
        .nav-btn { margin: 2px 10px; width: calc(100% - 20px); border-left: 0; border-radius: 9px; padding: 11px 12px; color: #d7e3f5; }
        .nav-btn:hover { background: rgba(255,255,255,.09); }
        .nav-btn.aktif { background: #285da9; border-left: 0; box-shadow: inset 3px 0 #f59e0b; }
        .nav-arrow { opacity: .65; font-size: 18px; line-height: 1; }
        .topbar { padding: 14px 30px; box-shadow: 0 2px 12px rgba(20,45,80,.035); }
        .content-area { max-width: 1600px; width: 100%; margin: 0 auto; padding: 30px 32px 52px; }
        .hero-header { display:flex; justify-content:space-between; align-items:flex-end; margin-bottom: 22px; }
        .eyebrow { color: var(--blue-vivid); font-size: 10px; font-weight: 800; letter-spacing: .13em; margin-bottom: 7px; }
        .judul-utama { font-size: clamp(25px, 3vw, 34px); }
        .deskripsi-utama { color: #64748b; max-width: 760px; }
        .bar-cari { background: #fff; border: 1px solid var(--blue-border); border-left: 3px solid var(--blue-vivid); box-shadow: 0 4px 16px rgba(24,52,91,.035); }
        .judul-bagian { font-size: 22px; border-bottom: 0; padding-bottom: 0; margin: 8px 0 18px; }
        .kpi-card, .kartu { border: 1px solid #e3eaf4; box-shadow: 0 5px 18px rgba(24,52,91,.045); border-radius: 13px; }
        .kpi-card { padding: 18px 19px; }
        .kpi-label { color: #64748b; }
        .kpi-value { font-size: 25px; }
        .kartu { padding: 20px; margin-bottom: 18px; }
        .kartu-header { border-bottom-color: #edf1f7; }
        .kartu-header h3 { font-size: 16px; }
        input, select { min-height: 39px; border-color: #d7e1ee; border-radius: 8px; }
        button { border-radius: 8px; padding: 9px 15px; }
        .btn-batal { border-radius: 8px; }
        table { border: 0; border-spacing: 0; font-size: 13px; }
        th, td { padding: 11px 12px; border-left: 0; border-right: 0; border-color: #e7edf5; }
        th { background: #f0f5fc; color: #385477; font-size: 10px; }
        tr:nth-child(even) td { background: #fbfcfe; }
        tbody tr:hover td { background: #f0f6ff; }
        .aksi a { padding: 6px 9px; border-radius: 7px; }
        .notif { border-radius: 10px; }
        @media (max-width: 900px) {
            .sidebar { width: 230px; }
            .content-area { padding: 22px 18px 38px; }
        }
        @media (max-width: 600px) {
            body { display: block; }
            .sidebar { position: fixed; z-index: 50; left: 0; top: 0; transform: translateX(0); transition: transform .2s ease; }
            .sidebar.collapsed { width: 264px; transform: translateX(-100%); }
            .topbar { padding: 12px 16px; }
            .content-area { padding: 20px 14px 32px; }
            .judul-utama { font-size: 25px; }
            .grid-kpi { grid-template-columns: repeat(2, minmax(0,1fr)); }
            .kpi-value { font-size: 19px; }
        }



        .alur-langkah { display:flex; align-items:stretch; gap:8px; }
        .alur-item { flex:1; min-width:0; display:flex; flex-direction:column; align-items:flex-start; gap:5px; padding:13px; text-align:left; background:var(--blue-tint); border:1px solid var(--blue-border); color:var(--navy-main); border-radius:10px; }
        .alur-item:hover { background:var(--blue-soft); color:var(--navy-main); }
        .alur-nomor { font-size:11px; color:var(--blue-vivid); font-weight:800; letter-spacing:.08em; }
        .alur-item strong { font-size:13px; }
        .alur-item small { color:var(--text-muted); font-size:11px; line-height:1.35; }
        .alur-panah { align-self:center; color:var(--blue-mid); font-size:20px; font-weight:700; }
        .alur-pelengkap { display:flex; flex-wrap:wrap; gap:8px; margin-top:12px; padding-top:12px; border-top:1px solid var(--blue-soft); }
        .alur-pelengkap button { background:#fff; color:var(--navy-main); border:1px solid var(--blue-border); font-size:12px; }
        .alur-pelengkap button:hover { background:var(--blue-tint); color:var(--navy-main); }
        @media (max-width:800px) { .alur-langkah { display:grid; grid-template-columns:1fr 1fr; } .alur-panah { display:none; } }

        /* MODAL FORM TAMBAH DATA */
        .aksi-header { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; }
        .btn-tambah { display:inline-flex; align-items:center; gap:7px; padding:9px 15px; border-radius:8px; background:var(--blue-vivid); color:#fff; font-weight:700; }
        .btn-tambah:hover { background:var(--navy-main); }
        .modal-overlay { position:fixed; inset:0; z-index:1000; display:none; align-items:center; justify-content:center; padding:20px; background:rgba(2,8,23,.58); backdrop-filter:blur(3px); }
        .modal-overlay.terbuka { display:flex; }
        .modal-dialog { width:min(680px,100%); max-height:90vh; overflow:auto; background:#fff; border-radius:16px; box-shadow:0 24px 70px rgba(2,8,23,.28); }
        .modal-head { display:flex; align-items:flex-start; justify-content:space-between; gap:16px; padding:20px 22px; border-bottom:1px solid var(--blue-soft); }
        .modal-head h3 { margin:0; font-size:19px; color:var(--navy-main); }
        .modal-head p { margin:5px 0 0; color:var(--text-muted); font-size:13px; }
        .modal-close { background:var(--blue-tint); color:var(--navy-main); font-size:20px; padding:4px 11px; }
        .modal-body { padding:20px 22px 22px; }
        .modal-body .form-baris { align-items:stretch; }
        .modal-body .form-baris input, .modal-body .form-baris select { flex:1 1 220px; min-width:0; min-height:40px; }
        .modal-body .form-grid-2 { margin-bottom:16px; }
        .modal-actions { display:flex; justify-content:flex-end; gap:9px; padding-top:16px; margin-top:12px; border-top:1px solid var(--blue-soft); }
        body.modal-terbuka { overflow:hidden; }

        /* PALET TOMBOL AKSI: kontras tinggi dan konsisten */
        .aksi a {
            display:inline-flex; align-items:center; justify-content:center;
            min-height:32px; padding:7px 12px; margin:2px 5px 2px 0;
            border:1px solid transparent; border-radius:7px;
            font-size:12px; font-weight:700; letter-spacing:.01em;
            text-decoration:none; transition:background .15s ease, transform .15s ease, box-shadow .15s ease;
        }
        .aksi a[href*="edit"] { background:#1d4ed8; color:#fff; border-color:#1d4ed8; }
        .aksi a[href*="edit"]:hover { background:#1e40af; border-color:#1e40af; box-shadow:0 3px 8px rgba(29,78,216,.22); transform:translateY(-1px); }
        .aksi a[href*="hapus"] { background:#dc2626; color:#fff; border-color:#dc2626; }
        .aksi a[href*="hapus"]:hover { background:#b91c1c; border-color:#b91c1c; box-shadow:0 3px 8px rgba(220,38,38,.2); transform:translateY(-1px); }
        .btn-tambah { background:#166534; color:#fff; border:1px solid #166534; box-shadow:0 2px 5px rgba(22,101,52,.14); }
        .btn-tambah:hover { background:#14532d; border-color:#14532d; color:#fff; }
        button[type="submit"] { background:#1d4ed8; color:#fff; border:1px solid #1d4ed8; }
        button[type="submit"]:hover { background:#1e40af; border-color:#1e40af; }
        .btn-batal { background:#e2e8f0; color:#334155; border:1px solid #cbd5e1; }
        .btn-batal:hover { background:#cbd5e1; color:#0f172a; }
        .modal-close { background:#fee2e2; color:#991b1b; border:1px solid #fecaca; }
        .modal-close:hover { background:#fecaca; color:#7f1d1d; }
        .aksi a:focus-visible, button:focus-visible, .btn-batal:focus-visible { outline:3px solid rgba(59,130,246,.35); outline-offset:2px; }
        @media (max-width:600px) { .modal-overlay { padding:10px; } .modal-dialog { max-height:94vh; } .modal-head,.modal-body { padding:16px; } .aksi a { margin-bottom:4px; } }
    </style>
</head>
<body>
    <!-- SIDEBAR NAVIGASI KIRI (PELANGGAN DI ATAS) -->
    <aside id="sidebar" class="sidebar">
        <div class="brand-box">
            <h2 class="brand-title">Air Minum Rizvia</h2>
            <div class="brand-sub">Laporan operasional &amp; distribusi</div>
        </div>

        <div class="nav-group-label">Ringkasan</div>
        <button type="button" class="nav-btn aktif" data-target="ringkasan"><span>▦ &nbsp; Dashboard</span><span class="nav-arrow">›</span></button>

        <div class="nav-group-label">Data Master</div>
        <button type="button" class="nav-btn" data-target="pelanggan"><span>♙ &nbsp; Pelanggan</span><span class="nav-arrow">›</span></button>

        <div class="nav-group-label">Siklus Transaksi</div>
        <button type="button" class="nav-btn" data-target="pesanan"><span>▣ &nbsp; Pesanan &amp; Detail Pesanan</span><span class="nav-arrow">›</span></button>
        <button type="button" class="nav-btn" data-target="pembayaran"><span>＄ &nbsp; Pembayaran &amp; Tagihan</span><span class="nav-arrow">›</span></button>
        <button type="button" class="nav-btn" data-target="pengiriman"><span>➜ &nbsp; Pengiriman</span><span class="nav-arrow">›</span></button>

        <div class="nav-group-label">Persediaan &amp; Layanan</div>
        <button type="button" class="nav-btn" data-target="stok"><span>▥ &nbsp; Stok Gudang</span><span class="nav-arrow">›</span></button>
        <button type="button" class="nav-btn" data-target="galon"><span>◉ &nbsp; Peminjaman &amp; Pengembalian Galon</span><span class="nav-arrow">›</span></button>

        <div class="nav-group-label">Program Pelanggan</div>
        <button type="button" class="nav-btn" data-target="gift"><span>◇ &nbsp; Event &amp; Gift</span><span class="nav-arrow">›</span></button>
    </aside>

    <!-- AREA KONTEN KANAN -->
    <div class="main-shell">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" id="btnToggleSidebar" class="toggle-sidebar">&#9776;</button>
                <p id="topbarJudul" class="topbar-judul">Dashboard</p>
            </div>
            <div class="topbar-right" id="tanggalHariIni"><?= htmlspecialchars(date('d-m-Y'), ENT_QUOTES, 'UTF-8') ?></div>
        </header>

        <main class="content-area">
            <div class="hero-header">
                <div>
                    <div class="eyebrow">SISTEM INFORMASI OPERASIONAL</div>
                    <h1 class="judul-utama">Distribusi Air Minum Rizvia</h1>
                    <p class="deskripsi-utama">Kelola pelanggan, pesanan, pembayaran, pengiriman, persediaan, dan layanan dalam satu sistem.</p>
                </div>
            </div>

            <div class="bar-cari">
                <div class="form-baris" style="margin-bottom:0;">
                    <label for="cari_nama"><strong>Cari Nama Pelanggan:</strong></label>
                    <input type="text" id="cari_nama" list="daftar_pelanggan_list" placeholder="Ketik nama pelanggan..." autocomplete="off">
                    <button type="button" id="btn_reset_semua">Reset Filter</button>
                </div>
            </div>

            <datalist id="daftar_pelanggan_list">
                <?php foreach ($list_pelanggan as $pl): ?>
                    <option value="<?= htmlspecialchars((string)$pl['nama_pelanggan']) ?>"><?= htmlspecialchars((string)$pl['tipe_pelanggan']) ?></option>
                <?php endforeach; ?>
            </datalist>

            <?= $pesan_aksi ?>

            <!-- DATA MASTER: PELANGGAN -->
            <section class="bagian-utama tersembunyi" data-section="pelanggan">
                <h2 class="judul-bagian">Manajemen Data Pelanggan</h2>

                <div class="kartu">
                    <div class="kartu-header aksi-header">
                        <div><h3>Data Pelanggan</h3><p class="ket">Kelola identitas dan informasi kontak pelanggan.</p></div>
                        <button type="button" class="btn-tambah" data-modal-open="modalPelanggan">＋ Tambah Pelanggan</button>
                    </div>
                </div>
                <div class="modal-overlay" id="modalPelanggan" aria-hidden="true">
                    <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="judulModalPelanggan">
                        <div class="modal-head"><div><h3 id="judulModalPelanggan">Tambah Pelanggan Baru</h3><p>Lengkapi informasi pelanggan berikut.</p></div><button type="button" class="modal-close" data-modal-close aria-label="Tutup">×</button></div>
                        <div class="modal-body">
                    <form method="POST" action="index.php">
                        <div class="form-grid-2">
                            <div>
                                <div class="form-subjudul">Identitas Pelanggan</div>
                                <div class="field-group">
                                    <label>ID Pelanggan (Auto)</label>
                                    <input type="text" value="<?= htmlspecialchars($kode_pelanggan_auto) ?>" readonly>
                                </div>
                                <div class="field-group">
                                    <label for="tipe_pelanggan_in">Tipe Pelanggan</label>
                                    <select id="tipe_pelanggan_in" name="tipe_pelanggan" required>
                                        <option value="">-- Pilih Tipe Pelanggan --</option>
                                        <option value="Umum">Umum</option>
                                        <option value="Langganan">Langganan</option>
                                    </select>
                                </div>
                                <div class="field-group">
                                    <label for="nama_pelanggan_in">Nama Lengkap</label>
                                    <input type="text" id="nama_pelanggan_in" name="nama_pelanggan" placeholder="Masukkan nama pelanggan" required>
                                </div>
                            </div>

                            <div>
                                <div class="form-subjudul">Informasi Kontak</div>
                                <div class="field-group">
                                    <label for="no_hp_in">No. HP / Telepon</label>
                                    <input type="text" id="no_hp_in" name="no_hp" placeholder="08xxxxxxxxxx">
                                </div>
                                <div class="field-group">
                                    <label for="alamat_in">Alamat Lengkap</label>
                                    <input type="text" id="alamat_in" name="alamat" placeholder="Alamat lengkap pengiriman" required>
                                </div>
                            </div>
                        </div>

                        <div class="form-footer-aksi">
                            <button type="reset" class="btn-batal" style="cursor:pointer;">Reset</button>
                            <button type="submit" name="tambah_pelanggan">Simpan Pelanggan</button>
                        </div>
                    </form>
                        </div>
                    </div>
                </div>

                <?php if ($edit_pelanggan): ?>
                    <?php $hp_lama = $kol_hp_pelanggan !== null ? ($edit_pelanggan[$kol_hp_pelanggan] ?? '') : ''; ?>
                    <div class="kartu">
                        <div class="kartu-header">
                            <h3>Edit Pelanggan #<?= htmlspecialchars((string)$edit_pelanggan['pelangganid']) ?></h3>
                            <a href="index.php" class="btn-batal">Batal</a>
                        </div>
                        <form method="POST" action="index.php" class="form-baris">
                            <input type="hidden" name="pelanggan_id" value="<?= htmlspecialchars((string)$edit_pelanggan['pelangganid']) ?>">
                            <input type="text" name="nama_pelanggan" value="<?= htmlspecialchars((string)$edit_pelanggan['nama_pelanggan']) ?>" required>
                            <input type="text" name="no_hp" value="<?= htmlspecialchars((string)$hp_lama) ?>" placeholder="No. HP Pelanggan">
                            <?php if (isset($edit_pelanggan['alamat'])): ?>
                                <input type="text" name="alamat" value="<?= htmlspecialchars((string)$edit_pelanggan['alamat']) ?>" required>
                            <?php endif; ?>
                            <select name="tipe_pelanggan" required>
                                <option value="Umum" <?= ($edit_pelanggan['tipe_pelanggan'] === 'Umum') ? 'selected' : '' ?>>Umum</option>
                                <option value="Langganan" <?= ($edit_pelanggan['tipe_pelanggan'] === 'Langganan') ? 'selected' : '' ?>>Langganan</option>
                            </select>
                            <button type="submit" name="update_pelanggan">Simpan Perubahan</button>
                        </form>
                    </div>
                <?php endif; ?>

                <div class="kartu kartu-non-pelanggan">
                    <div class="kartu-header"><h3>Klasifikasi Pelanggan</h3></div>
                    <p class="ket">Ringkasan jumlah pelanggan berdasarkan segmen umum dan langganan.</p>
                    <?php tampil_tabel_biasa($d_klasifikasi_pelanggan, 'Belum ada data klasifikasi pelanggan.'); ?>
                </div>

                <div class="kartu">
                    <div class="kartu-header"><h3>Daftar Pelanggan</h3></div>
                    <?php if ($d_daftar_pelanggan['ok'] && !empty($d_daftar_pelanggan['rows'])): ?>
                        <div class="wrap">
                            <table class="tabel-filter">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nama Pelanggan</th>
                                        <th>No. HP</th>
                                        <th>Alamat</th>
                                        <th>Tipe Pelanggan</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($d_daftar_pelanggan['rows'] as $row): ?>
                                        <?php
                                        $nama_v = strtolower((string)($row['nama_pelanggan'] ?? ''));
                                        $hp_raw = ($kol_hp_pelanggan !== null && isset($row[$kol_hp_pelanggan])) ? trim((string)$row[$kol_hp_pelanggan]) : '';
                                        $hp_v   = ($hp_raw !== '') ? $hp_raw : '-';
                                        ?>
                                        <tr data-nama="<?= htmlspecialchars($nama_v) ?>" data-bayar="" data-kirim="">
                                            <td><?= htmlspecialchars((string)($row['pelangganid'] ?? '')) ?></td>
                                            <td><?= htmlspecialchars((string)($row['nama_pelanggan'] ?? '')) ?></td>
                                            <td><?= htmlspecialchars($hp_v) ?></td>
                                            <td><?= htmlspecialchars((string)($row['alamat'] ?? '-')) ?></td>
                                            <td><?= htmlspecialchars((string)($row['tipe_pelanggan'] ?? '')) ?></td>
                                            <td class="aksi">
                                                <a href="?edit_pelanggan=<?= urlencode((string)$row['pelangganid']) ?>">Edit</a>
                                                <a href="?hapus_pelanggan=<?= urlencode((string)$row['pelangganid']) ?>" onclick="return confirm('Yakin ingin menghapus pelanggan ini?');">Hapus</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <?php tampil_tabel_biasa($d_daftar_pelanggan, 'Belum ada data pelanggan.'); ?>
                    <?php endif; ?>
                </div>
            </section>

            <!-- RINGKASAN DASHBOARD & GRAFIK -->
            <section class="bagian-utama kartu-non-pelanggan" data-section="ringkasan">
                <h2 class="judul-bagian">Ringkasan Dashboard &amp; Grafik Operasional</h2>

                <div class="grid-kpi">
                    <div class="kpi-card">
                        <div class="kpi-label">Total Pelanggan</div>
                        <div class="kpi-value"><?= number_format((float)$kpi_pelanggan, 0, ',', '.') ?></div>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-label">Total Pesanan</div>
                        <div class="kpi-value"><?= number_format((float)$kpi_pesanan, 0, ',', '.') ?></div>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-label">Total Dana Diterima</div>
                        <div class="kpi-value">Rp <?= number_format((float)$kpi_bayar, 0, ',', '.') ?></div>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-label">Total Galon Beredar</div>
                        <div class="kpi-value"><?= number_format((float)$kpi_galon, 0, ',', '.') ?> Galon</div>
                    </div>
                </div>

                <div class="kartu alur-operasional">
                    <div class="kartu-header"><div><h3>Alur Operasional</h3><p class="ket">Urutan pengelolaan utama sesuai kebutuhan sistem distribusi air minum.</p></div></div>
                    <div class="alur-langkah">
                        <button type="button" class="alur-item" data-target="pelanggan"><span class="alur-nomor">01</span><strong>Data Pelanggan</strong><small>Identitas &amp; tipe pelanggan</small></button>
                        <span class="alur-panah">→</span>
                        <button type="button" class="alur-item" data-target="pesanan"><span class="alur-nomor">02</span><strong>Pesanan</strong><small>Produk, jumlah &amp; total</small></button>
                        <span class="alur-panah">→</span>
                        <button type="button" class="alur-item" data-target="pembayaran"><span class="alur-nomor">03</span><strong>Pembayaran</strong><small>Metode &amp; riwayat bayar</small></button>
                        <span class="alur-panah">→</span>
                        <button type="button" class="alur-item" data-target="pengiriman"><span class="alur-nomor">04</span><strong>Pengiriman</strong><small>Kurir &amp; status kirim</small></button>
                    </div>
                    <div class="alur-pelengkap">
                        <button type="button" data-target="stok">▥ Persediaan Stok</button>
                        <button type="button" data-target="galon">◉ Peminjaman &amp; Pengembalian Galon</button>
                        <button type="button" data-target="gift">◇ Event &amp; Gift</button>
                    </div>
                </div>

                <!-- 4 grafik disusun sejajar dalam satu baris -->
                <div class="grid-grafik-empat">
                    <div class="kartu kartu-grafik">
                        <div class="kartu-header"><h3>Status Pembayaran</h3></div>
                        <p class="ket">Proporsi transaksi per status pelunasan.</p>
                        <div class="canvas-box"><canvas id="grafikStatusBayar"></canvas></div>
                    </div>

                    <div class="kartu kartu-grafik">
                        <div class="kartu-header"><h3>Metode Pembayaran</h3></div>
                        <p class="ket">Total dana masuk tiap metode bayar.</p>
                        <div class="canvas-box"><canvas id="grafikMetodeBayar"></canvas></div>
                    </div>

                    <div class="kartu kartu-grafik">
                        <div class="kartu-header"><h3>Galon Beredar</h3></div>
                        <p class="ket">Jumlah galon beredar per pelanggan.</p>
                        <div class="canvas-box"><canvas id="grafikGalonBeredar"></canvas></div>
                    </div>

                    <!-- Grafik stok per gudang dengan penanda merah untuk kekurangan stok -->
                    <div class="kartu kartu-grafik">
                        <div class="kartu-header"><h3>Stok &amp; Kekurangan Gudang</h3></div>
                        <p class="ket">Stok per gudang (biru) dan kekurangan stok (merah).</p>
                        <div class="canvas-box"><canvas id="grafikStokGudang"></canvas></div>
                    </div>
                </div>
            </section>

            <!-- 2. PENGELOLAAN PESANAN -->
            <section class="bagian-utama tersembunyi" data-section="pesanan">
                <h2 class="judul-bagian">Pengelolaan Pesanan</h2>

                <div class="kartu">
                    <div class="kartu-header">
                        <h3>Riwayat &amp; Pencatatan Pesanan</h3>
                        <button type="button" class="btn-tambah" data-modal-open="modalPesanan">＋ Buat Pesanan</button>
                    </div>

                    <div class="modal-overlay" id="modalPesanan" aria-hidden="true">
                        <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="judulModalPesanan">
                            <div class="modal-head"><div><h3 id="judulModalPesanan">Buat Pesanan Baru</h3><p>Pilih pelanggan dan gudang, lalu catat tanggal serta nilai pesanan.</p></div><button type="button" class="modal-close" data-modal-close aria-label="Tutup">×</button></div>
                            <div class="modal-body">
                        <form method="POST" action="index.php" class="form-baris" style="margin-bottom:0;">
                            <input type="text" name="nama_pelanggan_input" list="daftar_pelanggan_list" placeholder="Ketik nama pelanggan..." autocomplete="off" required>
                            <select name="gudang_id" required>
                                <option value="">-- Pilih Gudang --</option>
                                <?php foreach ($list_gudang as $gd): ?>
                                    <option value="<?= htmlspecialchars((string)$gd['gudangid']) ?>"><?= htmlspecialchars((string)$gd['nama_gudang']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="date" name="tanggal_pesan" value="<?= date('Y-m-d') ?>" required>
                            <input type="number" name="total_harga" placeholder="Total Harga" min="0" step="0.01" required>
                            <input type="text" name="status_pesanan" placeholder="Status (misal: Diproses)" required>
                            <button type="submit" name="tambah_pesanan">Simpan Pesanan</button>
                        </form>
                            </div>
                        </div>
                    </div>

                    <?php if ($edit_pesanan): ?>
                        <form method="POST" action="index.php" class="form-baris">
                            <input type="hidden" name="pesanan_id" value="<?= htmlspecialchars((string)$edit_pesanan['pesananid']) ?>">
                            <select name="pelanggan_id" required>
                                <?php foreach ($list_pelanggan as $pl): ?>
                                    <option value="<?= htmlspecialchars((string)$pl['pelangganid']) ?>" <?= ((string)$pl['pelangganid'] === (string)$edit_pesanan['pelangganid']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars((string)$pl['nama_pelanggan']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <select name="gudang_id" required>
                                <?php foreach ($list_gudang as $gd): ?>
                                    <option value="<?= htmlspecialchars((string)$gd['gudangid']) ?>" <?= ((string)$gd['gudangid'] === (string)$edit_pesanan['gudangid']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars((string)$gd['nama_gudang']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="date" name="tanggal_pesan" value="<?= htmlspecialchars((string)$edit_pesanan['tanggal_pesan']) ?>" required>
                            <input type="number" name="total_harga" value="<?= htmlspecialchars((string)$edit_pesanan['total_harga']) ?>" min="0" step="0.01" required>
                            <input type="text" name="status_pesanan" value="<?= htmlspecialchars((string)$edit_pesanan['status_pesanan']) ?>" required>
                            <button type="submit" name="update_pesanan">Update Pesanan</button>
                            <a href="index.php" class="btn-batal">Batal</a>
                        </form>
                    <?php endif; ?>

                    <?php if ($d_pesanan['ok'] && !empty($d_pesanan['rows'])): ?>
                        <div class="wrap">
                            <table class="tabel-filter">
                                <thead>
                                    <tr>
                                        <th>ID Pesanan</th>
                                        <th>Pelanggan</th>
                                        <th>Gudang</th>
                                        <th>Tanggal Pesan</th>
                                        <th>Total Harga</th>
                                        <th>Status Pesanan</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($d_pesanan['rows'] as $row): ?>
                                        <tr data-nama="<?= htmlspecialchars(strtolower((string)$row['nama_pelanggan'])) ?>" data-bayar="" data-kirim="">
                                            <td><?= htmlspecialchars((string)$row['pesananid']) ?></td>
                                            <td><?= htmlspecialchars((string)$row['nama_pelanggan']) ?></td>
                                            <td><?= htmlspecialchars((string)$row['nama_gudang']) ?></td>
                                            <td><?= htmlspecialchars((string)$row['tanggal_pesan']) ?></td>
                                            <td><?= htmlspecialchars((string)$row['total_harga']) ?></td>
                                            <td><?= htmlspecialchars((string)$row['status_pesanan']) ?></td>
                                            <td class="aksi">
                                                <a href="?edit_pesanan=<?= urlencode((string)$row['pesananid']) ?>">Edit</a>
                                                <a href="?hapus_pesanan=<?= urlencode((string)$row['pesananid']) ?>" onclick="return confirm('Yakin ingin menghapus pesanan ini?');">Hapus</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <?php tampil_tabel_biasa($d_pesanan, 'Belum ada riwayat pesanan.'); ?>
                    <?php endif; ?>
                </div>

                <div class="kartu">
                    <div class="kartu-header"><h3>Rincian Item per Pesanan</h3></div>
                    <form method="GET" action="index.php" class="form-baris">
                        <label for="pesanan_id">ID Pesanan:</label>
                        <input type="number" id="pesanan_id" name="pesanan_id" value="<?= $pesanan_id_filter ?>" min="1" required>
                        <button type="submit">Tampilkan</button>
                    </form>
                    <?php tampil_tabel_biasa($d_detail_pesanan, 'Belum ada rincian item untuk pesanan ini.'); ?>
                </div>
            </section>

            <!-- 3. PENCATATAN PEMBAYARAN & TAGIHAN -->
            <section class="bagian-utama tersembunyi" data-section="pembayaran">
                <h2 class="judul-bagian">Pencatatan Pembayaran &amp; Tagihan</h2>

                <div class="kartu">
                    <div class="kartu-header aksi-header"><div><h3>Riwayat Pembayaran &amp; Saldo Tagihan</h3><p class="ket">Pantau pembayaran dan sisa tagihan setiap pesanan.</p></div><button type="button" class="btn-tambah" data-modal-open="modalPembayaran">＋ Tambah Pembayaran</button></div>

                    <div class="modal-overlay" id="modalPembayaran" aria-hidden="true">
                      <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="judulModalPembayaran">
                        <div class="modal-head"><div><h3 id="judulModalPembayaran">Catat Pembayaran</h3><p>Pilih pesanan, metode, tanggal, dan jumlah pembayaran.</p></div><button type="button" class="modal-close" data-modal-close aria-label="Tutup">×</button></div>
                        <div class="modal-body">
                    <form method="POST" action="index.php" class="form-baris">
                        <select name="pesanan_id" required>
                            <option value="">-- Pilih Pesanan --</option>
                            <?php foreach ($list_pesanan_select as $ps): ?>
                                <option value="<?= htmlspecialchars((string)$ps['pesananid']) ?>">
                                    #<?= htmlspecialchars((string)$ps['pesananid']) ?> - <?= htmlspecialchars((string)$ps['nama_pelanggan']) ?> (Total: <?= htmlspecialchars((string)$ps['total_harga']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="date" name="tanggal_pembayaran" value="<?= date('Y-m-d') ?>" required>
                        <select name="metode_pembayaran" required>
                            <option value="">-- Metode Bayar --</option>
                            <option value="Tunai">Tunai</option>
                            <option value="Transfer">Transfer</option>
                            <option value="QRIS">QRIS</option>
                        </select>
                        <input type="number" name="jumlah_pembayaran" placeholder="Jumlah Bayar" min="1" step="0.01" required>
                        <select name="status_pembayaran" required>
                            <option value="">-- Status Bayar --</option>
                            <option value="Lunas">Lunas</option>
                            <option value="Lunas Sebagian">Lunas Sebagian</option>
                            <option value="Belum Lunas">Belum Lunas</option>
                        </select>
                        <div class="modal-actions"><button type="button" class="btn-batal" data-modal-close>Batal</button><button type="submit" name="tambah_pembayaran">Simpan Pembayaran</button></div>
                    </form>
                        </div>
                      </div>
                    </div>

                    <div class="form-baris">
                        <label for="filter_status_bayar"><strong>Filter Status Pembayaran:</strong></label>
                        <select id="filter_status_bayar">
                            <option value="">-- Semua Status Pembayaran --</option>
                            <?php foreach ($opsi_status_bayar as $st_bayar): ?>
                                <option value="<?= htmlspecialchars(strtolower((string)$st_bayar)) ?>">
                                    <?= htmlspecialchars((string)$st_bayar) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php tampil_tabel_biasa($d_pembayaran_cicilan, 'Belum ada riwayat pembayaran.'); ?>
                </div>

                <div class="kartu kartu-non-pelanggan">
                    <div class="kartu-header"><h3>Rekap Penerimaan per Metode Pembayaran</h3></div>
                    <?php tampil_tabel_biasa($d_rekap_metode, 'Belum ada data metode pembayaran.'); ?>
                </div>
            </section>

            <!-- 4. PEMANTAUAN PENGIRIMAN -->
            <section class="bagian-utama tersembunyi" data-section="pengiriman">
                <h2 class="judul-bagian">Pemantauan Pengiriman</h2>

                <div class="kartu">
                    <div class="kartu-header"><h3>Filter Status Kirim</h3></div>
                    <div class="form-baris" style="margin-bottom:0;">
                        <label for="filter_status_kirim"><strong>Status Kirim:</strong></label>
                        <select id="filter_status_kirim">
                            <option value="">-- Semua Status Kirim --</option>
                            <?php foreach ($opsi_status_kirim as $st_kirim): ?>
                                <option value="<?= htmlspecialchars(strtolower((string)$st_kirim)) ?>">
                                    <?= htmlspecialchars((string)$st_kirim) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="kartu">
                    <div class="kartu-header"><h3>Penugasan &amp; Pesanan Belum Terkirim</h3></div>
                    <?php tampil_tabel_biasa($d_pengiriman_belum, 'Tidak ada pesanan yang menunggu pengiriman.'); ?>
                </div>

                <div class="kartu">
                    <div class="kartu-header"><h3>Keberangkatan, Penerimaan &amp; Status Pengiriman</h3></div>
                    <?php tampil_tabel_biasa($d_status_pengiriman, 'Belum ada data pengiriman.'); ?>
                </div>
            </section>

            <!-- 5. PENGENDALIAN STOK GUDANG -->
            <section class="bagian-utama kartu-non-pelanggan tersembunyi" data-section="stok">
                <h2 class="judul-bagian">Pengendalian Stok Gudang</h2>

                <div class="kartu">
                    <div class="kartu-header"><h3>Posisi Stok per Gudang</h3></div>

                    <?php if ($edit_stok): ?>
                        <form method="POST" action="index.php" class="form-baris">
                            <input type="hidden" name="stok_id" value="<?= htmlspecialchars((string)$edit_stok['stokid']) ?>">
                            <input type="number" name="jumlah_stok" value="<?= htmlspecialchars((string)$edit_stok['jumlah_stok']) ?>" min="0" required>
                            <input type="number" name="stok_minimum" value="<?= htmlspecialchars((string)$edit_stok['stok_minimum']) ?>" min="0" required>
                            <button type="submit" name="update_stok">Update Stok</button>
                            <a href="index.php" class="btn-batal">Batal</a>
                        </form>
                    <?php endif; ?>

                    <?php if ($d_stok_gudang['ok'] && !empty($d_stok_gudang['rows'])): ?>
                        <div class="wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Gudang</th>
                                        <th>Produk</th>
                                        <th>Jumlah Stok</th>
                                        <th>Stok Minimum</th>
                                        <th>Indikator</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($d_stok_gudang['rows'] as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars((string)$row['nama_gudang']) ?></td>
                                            <td><?= htmlspecialchars((string)$row['nama_produk']) ?></td>
                                            <td><?= htmlspecialchars((string)$row['jumlah_stok']) ?></td>
                                            <td><?= htmlspecialchars((string)$row['stok_minimum']) ?></td>
                                            <td><?= htmlspecialchars((string)$row['indikator']) ?></td>
                                            <td class="aksi">
                                                <a href="?edit_stok=<?= urlencode((string)$row['stokid']) ?>">Edit</a>
                                                <a href="?hapus_stok=<?= urlencode((string)$row['stokid']) ?>" onclick="return confirm('Yakin ingin menghapus data stok ini?');">Hapus</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <?php tampil_tabel_biasa($d_stok_gudang, 'Belum ada data stok gudang.'); ?>
                    <?php endif; ?>
                </div>

                <div class="kartu">
                    <div class="kartu-header"><h3>Peringatan Stok di Bawah Batas Minimum</h3></div>
                    <?php tampil_tabel_biasa($d_stok_alert, 'Semua stok gudang aman di atas batas minimum.'); ?>
                </div>
            </section>

            <!-- 6. PENGELOLAAN SIRKULASI GALON -->
            <section class="bagian-utama tersembunyi" data-section="galon">
                <h2 class="judul-bagian">Pengelolaan Sirkulasi Galon</h2>

                <div class="kartu">
                    <div class="kartu-header"><h3>Sirkulasi Galon Beredar &amp; Deposit</h3></div>
                    <?php tampil_tabel_biasa($d_galon_beredar, 'Belum ada data sirkulasi galon.'); ?>
                </div>

                <div class="kartu kartu-non-pelanggan">
                    <div class="kartu-header"><h3>Rekapitulasi Kondisi Pengembalian Galon</h3></div>
                    <?php tampil_tabel_biasa($d_kondisi_galon, 'Belum ada data pengembalian galon.'); ?>
                </div>
            </section>

            <!-- 7. PENGELOLAAN EVENT & GIFT -->
            <section class="bagian-utama tersembunyi" data-section="gift">
                <h2 class="judul-bagian">Pengelolaan Event &amp; Gift</h2>

                <div class="kartu kartu-non-pelanggan">
                    <div class="kartu-header"><h3>Data Event</h3></div>
                    <?php tampil_tabel_biasa($d_event, 'Belum ada data event.'); ?>
                </div>

                <div class="kartu kartu-non-pelanggan">
                    <div class="kartu-header"><h3>Inventaris Gift</h3></div>
                    <?php tampil_tabel_biasa($d_gift, 'Belum ada data inventaris gift.'); ?>
                </div>

                <div class="kartu">
                    <div class="kartu-header aksi-header"><div><h3>Alokasi Pemberian Gift</h3><p class="ket">Catat gift yang diberikan kepada pelanggan langganan pada suatu event.</p></div><button type="button" class="btn-tambah" data-modal-open="modalGift">＋ Catat Pemberian Gift</button></div>
                    <div class="modal-overlay" id="modalGift" aria-hidden="true">
                      <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="judulModalGift">
                        <div class="modal-head"><div><h3 id="judulModalGift">Catat Pemberian Gift</h3><p>Pilih event, pelanggan langganan, gift, jumlah, dan tanggal pemberian.</p></div><button type="button" class="modal-close" data-modal-close aria-label="Tutup">×</button></div>
                        <div class="modal-body">
                    <form method="POST" action="index.php" class="form-baris">
                        <select name="event_id" required>
                            <option value="">-- Pilih Event --</option>
                            <?php foreach ($list_event as $ev): ?>
                                <option value="<?= htmlspecialchars((string)$ev['eventid']) ?>">
                                    #<?= htmlspecialchars((string)$ev['eventid']) ?> - <?= htmlspecialchars((string)$ev['nama_event']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <select name="pelanggan_id" required>
                            <option value="">-- Pilih Pelanggan Langganan --</option>
                            <?php foreach ($list_langganan as $lg): ?>
                                <option value="<?= htmlspecialchars((string)$lg['pelangganid']) ?>"><?= htmlspecialchars((string)$lg['nama_pelanggan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="gift_id" required>
                            <option value="">-- Pilih Gift --</option>
                            <?php foreach ($list_gift as $gf): ?>
                                <option value="<?= htmlspecialchars((string)$gf['giftid']) ?>">
                                    <?= htmlspecialchars((string)$gf['nama_gift']) ?> (Stok: <?= htmlspecialchars((string)$gf['stok_gift']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="number" name="jumlah" placeholder="Jumlah" min="1" required>
                        <input type="date" name="tanggal_diberikan" value="<?= date('Y-m-d') ?>" required>
                        <div class="modal-actions"><button type="button" class="btn-batal" data-modal-close>Batal</button><button type="submit" name="tambah_pemberian_gift">Simpan Pemberian Gift</button></div>
                    </form>
                        </div>
                      </div>
                    </div>

                    <?php if ($d_alokasi_gift['ok'] && !empty($d_alokasi_gift['rows'])): ?>
                        <div class="wrap">
                            <table class="tabel-filter">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Event</th>
                                        <th>Pelanggan</th>
                                        <th>Tipe</th>
                                        <th>Gift</th>
                                        <th>Jumlah</th>
                                        <th>Total Biaya</th>
                                        <th>Tanggal Diberikan</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($d_alokasi_gift['rows'] as $row): ?>
                                        <tr data-nama="<?= htmlspecialchars(strtolower((string)$row['nama_pelanggan'])) ?>" data-bayar="" data-kirim="">
                                            <td><?= htmlspecialchars((string)$row['pemberian_giftid']) ?></td>
                                            <td><?= htmlspecialchars((string)$row['nama_event']) ?></td>
                                            <td><?= htmlspecialchars((string)$row['nama_pelanggan']) ?></td>
                                            <td><?= htmlspecialchars((string)$row['tipe_pelanggan']) ?></td>
                                            <td><?= htmlspecialchars((string)$row['nama_gift']) ?></td>
                                            <td><?= htmlspecialchars((string)$row['jumlah']) ?></td>
                                            <td><?= htmlspecialchars((string)$row['total_biaya_gift']) ?></td>
                                            <td><?= htmlspecialchars((string)$row['tanggal_diberikan']) ?></td>
                                            <td class="aksi">
                                                <a href="?hapus_pemberian_gift=<?= urlencode((string)$row['pemberian_giftid']) ?>" onclick="return confirm('Hapus catatan pemberian gift ini?');">Hapus</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <?php tampil_tabel_biasa($d_alokasi_gift, 'Belum ada data alokasi pemberian gift.'); ?>
                    <?php endif; ?>
                </div>

                <div class="kartu">
                    <div class="kartu-header"><h3>Pelanggan Langganan Belum Menerima Gift</h3></div>
                    <form method="GET" action="index.php" class="form-baris">
                        <label for="event_id">Pilih Event:</label>
                        <select id="event_id" name="event_id">
                            <?php foreach ($list_event as $ev): ?>
                                <option value="<?= htmlspecialchars((string)$ev['eventid']) ?>" <?= ((int)$ev['eventid'] === $event_id_filter) ? 'selected' : '' ?>>
                                    #<?= htmlspecialchars((string)$ev['eventid']) ?> - <?= htmlspecialchars((string)$ev['nama_event']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit">Cek</button>
                    </form>
                    <?php tampil_tabel_biasa($d_belum_dapat_gift, 'Semua pelanggan langganan sudah menerima gift pada event ini.'); ?>
                </div>
            </section>
        </main>
    </div>

    <script>
    (function () {
        // Navigasi Sidebar
        const navButtons = document.querySelectorAll('.nav-btn[data-target], .alur-item[data-target], .alur-pelengkap button[data-target]');
        const sections = document.querySelectorAll('section.bagian-utama[data-section]');
        const topbarJudul = document.getElementById('topbarJudul');
        const sidebar = document.getElementById('sidebar');
        const btnToggle = document.getElementById('btnToggleSidebar');

        function pilihBagian(target) {
            navButtons.forEach(btn => btn.classList.toggle('aktif', btn.dataset.target === target));
            const btnAktif = Array.from(navButtons).find(b => b.dataset.target === target);
            if (topbarJudul && btnAktif) {
                topbarJudul.textContent = btnAktif.textContent.trim();
            }
            sections.forEach(sec => {
                sec.classList.toggle('tersembunyi', sec.dataset.section !== target);
            });
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        navButtons.forEach(btn => {
            btn.addEventListener('click', () => pilihBagian(btn.dataset.target));
        });

        // Dashboard menjadi halaman awal; navigasi menampilkan satu modul pada satu waktu.
        pilihBagian('ringkasan');

        const tanggalHariIni = document.getElementById('tanggalHariIni');
        if (tanggalHariIni) {
            tanggalHariIni.textContent = new Intl.DateTimeFormat('id-ID', {
                weekday: 'long', day: '2-digit', month: 'long', year: 'numeric'
            }).format(new Date());
        }

        if (btnToggle && sidebar) {
            btnToggle.addEventListener('click', () => sidebar.classList.toggle('collapsed'));
        }

        // Modal tambah data: form dibuka hanya ketika tombol Tambah diklik.
        function tutupModal(modal) {
            if (!modal) return;
            modal.classList.remove('terbuka');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('modal-terbuka');
        }
        document.querySelectorAll('[data-modal-open]').forEach(btn => {
            btn.addEventListener('click', () => {
                const modal = document.getElementById(btn.dataset.modalOpen);
                if (!modal) return;
                modal.classList.add('terbuka');
                modal.setAttribute('aria-hidden', 'false');
                document.body.classList.add('modal-terbuka');
                const focusable = modal.querySelector('input:not([readonly]), select, button');
                if (focusable) setTimeout(() => focusable.focus(), 30);
            });
        });
        document.querySelectorAll('[data-modal-close]').forEach(btn => {
            btn.addEventListener('click', () => tutupModal(btn.closest('.modal-overlay')));
        });
        document.querySelectorAll('.modal-overlay').forEach(modal => {
            modal.addEventListener('click', e => { if (e.target === modal) tutupModal(modal); });
        });
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.terbuka').forEach(tutupModal);
        });

        // Konfigurasi font dan perpaduan shade biru untuk grafik
        const fontGrafik = "'Inter', sans-serif";
        const warnaTeksGrafik = '#001f54';
        const shadeBiru = ['#001f54', '#2563eb', '#3b82f6', '#60a5fa', '#93c5fd'];

        // Grafik 1: Proporsi Status Pembayaran (berbagai shade biru)
        const dataStatusBayar = <?= json_encode($chart_status_bayar, JSON_UNESCAPED_UNICODE) ?>;
        const elStatusBayar = document.getElementById('grafikStatusBayar');
        if (elStatusBayar && Array.isArray(dataStatusBayar) && dataStatusBayar.length > 0) {
            new Chart(elStatusBayar, {
                type: 'doughnut',
                data: {
                    labels: dataStatusBayar.map(r => r.status_pembayaran),
                    datasets: [{
                        data: dataStatusBayar.map(r => Number(r.jumlah)),
                        backgroundColor: shadeBiru,
                        borderColor: '#ffffff',
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, color: warnaTeksGrafik, font: { size: 11.5, family: fontGrafik } } } }
                }
            });
        }

        // Grafik 2: Penerimaan per Metode Pembayaran (berbagai shade biru)
        const dataMetodeBayar = <?= json_encode($d_rekap_metode['rows'] ?? [], JSON_UNESCAPED_UNICODE) ?>;
        const elMetodeBayar = document.getElementById('grafikMetodeBayar');
        if (elMetodeBayar && Array.isArray(dataMetodeBayar) && dataMetodeBayar.length > 0) {
            new Chart(elMetodeBayar, {
                type: 'bar',
                data: {
                    labels: dataMetodeBayar.map(r => r.metode_pembayaran),
                    datasets: [{
                        label: 'Total Diterima (Rp)',
                        data: dataMetodeBayar.map(r => Number(r.total_diterima)),
                        backgroundColor: ['#001f54', '#2563eb', '#60a5fa', '#93c5fd'],
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { ticks: { color: warnaTeksGrafik, font: { size: 11.5, family: fontGrafik } }, grid: { display: false } },
                        y: { ticks: { color: warnaTeksGrafik, font: { size: 11, family: fontGrafik } }, grid: { color: '#dbeafe' } }
                    }
                }
            });
        }

        // Grafik 3: Sirkulasi Galon Beredar per Pelanggan (shade biru cerah)
        const dataGalon = <?= json_encode(array_slice($d_galon_beredar['rows'] ?? [], 0, 6), JSON_UNESCAPED_UNICODE) ?>;
        const elGalon = document.getElementById('grafikGalonBeredar');
        if (elGalon && Array.isArray(dataGalon) && dataGalon.length > 0) {
            new Chart(elGalon, {
                type: 'bar',
                data: {
                    labels: dataGalon.map(r => r.nama_pelanggan),
                    datasets: [{
                        label: 'Galon Beredar',
                        data: dataGalon.map(r => Number(r.galon_beredar)),
                        backgroundColor: '#3b82f6',
                        borderRadius: 6
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { ticks: { color: warnaTeksGrafik, font: { size: 11, family: fontGrafik } }, grid: { color: '#dbeafe' } },
                        y: { ticks: { color: warnaTeksGrafik, font: { size: 11.5, family: fontGrafik } }, grid: { display: false } }
                    }
                }
            });
        }

        // Grafik 4: Stok per Gudang & Kekurangan Stok (merah untuk kekurangan stok, biru untuk stok gudang)
        const dataStokGudang = <?= json_encode($chart_stok_gudang, JSON_UNESCAPED_UNICODE) ?>; // Mengambil data stok aktual, batas minimum, dan kekurangan per gudang
        const elStokGudang = document.getElementById('grafikStokGudang');
        if (elStokGudang && Array.isArray(dataStokGudang) && dataStokGudang.length > 0) {
            const labelGudang = dataStokGudang.map(r => r.nama_gudang); // Label nama gudang di sumbu X
            const stokAktual = dataStokGudang.map(r => Number(r.total_stok)); // Jumlah stok aktual per gudang
            const stokMinimum = dataStokGudang.map(r => Number(r.total_minimum)); // Batas stok minimum sebagai acuan garis
            const kekuranganStok = dataStokGudang.map(r => Number(r.total_kekurangan)); // Selisih kekurangan stok agar terlihat jelas mana yang kurang

            new Chart(elStokGudang, {
                type: 'bar',
                data: {
                    labels: labelGudang,
                    datasets: [
                        {
                            label: 'Stok Gudang', // Batang utama posisi stok per gudang berwarna biru
                            data: stokAktual,
                            backgroundColor: '#2563eb',
                            borderRadius: 5
                        },
                        {
                            label: 'Kekurangan Stok', // Batang berwarna merah tegas khusus untuk menandai gudang yang kekurangan stok
                            data: kekuranganStok,
                            backgroundColor: '#dc2626',
                            borderRadius: 5
                        },
                        {
                            type: 'line', // Garis batas minimum stok per gudang berwarna navy
                            label: 'Batas Minimum',
                            data: stokMinimum,
                            borderColor: '#001f54',
                            backgroundColor: '#001f54',
                            borderWidth: 2,
                            borderDash: [4, 4],
                            tension: 0.2,
                            pointRadius: 3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { boxWidth: 12, color: warnaTeksGrafik, font: { size: 11, family: fontGrafik } }
                        }
                    },
                    scales: {
                        x: { ticks: { color: warnaTeksGrafik, font: { size: 11.5, family: fontGrafik } }, grid: { display: false } },
                        y: { beginAtZero: true, ticks: { color: warnaTeksGrafik, font: { size: 11, family: fontGrafik } }, grid: { color: '#dbeafe' } }
                    }
                }
            });
        }

        // Filter Instan Tanpa Reload
        const inputNama   = document.getElementById('cari_nama');
        const selectBayar = document.getElementById('filter_status_bayar');
        const selectKirim = document.getElementById('filter_status_kirim');
        const btnReset    = document.getElementById('btn_reset_semua');

        function terapkanFilterInstan() {
            const qNama  = (inputNama ? inputNama.value : '').trim().toLowerCase();
            const qBayar = (selectBayar ? selectBayar.value : '').trim().toLowerCase();
            const qKirim = (selectKirim ? selectKirim.value : '').trim().toLowerCase();

            document.querySelectorAll('table.tabel-filter tbody tr').forEach((tr) => {
                const rowNama  = (tr.dataset.nama || '').toLowerCase();
                const rowBayar = (tr.dataset.bayar || '').toLowerCase();
                const rowKirim = (tr.dataset.kirim || '').toLowerCase();

                let cocok = true;
                if (qNama !== '' && !rowNama.includes(qNama)) cocok = false;
                if (cocok && qBayar !== '' && rowBayar !== qBayar) cocok = false;
                if (cocok && qKirim !== '' && rowKirim !== qKirim) cocok = false;

                tr.classList.toggle('tersembunyi', !cocok);
            });

            if (qNama !== '') {
                sections.forEach(sec => {
                    const tables = Array.from(sec.querySelectorAll('table.tabel-filter'));
                    if (tables.length === 0) return;
                    const adaTampil = tables.some(tbl =>
                        Array.from(tbl.querySelectorAll('tbody tr')).some(tr => !tr.classList.contains('tersembunyi'))
                    );
                    sec.classList.toggle('tersembunyi', !adaTampil);
                });
            }
        }

        if (inputNama) {
            inputNama.addEventListener('input', terapkanFilterInstan);
            inputNama.addEventListener('change', terapkanFilterInstan);
        }
        if (selectBayar) selectBayar.addEventListener('change', terapkanFilterInstan);
        if (selectKirim) selectKirim.addEventListener('change', terapkanFilterInstan);
        if (btnReset) {
            btnReset.addEventListener('click', () => {
                if (inputNama) inputNama.value = '';
                if (selectBayar) selectBayar.value = '';
                if (selectKirim) selectKirim.value = '';
                terapkanFilterInstan();
            });
        }
    })();
    </script>
</body>
</html>