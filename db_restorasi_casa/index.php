<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'koneksi.php';
require_once 'header.php';

// ==========================================
// LOGIKA 1: UNTUK 4 KOTAK METRIK (DASHBOARD)
// ==========================================
$query_reparasi = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_barang_keluar");
$total_reparasi = mysqli_fetch_assoc($query_reparasi)['total'] ?? 0;

$query_masuk_total = mysqli_query($conn, "SELECT SUM(qty_masuk) as total FROM tb_barang_masuk");
$total_masuk = mysqli_fetch_assoc($query_masuk_total)['total'] ?? 0;

$query_keluar_total = mysqli_query($conn, "SELECT SUM(qty_keluar) as total FROM tb_barang_keluar");
$total_keluar = mysqli_fetch_assoc($query_keluar_total)['total'] ?? 0;

$stock_tersedia = $total_masuk - $total_keluar;

$query_brg_masuk = mysqli_query($conn, "SELECT COUNT(DISTINCT id_barang) as total FROM tb_barang_masuk");
$total_brg_masuk = mysqli_fetch_assoc($query_brg_masuk)['total'] ?? 0;

// ==========================================
// LOGIKA 2: UNTUK TABEL MIX METHOD
// ==========================================
$query_tabel = "SELECT 
            b.id_barang,
            b.nama_barang,
            b.foto,
            COALESCE(SUM(bm.qty_masuk), 0) as total_qty_masuk,
            COALESCE(SUM(bm.qty_masuk * bm.harga_beli), 0) as total_nilai_masuk,
            (SELECT COALESCE(SUM(qty_keluar), 0) FROM tb_barang_keluar WHERE id_barang = b.id_barang) as total_qty_keluar
          FROM tb_barang b
          LEFT JOIN tb_barang_masuk bm ON b.id_barang = bm.id_barang
          GROUP BY b.id_barang";
$result_tabel = mysqli_query($conn, $query_tabel);

$total_semua_aset = 0;
$data_barang = [];

while ($row = mysqli_fetch_assoc($result_tabel)) {
    $qty_sisa = $row['total_qty_masuk'] - $row['total_qty_keluar'];
    
    $harga_rata_rata = 0;
    if ($row['total_qty_masuk'] > 0) {
        $harga_rata_rata = $row['total_nilai_masuk'] / $row['total_qty_masuk'];
    }
    
    $nilai_aset_item = $qty_sisa * $harga_rata_rata;
    $total_semua_aset += $nilai_aset_item;

    $row['qty_sisa'] = $qty_sisa;
    $row['harga_rata_rata'] = $harga_rata_rata;
    $row['nilai_aset'] = $nilai_aset_item;
    $data_barang[] = $row;
}
?>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8 mt-4">
    <div class="bg-[#007bff] text-white p-6 rounded shadow-sm relative overflow-hidden">
        <h3 class="text-lg font-semibold mb-2 relative z-10">Total Reparasi</h3>
        <div class="text-4xl font-bold relative z-10"><?php echo number_format($total_reparasi, 0, ',', '.'); ?></div>
        <i class="fas fa-tools absolute -right-4 -bottom-4 text-white opacity-20 text-7xl"></i>
    </div>
    <div class="bg-[#28a745] text-white p-6 rounded shadow-sm relative overflow-hidden">
        <h3 class="text-lg font-semibold mb-2 relative z-10">Total Qty Tersedia</h3>
        <div class="flex items-baseline relative z-10">
            <span class="text-4xl font-bold mr-2"><?php echo number_format($stock_tersedia, 0, ',', '.'); ?></span>
            <span class="text-lg font-medium">Pcs</span>
        </div>
        <i class="fas fa-box-open absolute -right-4 -bottom-4 text-white opacity-20 text-7xl"></i>
    </div>
    <div class="bg-[#17a2b8] text-white p-6 rounded shadow-sm relative overflow-hidden">
        <h3 class="text-lg font-semibold mb-2 relative z-10">Variasi Part Masuk</h3>
        <div class="flex items-baseline relative z-10">
            <span class="text-4xl font-bold mr-2"><?php echo number_format($total_brg_masuk, 0, ',', '.'); ?></span>
            <span class="text-lg font-medium">Jenis</span>
        </div>
        <i class="fas fa-cubes absolute -right-4 -bottom-4 text-white opacity-20 text-7xl"></i>
    </div>
    <div class="bg-[#dc3545] text-white p-6 rounded shadow-sm relative overflow-hidden">
        <h3 class="text-lg font-semibold mb-2 relative z-10">Qty Terpakai</h3>
        <div class="flex items-baseline relative z-10">
            <span class="text-4xl font-bold mr-2"><?php echo number_format($total_keluar, 0, ',', '.'); ?></span>
            <span class="text-lg font-medium">Pcs</span>
        </div>
        <i class="fas fa-dolly absolute -right-4 -bottom-4 text-white opacity-20 text-7xl"></i>
    </div>
</div>

