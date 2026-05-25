<?php
session_start();

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'koneksi.php';
require_once 'header.php';

// 1. QUERY UNTUK MENGAMBIL DATA TOP 10 BARANG YANG PALING BANYAK KELUAR
$query_stats = "SELECT b.nama_barang, b.foto, SUM(k.qty_keluar) as total_volume 
                FROM tb_barang_keluar k 
                JOIN tb_barang b ON k.id_barang = b.id_barang 
                GROUP BY k.id_barang 
                ORDER BY total_volume DESC 
                LIMIT 10";
$result_stats = mysqli_query($conn, $query_stats);

// Menyiapkan array untuk Chart.js dan Sidebar
$labels = [];
$data_volume = [];
$sidebar_items = [];

if (mysqli_num_rows($result_stats) > 0) {
    while ($row = mysqli_fetch_assoc($result_stats)) {
        $labels[] = $row['nama_barang']; // Untuk teks bawah grafik
        $data_volume[] = $row['total_volume']; // Untuk tinggi batang grafik
        $sidebar_items[] = $row; // Untuk daftar di kiri
    }
}
?>

<!-- Load Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="mb-6 flex justify-between items-center">
    <div>
        <h2 class="text-2xl font-bold text-slate-800">Statistik Data Produk</h2>
        <p class="text-sm text-gray-500">Grafik Jumlah Penggunaan / Penjualan Tertinggi (Volume Penjualan)</p>
    </div>
    <a href="index.php" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium py-2 px-4 rounded-lg transition-colors text-sm border border-slate-300 flex items-center shadow-sm">
        <i class="fas fa-arrow-left mr-2"></i> Kembali ke Dashboard
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
    
    <!-- KOLOM KIRI: Daftar Produk (Sesuai referensi gambar) -->
    <div class="lg:col-span-1 bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden flex flex-col h-[500px]">
        <div class="bg-slate-100 px-4 py-3 border-b border-gray-200">
            <h3 class="font-bold text-slate-700 text-sm">Top 10 Part Keluar</h3>
        </div>
        <div class="overflow-y-auto flex-grow p-2 space-y-2">
            
            <?php if (empty($sidebar_items)): ?>
                <div class="text-center p-4 text-gray-400 text-sm">Belum ada data barang keluar.</div>
            <?php else: ?>
                <?php foreach ($sidebar_items as $index => $item): ?>
                    <!-- Item List -->
                    <div class="flex items-center p-2 <?php echo $index === 0 ? 'bg-blue-50 border border-blue-200 rounded-lg' : 'hover:bg-slate-50 border border-transparent border-b-slate-100'; ?> transition-colors cursor-default">
                        <!-- Foto -->
                        <div class="w-14 h-14 shrink-0 mr-3 rounded overflow-hidden bg-slate-200 border border-slate-300 flex items-center justify-center">
                            <?php if(!empty($item['foto'])): ?>
                                <img src="uploads/<?php echo htmlspecialchars($item['foto']); ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <span class="text-[9px] text-slate-400 font-bold">No Pic</span>
                            <?php endif; ?>
                        </div>
                        <!-- Info -->
                        <div class="overflow-hidden">
                            <h4 class="text-sm font-bold text-slate-800 truncate" title="<?php echo htmlspecialchars($item['nama_barang']); ?>">
                                <?php echo htmlspecialchars($item['nama_barang']); ?>
                            </h4>
                            <p class="text-xs text-slate-500 mt-1">Total Volume:</p>
                            <p class="text-sm font-extrabold text-blue-600"><?php echo $item['total_volume']; ?> Pcs</p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

        </div>
    </div>

    <!-- KOLOM KANAN: Grafik Bar Chart -->
    <div class="lg:col-span-3 bg-white border border-gray-200 rounded-lg shadow-sm p-6 flex flex-col justify-center h-[500px]">
        <?php if (empty($labels)): ?>
            <div class="flex flex-col items-center justify-center h-full text-gray-400">
                <svg class="w-16 h-16 mb-4 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
                <p>Belum ada data yang cukup untuk membuat grafik.</p>
                <p class="text-sm mt-1">Silakan lakukan proses "Pakai Barang" terlebih dahulu.</p>
            </div>
        <?php else: ?>
            <canvas id="barChart" class="w-full h-full"></canvas>
        <?php endif; ?>
    </div>

</div>

<!-- Script Inisialisasi Chart.js -->
<?php if (!empty($labels)): ?>
<script>
    // Mengambil data dari PHP ke format JavaScript
    const labels = <?php echo json_encode($labels); ?>;
    const dataVolume = <?php echo json_encode($data_volume); ?>;

    const ctx = document.getElementById('barChart').getContext('2d');
    
    const myChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Total Volume Penggunaan (Pcs)',
                data: dataVolume,
                backgroundColor: '#3b82f6', // Warna biru mirip dengan contoh gambar
                borderColor: '#2563eb',
                borderWidth: 1,
                borderRadius: 4, // Membuat ujung bar agak melengkung
                barPercentage: 0.6 // Mengatur ketebalan batang
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false, // Membiarkan grafik mengikuti tinggi div container
            plugins: {
                legend: {
                    display: false // Menyembunyikan legend atas karena hanya ada 1 dataset
                },
                tooltip: {
                    backgroundColor: 'rgba(15, 23, 42, 0.9)',
                    titleFont: { size: 14 },
                    bodyFont: { size: 14, weight: 'bold' },
                    padding: 12,
                    displayColors: false,
                    callbacks: {
                        label: function(context) {
                            return context.raw + ' Pcs Terpakai';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#f1f5f9' // Warna garis latar belakang
                    },
                    ticks: {
                        stepSize: 1, // Memaksa angka di sumbu Y bulat (1, 2, 3...)
                        font: { size: 12 }
                    }
                },
                x: {
                    grid: {
                        display: false // Menghilangkan garis vertikal di background
                    },
                    ticks: {
                        font: { size: 11 },
                        maxRotation: 45, // Memiringkan teks bawah agar tidak tabrakan
                        minRotation: 0
                    }
                }
            }
        }
    });
</script>
<?php endif; ?>

<?php require_once 'footer.php'; ?>