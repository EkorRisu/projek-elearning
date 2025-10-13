<?php
session_start();
require_once '../config/database.php';

// Cek jika user adalah admin di awal untuk semua aksi di controller ini
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    die("Akses ditolak. Anda bukan admin.");
}

$action = $_GET['action'] ?? '';

// ==========================================================
// --- AKSI MANAJEMEN PENGGUNA ---
// ==========================================================

if ($action == 'create_user' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    if (empty($nama) || empty($email) || empty($password) || empty($role)) { die("Semua field wajib diisi."); }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nama, $email, $hashed_password, $role]);
        header("Location: ../views/admin/manage_users.php?status=create_success");
        exit();
    } catch (PDOException $e) {
        die("Gagal membuat user: " . $e->getMessage());
    }
}

if ($action == 'update_user' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_POST['user_id'] ?? 0;
    $nama = $_POST['nama'] ?? '';
    $email = $_POST['email'] ?? '';
    $role = $_POST['role'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($user_id) || empty($nama) || empty($email) || empty($role)) { die("Field nama, email, dan peran wajib diisi."); }

    try {
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET nama = ?, email = ?, role = ?, password = ? WHERE id = ?");
            $stmt->execute([$nama, $email, $role, $hashed_password, $user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET nama = ?, email = ?, role = ? WHERE id = ?");
            $stmt->execute([$nama, $email, $role, $user_id]);
        }
        header("Location: ../views/admin/manage_users.php?status=update_success");
        exit();
    } catch (PDOException $e) {
        die("Gagal mengupdate user: " . $e->getMessage());
    }
}

if ($action == 'delete_user' && isset($_GET['id'])) {
    $user_id_to_delete = $_GET['id'];
    if ($user_id_to_delete == $_SESSION['user_id']) { die("Anda tidak bisa menghapus akun Anda sendiri."); }

    try {
        $pdo->prepare("DELETE FROM kelas_siswa WHERE siswa_id = ?")->execute([$user_id_to_delete]);
        $pdo->prepare("DELETE FROM pengumpulan WHERE siswa_id = ?")->execute([$user_id_to_delete]);
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id_to_delete]);
        header("Location: ../views/admin/manage_users.php?status=delete_success");
        exit();
    } catch (PDOException $e) {
        die("Gagal menghapus user: " . $e->getMessage());
    }
}

// ==========================================================
// --- AKSI MANAJEMEN MATA PELAJARAN (MAPEL) ---
// ==========================================================

if ($action == 'create_mapel' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_mapel = $_POST['nama_mapel'] ?? '';
    if (!empty($nama_mapel)) {
        try {
            $pdo->prepare("INSERT INTO mapel (nama_mapel) VALUES (?)")->execute([$nama_mapel]);
            header("Location: ../views/admin/manage_kelas.php?status=mapel_created");
            exit();
        } catch (PDOException $e) { die("Gagal membuat mapel: " . $e->getMessage()); }
    }
}

if ($action == 'update_mapel' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $mapel_id = $_POST['mapel_id'] ?? 0;
    $nama_mapel = $_POST['nama_mapel'] ?? '';

    if (!empty($nama_mapel) && !empty($mapel_id)) {
        try {
            $pdo->prepare("UPDATE mapel SET nama_mapel = ? WHERE id = ?")->execute([$nama_mapel, $mapel_id]);
            header("Location: ../views/admin/manage_kelas.php?status=mapel_updated");
            exit();
        } catch (PDOException $e) { die("Gagal mengupdate mapel: " . $e->getMessage()); }
    }
}

if ($action == 'delete_mapel' && isset($_GET['id'])) {
    $mapel_id = $_GET['id'];
    try {
        $pdo->prepare("UPDATE kelas SET mapel_id = NULL WHERE mapel_id = ?")->execute([$mapel_id]);
        $pdo->prepare("DELETE FROM mapel WHERE id = ?")->execute([$mapel_id]);
        header("Location: ../views/admin/manage_kelas.php?status=mapel_deleted");
        exit();
    } catch (PDOException $e) { die("Gagal menghapus mapel: " . $e->getMessage()); }
}

// ==========================================================
// --- AKSI MANAJEMEN KELAS ---
// ==========================================================

if ($action == 'create_kelas' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_kelas = $_POST['nama_kelas'] ?? '';
    $guru_id = $_POST['guru_id'] ?? 0;
    $mapel_id = $_POST['mapel_id'] ?? 0;

    if (empty($nama_kelas) || empty($guru_id) || empty($mapel_id)) { die("Semua field wajib diisi."); }

    $kode_kelas = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 6);

    try {
        $stmt = $pdo->prepare("INSERT INTO kelas (nama_kelas, guru_id, mapel_id, kode_kelas) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nama_kelas, $guru_id, $mapel_id, $kode_kelas]);
        header("Location: ../views/admin/manage_kelas.php?status=kelas_created");
        exit();
    } catch (PDOException $e) { die("Gagal membuat kelas: " . $e->getMessage()); }
}

if ($action == 'delete_kelas' && isset($_GET['id'])) {
    $kelas_id = $_GET['id'];
    try {
        $stmt_tugas = $pdo->prepare("SELECT id FROM tugas WHERE kelas_id = ?");
        $stmt_tugas->execute([$kelas_id]);
        $tugas_ids = $stmt_tugas->fetchAll(PDO::FETCH_COLUMN);

        if ($tugas_ids) {
            $in_clause = implode(',', array_fill(0, count($tugas_ids), '?'));
            $pdo->prepare("DELETE FROM pengumpulan WHERE tugas_id IN ($in_clause)")->execute($tugas_ids);
        }

        $pdo->prepare("DELETE FROM tugas WHERE kelas_id = ?")->execute([$kelas_id]);
        $pdo->prepare("DELETE FROM materi WHERE kelas_id = ?")->execute([$kelas_id]);
        $pdo->prepare("DELETE FROM kelas_siswa WHERE kelas_id = ?")->execute([$kelas_id]);
        $pdo->prepare("DELETE FROM kelas WHERE id = ?")->execute([$kelas_id]);

        header("Location: ../views/admin/manage_kelas.php?status=kelas_deleted");
        exit();
    } catch (PDOException $e) { die("Gagal menghapus kelas: " . $e->getMessage()); }
}