<div class="bg-white p-6 md:p-8 rounded-xl shadow-sm border border-slate-200 mb-6">
    
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800 mb-2">Data Persediaan Barang</h2>
            <p class="text-slate-500 text-sm">Data di bawah menggunakan <b>Metode Rata-Rata (Mix Method)</b>.</p>
        </div>
        
        <!-- Deretan Tombol Aksi Lengkap -->
        <div class="flex flex-wrap gap-2 justify-end">
            <a href="cetak.php?jenis=persediaan" target="_blank" class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium py-2 px-3 rounded text-sm transition-colors shadow-sm">
                <i class="fas fa-print mr-1"></i> Cetak PDF
            </a>
            <a href="statistik.php" class="bg-sky-500 hover:bg-sky-600 text-white font-medium py-2 px-3 rounded text-sm transition-colors shadow-sm">
                <i class="fas fa-chart-bar mr-1"></i> Statistik
            </a>
            <a href="riwayat_keluar.php" class="bg-amber-500 hover:bg-amber-600 text-white font-medium py-2 px-3 rounded text-sm transition-colors shadow-sm">
                <i class="fas fa-history mr-1"></i> Riwayat
            </a>
            <a href="tambah_barang.php" class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-3 rounded text-sm transition-colors shadow-sm">
                <i class="fas fa-plus mr-1"></i> Stok
            </a>
            <a href="pakai_barang.php" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-3 rounded text-sm transition-colors shadow-sm">
                <i class="fas fa-minus mr-1"></i> Pakai
            </a>
        </div>
    </div>

    <!-- KARTU TOTAL NILAI -->
    <div class="bg-[#111827] rounded-lg p-6 flex flex-col md:flex-row justify-between items-center mb-8 shadow-md">
        <div class="mb-4 md:mb-0">
            <h3 class="text-blue-300 font-bold tracking-wider text-sm mb-1 uppercase">Total Nilai Aset / Persediaan Saat Ini</h3>
            <p class="text-slate-400 text-sm">Diakumulasi dari seluruh stok yang tersisa di gudang.</p>
        </div>
        <div class="text-3xl md:text-4xl font-extrabold text-white">
            Rp <?php echo number_format($total_semua_aset, 0, ',', '.'); ?>
        </div>
    </div>

    <!-- TABEL DATA -->
    <div class="overflow-x-auto border border-slate-200 rounded-lg">
        <table class="min-w-full bg-white text-sm text-left">
            <thead class="bg-slate-50 text-indigo-900 border-b border-slate-200">
                <tr>
                    <th class="py-4 px-4 font-semibold">No</th>
                    <th class="py-4 px-4 font-semibold">Foto</th>
                    <th class="py-4 px-4 font-semibold">Nama Barang (Part)</th>
                    <th class="py-4 px-4 font-bold text-center text-indigo-700">Total Stok</th>
                    <th class="py-4 px-4 font-semibold text-right">Harga Rata-Rata/Pcs</th>
                    <th class="py-4 px-4 font-semibold text-right">Total Nilai Aset</th>
                    <th class="py-4 px-4 font-semibold text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php 
                $no = 1;
                foreach ($data_barang as $item): 
                ?>
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4 text-slate-500"><?php echo $no++; ?></td>
                    <td class="py-3 px-4">
                        <?php if($item['foto'] && file_exists('uploads/'.$item['foto'])): ?>
                            <img src="uploads/<?php echo $item['foto']; ?>" alt="foto" class="w-12 h-12 object-cover rounded shadow-sm border border-slate-200">
                        <?php else: ?>
                            <div class="w-12 h-12 bg-slate-100 text-slate-400 flex items-center justify-center rounded text-xs border border-slate-200">No Pic</div>
                        <?php endif; ?>
                    </td>
                    <td class="py-3 px-4 font-medium text-slate-800"><?php echo htmlspecialchars($item['nama_barang']); ?></td>
                    <td class="py-3 px-4 text-center font-bold text-indigo-600 text-base">
                        <?php echo number_format($item['qty_sisa'], 0, ',', '.'); ?>
                    </td>
                    <td class="py-3 px-4 text-right text-slate-600">
                        Rp <?php echo number_format($item['harga_rata_rata'], 0, ',', '.'); ?>
                    </td>
                    <td class="py-3 px-4 text-right font-medium text-slate-800">
                        Rp <?php echo number_format($item['nilai_aset'], 0, ',', '.'); ?>
                    </td>
                    <td class="py-3 px-4 text-center">
                        <a href="edit_barang.php?id=<?php echo $item['id_barang']; ?>" class="inline-block bg-blue-50 text-blue-600 hover:bg-blue-100 px-3 py-1 rounded text-xs font-medium mr-1 transition-colors">Edit</a>
                        <a href="hapus_barang.php?id=<?php echo $item['id_barang']; ?>" onclick="return confirm('Yakin ingin menghapus barang ini?')" class="inline-block bg-red-50 text-red-600 hover:bg-red-100 px-3 py-1 rounded text-xs font-medium transition-colors">Hapus</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'footer.php'; ?>