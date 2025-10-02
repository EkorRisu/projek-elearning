<?php
// File: config/database.php

// --- Pengaturan Database ---
$db_host = 'localhost';     // Biasanya 'localhost' jika menggunakan Laragon
$db_name = 'class';  // Nama database yang sudah Anda buat
$db_user = 'root';          // User default MySQL di Laragon
$db_pass = '';              // Password default MySQL di Laragon kosong

// --- Membuat Koneksi PDO ---
// PDO (PHP Data Objects) adalah cara yang lebih aman untuk terhubung ke database
// karena membantu mencegah serangan SQL Injection.
try {
    // Membuat objek koneksi baru
    $pdo = new PDO("mysql:host={$db_host};dbname={$db_name}", $db_user, $db_pass);

    // Mengatur mode error untuk menampilkan exception jika terjadi kesalahan
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // (Opsional) Mengatur fetch mode default agar hasil query selalu berupa array asosiatif
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Jika koneksi gagal, hentikan script dan tampilkan pesan error
    die("Koneksi ke database gagal: " . $e->getMessage());
}

// Variabel $pdo sekarang bisa digunakan di file lain untuk melakukan query.