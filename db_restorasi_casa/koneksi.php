<?php
$host = "localhost";
$username = "root";
$password = ""; // Kosongkan jika menggunakan XAMPP default
$database = "db_restorasi_casa";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Koneksi Database Gagal: " . mysqli_connect_error());
}
?>