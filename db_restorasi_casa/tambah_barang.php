<?php
session_start();

// Proteksi halaman
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'koneksi.php';
require_once 'header.php';

$pesan_error = "";

// Proses penyimpanan saat form disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_barang = $_POST['id_barang'];
    $nama_barang_baru = mysqli_real_escape_string($conn, $_POST['nama_barang_baru']);
    $tgl_masuk = mysqli_real_escape_string($conn, $_POST['tgl_masuk']);
    $qty_masuk = (int)$_POST['qty_masuk'];
    $harga_beli = (int)$_POST['harga_beli'];

    // --- PROSES UPLOAD FOTO ---
    $foto_name = NULL;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $tmp_name = $_FILES['foto']['tmp_name'];
        $nama_file_asli = $_FILES['foto']['name'];
        $ext = strtolower(pathinfo($nama_file_asli, PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (in_array($ext, $allowed_ext)) {
            // Pastikan folder uploads/ ada, jika tidak, buat otomatis
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }
            // Buat nama file unik agar tidak bentrok
            $foto_name = time() . '_' . rand(100,999) . '.' . $ext;
            move_uploaded_file($tmp_name, 'uploads/' . $foto_name);
        }
    }

    // 1. Cek apakah user input nama barang baru atau pilih dari dropdown
    if (!empty($nama_barang_baru)) {
        // Jika ketik nama baru, masukkan ke tb_barang dulu beserta fotonya
        $foto_sql = $foto_name ? "'$foto_name'" : "NULL";
        $insert_master = "INSERT INTO tb_barang (nama_barang, foto) VALUES ('$nama_barang_baru', $foto_sql)";
        mysqli_query($conn, $insert_master);
        // Ambil ID dari barang yang baru saja dimasukkan
        $id_barang = mysqli_insert_id($conn);
    } else {
        // Jika memilih part lama, tapi mengupload foto baru (Update Foto)
        if ($foto_name && !empty($id_barang)) {
            mysqli_query($conn, "UPDATE tb_barang SET foto = '$foto_name' WHERE id_barang = '$id_barang'");
        }
    }

    // 2. Validasi ID Barang
    if (empty($id_barang) || $qty_masuk <= 0 || $harga_beli <= 0) {
        $pesan_error = "Harap lengkapi semua data dengan benar! Qty dan Harga harus lebih dari 0.";
    } else {
        // 3. Masukkan ke tb_barang_masuk (Sebagai Stok Masuk Baru)
        // INGAT: Saat baru masuk, QTY SISA disamakan dengan QTY MASUK
        $insert_stok = "INSERT INTO tb_barang_masuk (id_barang, tgl_masuk, qty_masuk, qty_sisa, harga_beli) 
                        VALUES ('$id_barang', '$tgl_masuk', '$qty_masuk', '$qty_masuk', '$harga_beli')";
        
        if (mysqli_query($conn, $insert_stok)) {
            $_SESSION['pesan_sukses'] = "Stok barang berhasil ditambahkan!";
            header("Location: index.php");
            exit();
        } else {
            $pesan_error = "Gagal menyimpan data: " . mysqli_error($conn);
        }
    }
}
?>

<div class="bg-white p-6 rounded-xl shadow-md border border-gray-200 max-w-3xl mx-auto mb-10">
    <div class="flex items-center justify-between mb-6 border-b pb-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Tambah Stok Persediaan Masuk</h2>
            <p class="text-sm text-gray-500 mt-1">Masukkan data pembelian / persediaan baru ke dalam gudang.</p>
        </div>
        <a href="index.php" class="text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 px-4 py-2 rounded-lg text-sm font-medium transition">
            &larr; Batal
        </a>
    </div>

    <?php if ($pesan_error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4 shadow-sm">
            <span class="block sm:inline"><?php echo $pesan_error; ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data" class="space-y-6">
        
        <div class="bg-blue-50 p-4 rounded-lg border border-blue-100 mb-4">
            <label class="block text-sm font-bold text-slate-700 mb-2">1. Pilih Barang / Helm</label>
            <p class="text-xs text-blue-600 mb-2">Pilih dari daftar yang sudah ada, <b>ATAU</b> ketik nama baru di bawah jika belum terdaftar.</p>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <select name="id_barang" class="block w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                    <option value="" selected>-- Pilih Barang yang Sudah Ada --</option>
                    <?php
                    $res_barang = mysqli_query($conn, "SELECT * FROM tb_barang ORDER BY nama_barang ASC");
                    while($b = mysqli_fetch_assoc($res_barang)) {
                        echo "<option value='{$b['id_barang']}'>{$b['nama_barang']}</option>";
                    }
                    ?>
                </select>

                <input type="text" name="nama_barang_baru" placeholder="ATAU Ketik Nama Helm/Part Baru..." class="block w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-2">Tanggal Masuk</label>
                <input type="date" name="tgl_masuk" value="<?php echo date('Y-m-d'); ?>" required class="block w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-slate-50">
            </div>
            
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-2">Qty (Jumlah) Masuk</label>
                <input type="number" name="qty_masuk" min="1" required placeholder="Contoh: 50" class="block w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-slate-50">
            </div>

            <div>
                <label class="block text-sm font-bold text-slate-700 mb-2">Harga Beli (Satuan)</label>
                <input type="number" name="harga_beli" min="1" required placeholder="Contoh: 25000" class="block w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-slate-50">
            </div>
        </div>

        <!-- UPLOAD FOTO SECTION -->
        <div class="bg-slate-50 p-4 rounded-lg border border-slate-200 mt-4">
            <label class="block text-sm font-bold text-slate-700 mb-2">Foto Barang / Part (Opsional)</label>
            <input type="file" name="foto" accept="image/png, image/jpeg, image/jpg, image/webp" class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
            <p class="text-xs text-slate-500 mt-2">Format yang didukung: JPG, PNG, WEBP.</p>
        </div>

        <div class="pt-4 border-t border-slate-200 mt-6">
            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg focus:outline-none focus:shadow-outline transition-colors shadow-md">
                Simpan Stok Baru
            </button>
        </div>
    </form>
</div>

<?php require_once 'footer.php'; ?>