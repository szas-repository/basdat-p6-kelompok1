<?php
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
                        eksekusi(
                            $conn,
                            "UPDATE gift SET stok_gift = stok_gift - $1 WHERE giftid = $2",
                            [(int)$jumlah_in, (int)$gift_id_in]
                        );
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
    $detail_pg = ambil_baris($conn, "SELECT giftid, jumlah FROM pemberian_gift WHERE pemberian_giftid = $1", [$id_pg]);
    $res_del = eksekusi($conn, "DELETE FROM pemberian_gift WHERE pemberian_giftid = $1", [$id_pg]);
    if ($res_del) {
        if (!empty($detail_pg['rows'])) {
            eksekusi(
                $conn,
                "UPDATE gift SET stok_gift = stok_gift + $1 WHERE giftid = $2",
                [(int)$detail_pg['rows'][0]['jumlah'], (int)$detail_pg['rows'][0]['giftid']]
            );
        }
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

// Query khusus item stok gudang yang mengalami kekurangan (stok aktual < stok minimum)
$peringatan_stok_kurang = ambil_baris($conn, "
    SELECT g.nama_gudang,
           pr.nama_produk,
           s.jumlah_stok,
           s.stok_minimum,
           (s.stok_minimum - s.jumlah_stok) AS kekurangan
    FROM stok s
    JOIN gudang g  ON g.gudangid  = s.gudangid
    JOIN produk pr ON pr.produkid = s.produkid
    WHERE s.jumlah_stok < s.stok_minimum
    ORDER BY (s.stok_minimum - s.jumlah_stok) DESC, g.nama_gudang ASC
");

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
            --red-soft: #fef2f2;
            --red-border: #fecaca;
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

        /* 3 GRAFIK + 1 PANEL PERINGATAN STOK KURANG DALAM SATU BARIS */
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

        /* Panel peringatan yang hanya menampilkan stok gudang yang kurang */
        .alert-stok-box {
            height: 225px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding-right: 2px;
        }
        .alert-stok-item {
            background: var(--red-soft);
            border: 1px solid var(--red-border);
            border-left: 4px solid var(--red-kurang);
            border-radius: 8px;
            padding: 9px 11px;
        }
        .alert-stok-judul {
            font-size: 13px;
            font-weight: 700;
            color: var(--navy-main);
            margin-bottom: 2px;
        }
        .alert-stok-detail {
            font-size: 12px;
            color: #991b1b;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
        }
        .alert-stok-aman {
            height: 225px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            background: var(--blue-tint);
            border: 1px dashed var(--blue-border);
            border-radius: 8px;
            padding: 14px;
            color: var(--navy-main);
            font-size: 13px;
            font-weight: 600;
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
    </style>
</head>
<body>
    <!-- SIDEBAR NAVIGASI KIRI (PELANGGAN DI ATAS) -->
    <aside id="sidebar" class="sidebar">
        <div class="brand-box">
            <h2 class="brand-title">Air Minum Rizvia</h2>
            <div class="brand-sub">Laporan operasional &amp; distribusi</div>
        </div>

        <div class="nav-group-label">Mulai Cepat</div>
        <button type="button" class="nav-btn aktif" data-target="pelanggan">Pelanggan</button>
        <button type="button" class="nav-btn" data-target="ringkasan">Dashboard &amp; Grafik</button>
        <button type="button" class="nav-btn" data-target="semua">Semua Bagian</button>

        <div class="nav-group-label">Transaksi &amp; Distribusi</div>
        <button type="button" class="nav-btn" data-target="pesanan">Pesanan</button>
        <button type="button" class="nav-btn" data-target="pembayaran">Pembayaran &amp; Tagihan</button>
        <button type="button" class="nav-btn" data-target="pengiriman">Pemantauan Pengiriman</button>

        <div class="nav-group-label">Inventaris &amp; Event</div>
        <button type="button" class="nav-btn" data-target="stok">Stok Gudang</button>
        <button type="button" class="nav-btn" data-target="galon">Sirkulasi Galon</button>
        <button type="button" class="nav-btn" data-target="gift">Event &amp; Gift</button>
    </aside>

    <!-- AREA KONTEN KANAN -->
    <div class="main-shell">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" id="btnToggleSidebar" class="toggle-sidebar">&#9776;</button>
                <p id="topbarJudul" class="topbar-judul">Pelanggan</p>
            </div>
            <div class="topbar-right">Sunday, 29 November 2026</div>
        </header>

        <main class="content-area">
            <div class="hero-header">
                <h1 class="judul-utama">Distribusi Air Minum Rizvia</h1>
                <p class="deskripsi-utama">Laporan operasional dan distribusi air minum</p>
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

            <!-- 1. MANAJEMEN DATA PELANGGAN (DITAMPILKAN PERTAMA KALI) -->
            <section class="bagian-utama" data-section="pelanggan">
                <h2 class="judul-bagian">Manajemen Data Pelanggan</h2>

                <div class="kartu">
                    <div class="kartu-header">
                        <h3>Tambah Pelanggan Baru</h3>
                    </div>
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
            <section class="bagian-utama kartu-non-pelanggan tersembunyi" data-section="ringkasan">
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

                <!-- 3 grafik + 1 kartu peringatan stok kurang dalam satu baris -->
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

                    <!-- Peringatan stok gudang: hanya menampilkan item yang stoknya kurang dari batas minimum -->
                    <div class="kartu kartu-grafik">
                        <div class="kartu-header"><h3>Peringatan Stok Kurang</h3></div>
                        <p class="ket">Hanya menampilkan stok gudang di bawah minimum.</p>
                        <?php if ($peringatan_stok_kurang['ok'] && !empty($peringatan_stok_kurang['rows'])): ?>
                            <div class="alert-stok-box">
                                <?php foreach ($peringatan_stok_kurang['rows'] as $st_kurang): ?>
                                    <div class="alert-stok-item">
                                        <div class="alert-stok-judul">
                                            <?= htmlspecialchars((string)$st_kurang['nama_gudang']) ?> &mdash; <?= htmlspecialchars((string)$st_kurang['nama_produk']) ?>
                                        </div>
                                        <div class="alert-stok-detail">
                                            Kurang <?= htmlspecialchars((string)$st_kurang['kekurangan']) ?> (Stok: <?= htmlspecialchars((string)$st_kurang['jumlah_stok']) ?> / Min: <?= htmlspecialchars((string)$st_kurang['stok_minimum']) ?>)
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert-stok-aman">Semua stok gudang aman, tidak ada stok yang kurang.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <!-- 2. PENGELOLAAN PESANAN -->
            <section class="bagian-utama tersembunyi" data-section="pesanan">
                <h2 class="judul-bagian">Pengelolaan Pesanan</h2>

                <div class="kartu">
                    <div class="kartu-header">
                        <h3>Riwayat &amp; Pencatatan Pesanan</h3>
                        <button type="button" onclick="document.getElementById('formTambahPesananBox').classList.toggle('tersembunyi')">+ Catat Pesanan Baru</button>
                    </div>

                    <div id="formTambahPesananBox" class="tersembunyi" style="margin-bottom:16px;padding:14px;background:var(--blue-tint);border-radius:8px;border:1px solid var(--blue-border);">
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
                    <div class="kartu-header"><h3>Riwayat Pembayaran &amp; Saldo Tagihan</h3></div>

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
                        <button type="submit" name="tambah_pembayaran">Tambah Pembayaran</button>
                    </form>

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
                    <div class="kartu-header"><h3>1. Data Event</h3></div>
                    <?php tampil_tabel_biasa($d_event, 'Belum ada data event.'); ?>
                </div>

                <div class="kartu kartu-non-pelanggan">
                    <div class="kartu-header"><h3>2. Inventaris Gift</h3></div>
                    <?php tampil_tabel_biasa($d_gift, 'Belum ada data inventaris gift.'); ?>
                </div>

                <div class="kartu">
                    <div class="kartu-header"><h3>3. Alokasi Pemberian Gift</h3></div>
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
                        <button type="submit" name="tambah_pemberian_gift">Catat Pemberian Gift</button>
                    </form>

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
                    <div class="kartu-header"><h3>4. Pelanggan Langganan Belum Menerima Gift</h3></div>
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
        const navButtons = document.querySelectorAll('.nav-btn[data-target]');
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
                if (target === 'semua') {
                    sec.classList.remove('tersembunyi');
                } else {
                    sec.classList.toggle('tersembunyi', sec.dataset.section !== target);
                }
            });
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        navButtons.forEach(btn => {
            btn.addEventListener('click', () => pilihBagian(btn.dataset.target));
        });

        if (btnToggle && sidebar) {
            btnToggle.addEventListener('click', () => sidebar.classList.toggle('collapsed'));
        }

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