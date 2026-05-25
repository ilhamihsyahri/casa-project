<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'koneksi.php';
require_once 'header.php';

$pesan_error = "";

// Mengambil ID Barang dari URL
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}
$id_barang = mysqli_real_escape_string($conn, $_GET['id']);

// Proses update saat form disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_barang = mysqli_real_escape_string($conn, $_POST['nama_barang']);

    // --- PROSES UPLOAD FOTO BARU ---
    $foto_query = ""; // String tambahan untuk query foto
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $tmp_name = $_FILES['foto']['tmp_name'];
        $nama_file_asli = $_FILES['foto']['name'];
        $ext = strtolower(pathinfo($nama_file_asli, PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (in_array($ext, $allowed_ext)) {
            if (!is_dir('uploads')) mkdir('uploads', 0777, true);
            
            $foto_name = time() . '_' . rand(100,999) . '.' . $ext;
            move_uploaded_file($tmp_name, 'uploads/' . $foto_name);
            
            $foto_query = ", foto = '$foto_name'"; // Jika upload berhasil, tambahkan update foto
        } else {
            $pesan_error = "Format foto tidak didukung. Gunakan JPG, PNG, atau WEBP.";
        }
    }

    if (empty($pesan_error)) {
        // Query Update Data Master Barang
        $update_query = "UPDATE tb_barang SET nama_barang = '$nama_barang' $foto_query WHERE id_barang = '$id_barang'";
        
        if (mysqli_query($conn, $update_query)) {
            $_SESSION['pesan_sukses'] = "Data barang berhasil diperbarui!";
            header("Location: index.php");
            exit();
        } else {
            $pesan_error = "Gagal memperbarui data: " . mysqli_error($conn);
        }
    }
}

// Menarik data lama
$query_old = "SELECT * FROM tb_barang WHERE id_barang = '$id_barang'";
$result_old = mysqli_query($conn, $query_old);
if (mysqli_num_rows($result_old) == 0) {
    echo "<div class='max-w-3xl mx-auto p-6'><div class='bg-red-100 text-red-700 p-4 rounded'>Data tidak ditemukan.</div></div>";
    require_once 'footer.php'; exit();
}
$data = mysqli_fetch_assoc($result_old);
?>

<div class="bg-white p-6 rounded-xl shadow-md border border-gray-200 max-w-xl mx-auto mb-10">
    <div class="flex items-center justify-between mb-6 border-b pb-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Edit Profil Barang</h2>
            <p class="text-sm text-gray-500 mt-1">Ubah nama dan foto master barang (berlaku untuk semua riwayat stok).</p>
        </div>
    </div>

    <?php if ($pesan_error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4 shadow-sm">
            <span class="block sm:inline"><?php echo $pesan_error; ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data" class="space-y-6">
        <div>
            <label class="block text-sm font-bold text-slate-700 mb-2">Nama Barang (Part)</label>
            <input type="text" name="nama_barang" value="<?php echo htmlspecialchars($data['nama_barang']); ?>" required class="block w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-slate-50 transition">
        </div>

        <div class="bg-slate-50 p-4 rounded-lg border border-slate-200 flex flex-col sm:flex-row items-center gap-6">
            <div class="shrink-0 text-center">
                <p class="text-xs font-semibold text-slate-500 mb-2">Foto Saat Ini</p>
                <?php if(!empty($data['foto'])): ?>
                    <img src="uploads/<?php echo $data['foto']; ?>" class="w-24 h-24 object-cover rounded-lg shadow-sm border border-slate-300" alt="Foto Part">
                <?php else: ?>
                    <div class="w-24 h-24 bg-slate-200 rounded-lg flex items-center justify-center text-xs font-medium text-slate-400 border border-slate-300">Belum Ada</div>
                <?php endif; ?>
            </div>
            
            <div class="flex-grow w-full">
                <label class="block text-sm font-bold text-slate-700 mb-2">Ganti Foto (Opsional)</label>
                <input type="file" name="foto" accept="image/png, image/jpeg, image/jpg, image/webp" class="block w-full text-sm text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer border border-slate-200 rounded-lg bg-white">
                <p class="text-xs text-slate-400 mt-2">Biarkan kosong jika tidak ingin mengganti foto. Disarankan rasio kotak (1:1).</p>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-200 mt-6 flex justify-end gap-3">
            <a href="index.php" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-2 px-6 rounded-lg transition-colors">Batal</a>
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-lg shadow-md transition-colors">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<?php require_once 'footer.php'; ?>