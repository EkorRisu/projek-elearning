<?php
session_start();
require_once '../../config/database.php';

// Cek jika user adalah admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: /dashboard.php");
    exit();
}

// Ambil data user dari session
$user_nama = $_SESSION['user_nama'];
$user_role = $_SESSION['user_role'];

// Logika untuk filter dan search
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

$sql = "SELECT * FROM users";
$where_clauses = [];
$params = [];

// Tambahkan filter peran jika dipilih
if (in_array($filter, ['admin', 'guru', 'siswa'])) {
    $where_clauses[] = "role = ?";
    $params[] = $filter;
}

// Tambahkan filter pencarian nama jika diisi
if (!empty($search)) {
    $where_clauses[] = "nama LIKE ?";
    $params[] = "%" . $search . "%";
}

// Gabungkan semua kondisi WHERE jika ada
if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}

$sql .= " ORDER BY role, nama";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna</title>
    <style>
        /* ========================================= */
        /* --- BLOK CSS LENGKAP --- */
        /* ========================================= */
        :root {
            --primary-color: #007bff;
            --primary-hover: #0056b3;
            --danger-color: #dc3545;
            --success-color: #28a745;
            --light-bg: #f8f9fa;
            --dark-text: #343a40;
            --secondary-text: #6c757d;
            --border-color: #dee2e6;
            --shadow: 0 4px 8px rgba(0, 0, 0, 0.08);
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background-color: var(--light-bg);
            margin: 0;
            color: var(--dark-text);
        }

        .navbar {
            background-color: var(--dark-text);
            color: white;
            padding: 1rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar a {
            color: white;
            text-decoration: none;
        }

        .navbar .brand {
            font-size: 1.5rem;
            font-weight: bold;
        }

        .container {
            max-width: 1100px;
            margin: 2rem auto;
            padding: 0 1.5rem;
        }

        .card {
            background: white;
            border-radius: 8px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .card-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .card-header h1 {
            margin: 0;
            font-size: 1.75rem;
        }

        .card-body {
            padding: 1.5rem;
        }

        .btn {
            display: inline-block;
            padding: 0.5rem 1rem;
            text-decoration: none;
            border-radius: 5px;
            color: white;
            border: none;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 500;
            transition: background-color 0.2s;
        }

        .btn-primary {
            background-color: var(--primary-color);
        }

        .btn-primary:hover {
            background-color: var(--primary-hover);
        }

        .btn-outline-danger {
            color: var(--danger-color);
            background: none;
            border: 1px solid var(--danger-color);
            padding: 5px 10px;
            font-size: 0.8rem;
        }

        .btn-outline-secondary {
            color: var(--secondary-text);
            background: none;
            border: 1px solid var(--border-color);
            padding: 5px 10px;
            font-size: 0.8rem;
        }

        .filter-controls {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .filter-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .filter-buttons .btn {
            background-color: #fff;
            color: var(--primary-color);
            border: 1px solid var(--border-color);
        }

        .filter-buttons .btn.active {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .search-form {
            display: flex;
            gap: 0.5rem;
            min-width: 300px;
        }

        .search-form input {
            flex-grow: 1;
            padding: 0.5rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 5px;
            font-size: 1rem;
        }

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            text-align: left;
            vertical-align: middle;
        }

        th {
            background-color: var(--light-bg);
            font-weight: 600;
            white-space: nowrap;
        }

        tbody tr:hover {
            background-color: var(--light-bg);
        }

        .actions {
            display: flex;
            gap: 0.5rem;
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
    <nav class="navbar">
        <a href="/dashboard.php" class="brand">Admin Dashboard</a>
        <div>
            <span>Halo, <?php echo htmlspecialchars($user_nama); ?></span>
        </div>
    </nav>

    <div class="container">
        <?php if (isset($_GET['status'])): ?>
            <div class="alert">
                <?php
                if ($_GET['status'] == 'create_success') echo "Pengguna baru berhasil ditambahkan.";
                if ($_GET['status'] == 'update_success') echo "Data pengguna berhasil diperbarui.";
                if ($_GET['status'] == 'delete_success') echo "Pengguna berhasil dihapus.";
                ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h1>Manajemen Pengguna</h1>
                <a href="create_user.php" class="btn btn-primary">Tambah Pengguna Baru</a>
            </div>
            <div class="card-body">
                <div class="filter-controls">
                    <div class="filter-buttons">
                        <a href="manage_users.php?filter=all&search=<?php echo urlencode($search); ?>" class="btn <?php if ($filter == 'all') echo 'active'; ?>">Semua</a>
                        <a href="manage_users.php?filter=admin&search=<?php echo urlencode($search); ?>" class="btn <?php if ($filter == 'admin') echo 'active'; ?>">Admin</a>
                        <a href="manage_users.php?filter=guru&search=<?php echo urlencode($search); ?>" class="btn <?php if ($filter == 'guru') echo 'active'; ?>">Guru</a>
                        <a href="manage_users.php?filter=siswa&search=<?php echo urlencode($search); ?>" class="btn <?php if ($filter == 'siswa') echo 'active'; ?>">Siswa</a>
                    </div>

                    <form action="manage_users.php" method="GET" class="search-form">
                        <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                        <input type="text" name="search" placeholder="Cari nama pengguna..." value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary">Cari</button>
                    </form>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama</th>
                                <th>Email</th>
                                <th>Peran</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center;">Tidak ada pengguna yang ditemukan.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo $user['id']; ?></td>
                                        <td><?php echo htmlspecialchars($user['nama']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo htmlspecialchars(ucfirst($user['role'])); ?></td>
                                        <td>
                                            <div class="actions">
                                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                    <a href="edit_user.php?id=<?php echo $user['id']; ?>" class="btn btn-outline-secondary">Edit</a>
                                                    <a href="../../controllers/AdminController.php?action=delete_user&id=<?php echo $user['id']; ?>"
                                                        onclick="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?');"
                                                        class="btn btn-outline-danger">Hapus</a>
                                                <?php else: ?>
                                                    <span></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>

</html>