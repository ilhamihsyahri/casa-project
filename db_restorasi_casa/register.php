<?php
session_start();
require_once 'koneksi.php';

// Jika pengguna sudah login, langsung arahkan ke index
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    $konfirmasi_password = $_POST['konfirmasi_password'];

    // Validasi 1: Cek apakah password dan konfirmasi cocok
    if ($password !== $konfirmasi_password) {
        $error = "Password dan Konfirmasi Password tidak cocok!";
    } else {
        // Validasi 2: Cek apakah username sudah dipakai
        $cek_query = "SELECT * FROM tb_users WHERE username = '$username'";
        $cek_result = mysqli_query($conn, $cek_query);

        if (mysqli_num_rows($cek_result) > 0) {
            $error = "Username sudah terdaftar! Silakan gunakan username lain.";
        } else {
            // Enkripsi password dan simpan ke database
            $hashed_password = md5($password);
            $insert_query = "INSERT INTO tb_users (username, password, nama_lengkap) VALUES ('$username', '$hashed_password', '$nama_lengkap')";
            
            if (mysqli_query($conn, $insert_query)) {
                // Set notifikasi sukses dan kembalikan ke halaman login
                $_SESSION['register_success'] = "Akun berhasil dibuat! Silakan login.";
                header("Location: login.php");
                exit();
            } else {
                $error = "Terjadi kesalahan pada database saat mendaftar.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Restorasi Helm Casa</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 h-screen flex items-center justify-center font-sans">

    <div class="bg-white p-8 rounded-xl shadow-lg w-full max-w-md border border-slate-200">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-slate-800">Buat Akun Baru</h1>
            <p class="text-slate-500 text-sm mt-1">Daftar untuk mengakses sistem</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4 text-sm shadow-sm" role="alert">
                <span class="block sm:inline"><?php echo $error; ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-4">
                <label class="block text-slate-700 text-sm font-bold mb-2" for="nama_lengkap">
                    Nama Lengkap
                </label>
                <input class="shadow-sm appearance-none border border-slate-300 rounded w-full py-2 px-3 text-slate-700 leading-tight focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all bg-slate-50 focus:bg-white" id="nama_lengkap" name="nama_lengkap" type="text" placeholder="Masukkan nama lengkap" required>
            </div>
            
            <div class="mb-4">
                <label class="block text-slate-700 text-sm font-bold mb-2" for="username">
                    Username
                </label>
                <input class="shadow-sm appearance-none border border-slate-300 rounded w-full py-2 px-3 text-slate-700 leading-tight focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all bg-slate-50 focus:bg-white" id="username" name="username" type="text" placeholder="Buat username" required>
            </div>

            <div class="mb-4">
                <label class="block text-slate-700 text-sm font-bold mb-2" for="password">
                    Password
                </label>
                <input class="shadow-sm appearance-none border border-slate-300 rounded w-full py-2 px-3 text-slate-700 leading-tight focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all bg-slate-50 focus:bg-white" id="password" name="password" type="password" placeholder="Buat password" required minlength="6">
            </div>

            <div class="mb-6">
                <label class="block text-slate-700 text-sm font-bold mb-2" for="konfirmasi_password">
                    Konfirmasi Password
                </label>
                <input class="shadow-sm appearance-none border border-slate-300 rounded w-full py-2 px-3 text-slate-700 leading-tight focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all bg-slate-50 focus:bg-white" id="konfirmasi_password" name="konfirmasi_password" type="password" placeholder="Ulangi password" required minlength="6">
            </div>

            <div class="flex items-center justify-between mt-2">
                <button class="w-full bg-amber-500 hover:bg-amber-600 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline transition-colors shadow" type="submit">
                    Daftar Akun
                </button>
            </div>
        </form>

        <div class="mt-6 text-center border-t border-slate-200 pt-4">
            <p class="text-sm text-slate-600">Sudah punya akun? <a href="login.php" class="text-slate-800 hover:text-slate-900 font-bold transition-colors">Masuk di sini</a></p>
        </div>
    </div>

</body>
</html>