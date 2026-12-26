<?php
// Informasi database
$host = "localhost";
$username = "root";
$password = "";
$database = "borrow_it";

// Menghubungkan PHP ke MySQL
$conn = mysqli_connect($host, $username, $password, $database);

// Memeriksa koneksi
if (!$conn) {
    die("Koneksi Gagal: " . mysqli_connect_error());
}
