<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'koneksi.php';
require_once 'header.php';

$pesan_sukses = "";
$pesan_error = "";

// PROSES LOGIKA MIX METHOD SAAT FORM DISUBMIT
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_barang = mysqli_real_escape_string($conn, $_POST['id_barang']);
    $qty_diminta = (int)$_POST['qty_pakai'];

    if ($qty_diminta <= 0) {
        $pesan_error = "Jumlah barang yang dipakai harus lebih dari 0!";
    } else {
        // 1. Hitung Stok dan Harga Rata-Rata Saat Ini
        $cek_stok = mysqli_query($conn, "SELECT 
                                            b.nama_barang, 
                                            SUM(m.qty_sisa) as total_sisa,
                                            SUM(m.qty_sisa * m.harga_beli) as total_nilai
                                         FROM tb_barang b
                                         JOIN tb_barang_masuk m ON b.id_barang = m.id_barang 
                                         WHERE m.id_barang = '$id_barang'");
        $row_stok = mysqli_fetch_assoc($cek_stok);
        $total_sisa = $row_stok['total_sisa'] ? $row_stok['total_sisa'] : 0;
        $nama_barang = $row_stok['nama_barang'];
        
        // Perhitungan Harga Rata-Rata
        $harga_rata_rata = $total_sisa > 0 ? ($row_stok['total_nilai'] / $total_sisa) : 0;

        if ($total_sisa < $qty_diminta) {
            $pesan_error = "Stok tidak mencukupi! Anda meminta $qty_diminta pcs, tapi stok tersisa $total_sisa pcs.";
        } else {
            // 2. Hitung Total HPP berdasarkan harga rata-rata
            $total_hpp = $qty_diminta * $harga_rata_rata;

            // 3. Kurangi stok fisik di database (Kurangi baris dari yang ada agar sinkron)
            $query_kurangi = "SELECT * FROM tb_barang_masuk WHERE id_barang = '$id_barang' AND qty_sisa > 0 ORDER BY id_masuk ASC";
            $result_kurangi = mysqli_query($conn, $query_kurangi);
            
            $sisa_kebutuhan = $qty_diminta;

            while ($row = mysqli_fetch_assoc($result_kurangi)) {
                if ($sisa_kebutuhan <= 0) break;

                $id_masuk = $row['id_masuk'];
                $stok_batch_ini = $row['qty_sisa'];

                if ($stok_batch_ini >= $sisa_kebutuhan) {
                    $jumlah_diambil = $sisa_kebutuhan;
                    $sisa_kebutuhan = 0;
                } else {
                    $jumlah_diambil = $stok_batch_ini;
                    $sisa_kebutuhan -= $stok_batch_ini;
                }

                mysqli_query($conn, "UPDATE tb_barang_masuk SET qty_sisa = qty_sisa - $jumlah_diambil WHERE id_masuk = '$id_masuk'");
            }

            // --- TAMBAHAN BARU: Catat ke Tabel Riwayat Keluar ---
            $tgl_keluar = date('Y-m-d'); // Mengambil tanggal hari ini otomatis
            $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
            
            $query_insert_riwayat = "INSERT INTO tb_barang_keluar (id_barang, tgl_keluar, qty_keluar, harga_rata_rata, total_hpp, keterangan) 
                                     VALUES ('$id_barang', '$tgl_keluar', '$qty_diminta', '$harga_rata_rata', '$total_hpp', '$keterangan')";
            mysqli_query($conn, $query_insert_riwayat);
            // ----------------------------------------------------

            // 4. Sukses
            $harga_format = number_format(round($harga_rata_rata), 0, ',', '.');
            $hpp_format = number_format(round($total_hpp), 0, ',', '.');
            $pesan_sukses = "Berhasil memakai <b>$qty_diminta</b> pcs <b>$nama_barang</b>.<br>
                             <span class='text-sm mt-1 block text-indigo-700'><b>Detail (Mix Method):</b><br>
                             Harga Rata-Rata /pcs: Rp $harga_format <br>
                             Total HPP yang dibebankan: <b>Rp $hpp_format</b></span>";
        }
    }
}
?>

<div class="bg-white p-6 rounded-xl shadow-md border border-gray-200 max-w-3xl mx-auto">
    <div class="flex items-center justify-between mb-6 border-b pb-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Form Penggunaan Barang (Mix Method)</h2>
            <p class="text-sm text-gray-500 mt-1">Sistem akan menghitung beban harga pokok menggunakan nilai Rata-Rata persediaan.</p>
        </div>
        <a href="index.php" class="text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 px-4 py-2 rounded-lg text-sm font-medium transition">
            &larr; Kembali
        </a>
    </div>

    <?php if ($pesan_error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4 shadow-sm">
            <span class="block sm:inline"><?php echo $pesan_error; ?></span>
        </div>
    <?php endif; ?>

    <?php if ($pesan_sukses): ?>
        <div class="bg-indigo-50 border border-indigo-400 text-indigo-800 px-4 py-3 rounded relative mb-4 shadow-sm">
            <span class="block sm:inline"><?php echo $pesan_sukses; ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="" class="space-y-6">
        <div>
            <label class="block text-sm font-bold text-slate-700 mb-2">Pilih Barang (Part)</label>
            <select name="id_barang" required class="block w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-slate-50 transition">
                <option value="" disabled selected>-- Pilih part yang akan dipakai --</option>
                <?php
                $q_barang = "SELECT b.id_barang, b.nama_barang, SUM(m.qty_sisa) as total_stok 
                             FROM tb_barang b 
                             LEFT JOIN tb_barang_masuk m ON b.id_barang = m.id_barang 
                             GROUP BY b.id_barang";
                $res_barang = mysqli_query($conn, $q_barang);
                while($b = mysqli_fetch_assoc($res_barang)) {
                    $stok_teks = $b['total_stok'] > 0 ? $b['total_stok'] . " pcs" : "Habis";
                    echo "<option value='{$b['id_barang']}'>{$b['nama_barang']} (Tersedia: {$stok_teks})</option>";
                }
                ?>
            </select>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-2">Jumlah (Qty)</label>
                <input type="number" name="qty_pakai" min="1" required placeholder="Contoh: 5" class="block w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-slate-50 transition">
            </div>
            
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-2">Keterangan / Keperluan</label>
                <input type="text" name="keterangan" placeholder="Misal: Helm Pelanggan A" class="block w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-slate-50 transition">
            </div>
        </div>

        <div class="pt-4 border-t border-slate-200">
            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-4 rounded-lg focus:outline-none focus:shadow-outline transition-colors shadow-md">
                Proses Potong Stok (Average Method)
            </button>
        </div>
    </form>
</div>

<?php require_once 'footer.php'; ?>