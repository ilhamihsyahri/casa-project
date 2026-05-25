<?php
session_start();

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'koneksi.php';
require_once 'header.php';

// Hitung total nilai pengeluaran/pemakaian
$q_total_keluar = "SELECT SUM(total_hpp) as total_beban FROM tb_barang_keluar";
$res_total = mysqli_query($conn, $q_total_keluar);
$row_total = mysqli_fetch_assoc($res_total);
$total_beban = $row_total['total_beban'] ? $row_total['total_beban'] : 0;
?>

<div class="bg-white p-6 rounded-xl shadow-md border border-gray-200">
    
    <!-- Tombol Kembali -->
    <div class="mb-4 border-b border-gray-100 pb-4 flex justify-between items-center">
        <a href="index.php" class="inline-flex items-center text-slate-500 hover:text-slate-800 font-medium text-sm transition-colors bg-slate-50 hover:bg-slate-100 px-3 py-1.5 rounded border border-slate-200">
            <i class="fas fa-arrow-left mr-2"></i> Kembali ke Dashboard
        </a>
        <a href="cetak.php?jenis=riwayat" target="_blank" class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium py-1.5 px-4 rounded text-sm transition-colors shadow-sm flex items-center">
            <i class="fas fa-print mr-2"></i> Cetak Laporan PDF
        </a>
    </div>

    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-3">
        <div>
            <h2 class="text-2xl font-bold text-slate-800 mb-1">Riwayat Penggunaan Barang</h2>
            <p class="text-sm text-gray-600">Laporan seluruh suku cadang yang telah digunakan/keluar dari gudang beserta nilai Harga Pokok (HPP) bebannya.</p>
        </div>
        <div class="bg-indigo-50 border border-indigo-200 text-indigo-800 p-3 rounded-lg text-right w-full sm:w-auto shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-indigo-500 mb-1">Total Nilai HPP Dikeluarkan</p>
            <p class="text-2xl font-extrabold">Rp <?php echo number_format($total_beban, 0, ',', '.'); ?></p>
        </div>
    </div>

    <!-- Tabel Riwayat -->
    <div class="overflow-x-auto rounded-lg border border-gray-200">
        <table class="min-w-full divide-y divide-gray-200 text-sm text-left">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-4 py-3 font-semibold text-gray-600">No</th>
                    <th class="px-4 py-3 font-semibold text-gray-600">Tanggal</th>
                    <th class="px-4 py-3 font-semibold text-gray-600 text-center">Foto</th>
                    <th class="px-4 py-3 font-semibold text-gray-600">Nama Barang (Part)</th>
                    <th class="px-4 py-3 font-bold text-red-600 text-center">Qty Dipakai</th>
                    <th class="px-4 py-3 font-semibold text-gray-600 text-right">Harga Rata-Rata/Pcs</th>
                    <th class="px-4 py-3 font-semibold text-gray-600 text-right">Total HPP (Beban)</th>
                    <th class="px-4 py-3 font-semibold text-gray-600">Keterangan</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php
                $query = "SELECT k.*, b.nama_barang, b.foto 
                          FROM tb_barang_keluar k 
                          JOIN tb_barang b ON k.id_barang = b.id_barang 
                          ORDER BY k.tgl_keluar DESC, k.id_keluar DESC";
                $result = mysqli_query($conn, $query);
                $no = 1;

                if (mysqli_num_rows($result) > 0) {
                    while($row = mysqli_fetch_assoc($result)) {
                        echo "<tr class='hover:bg-slate-50 transition-colors'>";
                        echo "<td class='px-4 py-3'>{$no}</td>";
                        
                        // Format Tanggal (Contoh: 24 May 2026)
                        $tgl = date('d M Y', strtotime($row['tgl_keluar']));
                        echo "<td class='px-4 py-3 text-gray-600 whitespace-nowrap'>{$tgl}</td>";
                        
                        // Menampilkan Foto
                        echo "<td class='px-4 py-2 text-center w-16'>";
                        if (!empty($row['foto'])) {
                            echo "<img src='uploads/{$row['foto']}' class='w-10 h-10 object-cover rounded shadow-sm mx-auto border border-slate-200'>";
                        } else {
                            echo "<div class='w-10 h-10 bg-slate-100 rounded flex items-center justify-center text-[9px] font-medium text-slate-400 mx-auto border border-slate-200'>No Pic</div>";
                        }
                        echo "</td>";
                        
                        echo "<td class='px-4 py-3 font-medium text-slate-800'>{$row['nama_barang']}</td>";
                        echo "<td class='px-4 py-3 text-center font-bold text-red-500'>- {$row['qty_keluar']}</td>";
                        echo "<td class='px-4 py-3 text-right text-gray-600'>Rp " . number_format($row['harga_rata_rata'], 0, ',', '.') . "</td>";
                        echo "<td class='px-4 py-3 text-right font-semibold text-slate-800'>Rp " . number_format($row['total_hpp'], 0, ',', '.') . "</td>";
                        
                        // Keterangan
                        $ket = !empty($row['keterangan']) ? $row['keterangan'] : "<span class='text-gray-400 italic'>Tanpa keterangan</span>";
                        echo "<td class='px-4 py-3 text-gray-600 text-xs'>{$ket}</td>";

                        echo "</tr>";
                        $no++;
                    }
                } else {
                    echo "<tr><td colspan='8' class='px-4 py-8 text-center text-gray-500'>Belum ada riwayat penggunaan barang.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'footer.php'; ?>