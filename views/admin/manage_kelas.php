<?php
session_start();
require_once '../../config/database.php';

// Cek jika user adalah admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: /dashboard.php");
    exit();
}

// Ambil semua data mapel
$stmt_mapel = $pdo->query("SELECT * FROM mapel ORDER BY nama_mapel ASC");
$mapels = $stmt_mapel->fetchAll();

// Ambil semua data kelas dengan join ke tabel user dan mapel
$stmt_kelas = $pdo->query(
    "SELECT k.*, u.nama AS nama_guru, m.nama_mapel 
     FROM kelas k
     JOIN users u ON k.guru_id = u.id
     LEFT JOIN mapel m ON k.mapel_id = m.id
     ORDER BY k.id DESC"
);
$kelasList = $stmt_kelas->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Kelas & Mapel</title>
    <style>
        :root {
            --primary-color: #007bff;
            --primary-hover: #0056b3;
            --danger-color: #dc3545;
            --light-bg: #f8f9fa;
            --dark-text: #343a40;
            --border-color: #dee2e6;
            --shadow: 0 4px 8px rgba(0, 0, 0, 0.08);
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background-color: var(--light-bg);
            margin: 0;
        }

        .container {
            max-width: 1100px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 8px;
            box-shadow: var(--shadow);
        }

        h1,
        h2 {
            margin-top: 0;
        }

        .grid-container {
            display: grid;
            grid-template-columns: 1fr;
            gap: 2rem;
        }

        @media (min-width: 992px) {
            .grid-container {
                grid-template-columns: 1fr 2fr;
            }
        }

        .card {
            padding: 1.5rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
        }

        .btn {
            display: inline-block;
            padding: 8px 15px;
            text-decoration: none;
            border-radius: 5px;
            color: white;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background-color: var(--primary-color);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        th,
        td {
            padding: 12px;
            border: 1px solid var(--border-color);
            text-align: left;
        }

        th {
            background-color: var(--light-bg);
        }

        .form-group {
            margin-bottom: 1rem;
        }

        label {
            display: block;
            margin-bottom: 5px;
        }

        input[type="text"] {
            width: 100%;
            padding: 8px;
            box-sizing: border-box;
        }

        .alert {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1.5rem;
            background-color: #d4edda;
            color: #155724;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>Manajemen Kelas & Mata Pelajaran</h1>
        <a href="/dashboard.php">← Kembali ke Dashboard</a>

        <?php if (isset($_GET['status'])): ?>
            <div class="alert" style="margin-top: 1rem;">
                <?php
                if ($_GET['status'] == 'mapel_created') echo "Mata pelajaran baru berhasil ditambahkan.";
                if ($_GET['status'] == 'mapel_deleted') echo "Mata pelajaran berhasil dihapus.";
                if ($_GET['status'] == 'kelas_deleted') echo "Kelas beserta seluruh kontennya berhasil dihapus.";
                ?>
            </div>
        <?php endif; ?>

        <div class="grid-container" style="margin-top: 2rem;">
            <div class="card">
                <h2>Mata Pelajaran</h2>
                <form action="../../controllers/AdminController.php?action=create_mapel" method="POST">
                    <div class="form-group">
                        <label for="nama_mapel">Nama Mapel Baru</label>
                        <input type="text" id="nama_mapel" name="nama_mapel" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Tambah Mapel</button>
                </form>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Mapel</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mapels as $mapel): ?>
                            <tr>
                                <td><?php echo $mapel['id']; ?></td>
                                <td><?php echo htmlspecialchars($mapel['nama_mapel']); ?></td>
                                <td>
                                    <a href="edit_mapel.php?id=<?php echo $mapel['id']; ?>">Edit</a> |
                                    <a href="../../controllers/AdminController.php?action=delete_mapel&id=<?php echo $mapel['id']; ?>" onclick="return confirm('Yakin ingin hapus? Kelas yang menggunakan mapel ini akan dikosongkan.');" style="color:var(--danger-color);">Hapus</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="card">
                <h2>Daftar Semua Kelas</h2>
                <table>
                    <a href="create_kelas.php" class="btn btn-primary" style="margin-bottom: 1rem;">Buat Kelas Baru</a>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Kelas</th>
                            <th>Mapel</th>
                            <th>Guru</th>
                            <th>Kode</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kelasList as $kelas): ?>
                            <tr>
                                <td><?php echo $kelas['id']; ?></td>
                                <td><?php echo htmlspecialchars($kelas['nama_kelas']); ?></td>
                                <td><?php echo htmlspecialchars($kelas['nama_mapel'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($kelas['nama_guru']); ?></td>
                                <td><?php echo htmlspecialchars($kelas['kode_kelas']); ?></td>
                                <td>
                                    <a href="../kelas/show.php?id=<?php echo $kelas['id']; ?>">Lihat</a> |
                                    <a href="../../controllers/AdminController.php?action=delete_kelas&id=<?php echo $kelas['id']; ?>" onclick="return confirm('PERINGATAN: Menghapus kelas ini akan menghapus SEMUA materi, tugas, dan jawaban siswa di dalamnya secara permanen. Lanjutkan?');" style="color:var(--danger-color);">Hapus</a>
                                </td>



                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>

</html>