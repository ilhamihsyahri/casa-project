<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'koneksi.php';

// Menangkap jenis laporan apa yang mau dicetak
$jenis = isset($_GET['jenis']) ? $_GET['jenis'] : 'persediaan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan - Casa Helmet</title>
    <style>
        /* CSS Khusus untuk Laporan Kertas/PDF */
        body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; color: #000; line-height: 1.5; }
        .kop-surat { text-align: center; border-bottom: 3px solid #000; padding-bottom: 15px; margin-bottom: 20px; }
        .kop-surat h1 { margin: 0; font-size: 24pt; font-family: Arial, sans-serif; }
        .kop-surat p { margin: 2px 0; font-size: 11pt; }
        .judul-laporan { text-align: center; font-weight: bold; font-size: 14pt; margin-bottom: 20px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; font-family: Arial, sans-serif; font-size: 10pt; }
        th, td { border: 1px solid #000; padding: 8px; }
        th { background-color: #f0f0f0; text-align: center; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .ttd { width: 300px; float: right; text-align: center; margin-top: 30px; }
        .ttd p { margin-bottom: 80px; }
        
        /* Pengaturan Kertas Print */
        @media print {
            @page { size: A4; margin: 2cm; }
            body { -webkit-print-color-adjust: exact; }
            .btn-print { display: none; } /* Sembunyikan tombol saat diprint */
        }
    </style>
</head>
<body onload="window.print()"> <!-- Script agar otomatis memunculkan pop-up print saat halaman dibuka -->

    <div class="kop-surat">
        <h1>CASA HELMET PEKANBARU</h1>
        <p><strong>Pusat Restorasi & Perawatan Helm Premium</strong></p>
        <p>Jl. Sudirman No. 123, Pekanbaru, Riau | Telp/WA: 0812-XXXX-XXXX</p>
    </div>

    <?php if ($jenis == 'persediaan'): ?>
        
        <div class="judul-laporan">LAPORAN TOTAL PERSEDIAAN BARANG (MIX METHOD)</div>
        <p><strong>Tanggal Cetak:</strong> <?php echo date('d F Y'); ?></p>
        <p><strong>Dicetak Oleh:</strong> <?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></p>

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Barang (Part)</th>
                    <th>Total Stok Tersedia</th>
                    <th>Harga Rata-Rata (HPP)</th>
                    <th>Total Nilai Aset</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Query yang sama persis dengan index.php
                $query_tabel = "SELECT b.nama_barang, 
                                COALESCE(SUM(bm.qty_masuk), 0) as total_qty_masuk,
                                COALESCE(SUM(bm.qty_masuk * bm.harga_beli), 0) as total_nilai_masuk,
                                (SELECT COALESCE(SUM(qty_keluar), 0) FROM tb_barang_keluar WHERE id_barang = b.id_barang) as total_qty_keluar
                                FROM tb_barang b LEFT JOIN tb_barang_masuk bm ON b.id_barang = bm.id_barang GROUP BY b.id_barang";
                $result = mysqli_query($conn, $query_tabel);
                $no = 1;
                $grand_total = 0;

                while ($row = mysqli_fetch_assoc($result)) {
                    $qty_sisa = $row['total_qty_masuk'] - $row['total_qty_keluar'];
                    $harga_rata_rata = ($row['total_qty_masuk'] > 0) ? ($row['total_nilai_masuk'] / $row['total_qty_masuk']) : 0;
                    $nilai_aset = $qty_sisa * $harga_rata_rata;
                    $grand_total += $nilai_aset;
                    
                    if ($qty_sisa > 0): // Hanya tampilkan yang stoknya ada di laporan
                ?>
                <tr>
                    <td class="text-center"><?php echo $no++; ?></td>
                    <td><?php echo $row['nama_barang']; ?></td>
                    <td class="text-center"><?php echo number_format($qty_sisa, 0, ',', '.'); ?> Pcs</td>
                    <td class="text-right">Rp <?php echo number_format($harga_rata_rata, 0, ',', '.'); ?></td>
                    <td class="text-right">Rp <?php echo number_format($nilai_aset, 0, ',', '.'); ?></td>
                </tr>
                <?php endif; } ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="4" class="text-right">GRAND TOTAL NILAI PERSEDIAAN :</th>
                    <th class="text-right">Rp <?php echo number_format($grand_total, 0, ',', '.'); ?></th>
                </tr>
            </tfoot>
        </table>

    <?php elseif ($jenis == 'riwayat'): ?>
        
        <div class="judul-laporan">LAPORAN RIWAYAT PENGGUNAAN BARANG KELUAR</div>
        <p><strong>Tanggal Cetak:</strong> <?php echo date('d F Y'); ?></p>

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal Keluar</th>
                    <th>Nama Barang (Part)</th>
                    <th>Qty Dipakai</th>
                    <th>Total Beban (HPP)</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $query = "SELECT k.*, b.nama_barang FROM tb_barang_keluar k JOIN tb_barang b ON k.id_barang = b.id_barang ORDER BY k.tgl_keluar ASC";
                $result = mysqli_query($conn, $query);
                $no = 1;
                $total_beban_semua = 0;

                while($row = mysqli_fetch_assoc($result)) {
                    $total_beban_semua += $row['total_hpp'];
                ?>
                <tr>
                    <td class="text-center"><?php echo $no++; ?></td>
                    <td class="text-center"><?php echo date('d/m/Y', strtotime($row['tgl_keluar'])); ?></td>
                    <td><?php echo $row['nama_barang']; ?></td>
                    <td class="text-center"><?php echo $row['qty_keluar']; ?> Pcs</td>
                    <td class="text-right">Rp <?php echo number_format($row['total_hpp'], 0, ',', '.'); ?></td>
                    <td><?php echo $row['keterangan']; ?></td>
                </tr>
                <?php } ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="4" class="text-right">TOTAL BIAYA PENGGUNAAN KESELURUHAN :</th>
                    <th colspan="2" class="text-left">Rp <?php echo number_format($total_beban_semua, 0, ',', '.'); ?></th>
                </tr>
            </tfoot>
        </table>

    <?php endif; ?>

    <!-- Bagian Tanda Tangan -->
    <div class="ttd">
        <p>Pekanbaru, <?php echo date('d F Y'); ?><br>Mengetahui,</p>
        <p><strong><u><?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></u></strong><br>Admin / Kepala Gudang</p>
    </div>

</body>
</html>