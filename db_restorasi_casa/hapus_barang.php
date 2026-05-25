<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id'])) {
    $id_barang = mysqli_real_escape_string($conn, $_GET['id']);
    
    // Opsional: Hapus file foto dari folder agar tidak menumpuk di memori
    $query_foto = mysqli_query($conn, "SELECT foto FROM tb_barang WHERE id_barang = '$id_barang'");
    if($row = mysqli_fetch_assoc($query_foto)) {
        if(!empty($row['foto']) && file_exists('uploads/' . $row['foto'])) {
            unlink('uploads/' . $row['foto']);
        }
    }

    // Eksekusi hapus master barang. 
    // Karena tabel tb_barang_masuk menggunakan FK ON DELETE CASCADE, stok akan otomatis terhapus
    $delete_query = "DELETE FROM tb_barang WHERE id_barang = '$id_barang'";
    
    if (mysqli_query($conn, $delete_query)) {
        $_SESSION['pesan_sukses'] = "Barang dan seluruh riwayat stoknya berhasil dihapus permanen!";
    } else {
        $_SESSION['pesan_sukses'] = "Gagal menghapus data: " . mysqli_error($conn);
    }
}

header("Location: index.php");
exit();
?>