<?php
// File: models/User.php

// Fungsi untuk membuat user baru (digunakan saat registrasi)
function createUser($pdo, $nama, $email, $hashedPassword, $role) {
    try {
        $sql = "INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nama, $email, $hashedPassword, $role]);
        return true;
    } catch (PDOException $e) {
        // Mengembalikan pesan error jika gagal
        return $e->getMessage();
    }
}

// Fungsi untuk mengambil data user berdasarkan email (digunakan saat login)
function getUserByEmail($pdo, $email) {
    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email]);
    return $stmt->fetch();
}