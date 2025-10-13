<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'guru') {
    header("Location: /views/auth/login.php");
    exit();
}
$kelas_id = $_GET['kelas_id'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Materi Baru</title>
    <style>
        :root {
            --primary-color: #007bff; --primary-hover: #0056b3; --light-bg: #f8f9fa;
            --dark-text: #343a40; --border-color: #dee2e6; --shadow: 0 4px 8px rgba(0,0,0,0.08);
            --success-color: #28a745; --danger-color: #dc3545;
        }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background-color: var(--light-bg); margin: 0; color: var(--dark-text); display: flex; align-items: center; min-height: 100vh; }
        .container { max-width: 700px; width: 100%; margin: 2rem auto; padding: 2.5rem; background: white; border-radius: 8px; box-shadow: var(--shadow); box-sizing: border-box; }
        h2 { text-align: center; margin-top: 0; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1rem; }
        .form-group { margin-bottom: 1.5rem; }
        label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-control { width: 100%; padding: 0.75rem; border: 1px solid var(--border-color); border-radius: 5px; font-size: 1rem; box-sizing: border-box; transition: border-color 0.2s, box-shadow 0.2s; }
        .form-control:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25); outline: none; }
        textarea.form-control { min-height: 120px; resize: vertical; }
        .btn { width: 100%; padding: 12px; background-color: var(--primary-color); color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 1.1rem; font-weight: 500; transition: background-color 0.2s; }
        .btn:hover { background-color: var(--primary-hover); }
        .back-link { display: block; text-align: center; margin-top: 1.5rem; color: var(--secondary-text); text-decoration: none; }

        /* Style untuk Dropzone File */
        #drop-area {
            border: 2px dashed var(--border-color);
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            font-size: 1.1rem;
            color: var(--secondary-text);
            transition: border-color 0.3s, background-color 0.3s;
            cursor: pointer;
        }
        #drop-area.highlight {
            border-color: var(--primary-color);
            background-color: #f0f8ff;
        }
        #file-input { display: none; }
        #preview-container { margin-top: 1rem; text-align: center; }
        #preview-container img { max-width: 200px; max-height: 200px; border-radius: 5px; border: 1px solid var(--border-color); }
        #file-name { font-weight: 500; margin-top: 0.5rem; }

        /* Notifikasi Error */
        .alert { padding: 1rem; border-radius: 5px; margin-bottom: 1.5rem; border: 1px solid transparent; }
        .alert-danger { color: #721c24; background-color: #f8d7da; border-color: #f5c6cb; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Formulir Materi Baru</h2>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($_GET['error']); ?></div>
        <?php endif; ?>

        <form action="../../controllers/MateriController.php?action=create" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="kelas_id" value="<?php echo htmlspecialchars($kelas_id); ?>">

            <div class="form-group">
                <label for="judul">Judul Materi</label>
                <input type="text" id="judul" name="judul" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="deskripsi">Deskripsi Materi</label>
                <textarea id="deskripsi" name="deskripsi" class="form-control" placeholder="Jelaskan isi materi di sini... (opsional)"></textarea>
            </div>
            
            <div class="form-group">
                <label>Unggah File (Opsional)</label>
                <div id="drop-area">
                    <p>Seret & lepas file di sini, atau klik untuk memilih file</p>
                    <input type="file" id="file-input" name="file_materi">
                    <div id="preview-container"></div>
                    <p id="file-name"></p>
                </div>
            </div>
            
            <button type="submit" class="btn">Simpan Materi</button>
        </form>
        <a href="../kelas/show.php?id=<?php echo htmlspecialchars($kelas_id); ?>" class="back-link">Batal & Kembali</a>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const dropArea = document.getElementById('drop-area');
            const fileInput = document.getElementById('file-input');
            const previewContainer = document.getElementById('preview-container');
            const fileNameDisplay = document.getElementById('file-name');

            // Mencegah perilaku default browser
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                dropArea.addEventListener(eventName, preventDefaults, false);
            });

            function preventDefaults(e) {
                e.preventDefault();
                e.stopPropagation();
            }

            // Memberi highlight saat file diseret di atas area
            ['dragenter', 'dragover'].forEach(eventName => {
                dropArea.addEventListener(eventName, () => dropArea.classList.add('highlight'), false);
            });

            ['dragleave', 'drop'].forEach(eventName => {
                dropArea.addEventListener(eventName, () => dropArea.classList.remove('highlight'), false);
            });

            // Menangani file yang dijatuhkan
            dropArea.addEventListener('drop', handleDrop, false);

            // Menangani klik pada area
            dropArea.addEventListener('click', () => {
                fileInput.click();
            });

            // Menangani pemilihan file dari input
            fileInput.addEventListener('change', function() {
                handleFiles(this.files);
            });

            function handleDrop(e) {
                let dt = e.dataTransfer;
                let files = dt.files;
                handleFiles(files);
            }

            function handleFiles(files) {
                if (files.length > 0) {
                    fileInput.files = files; // Sinkronkan file ke input asli
                    const file = files[0];
                    fileNameDisplay.textContent = file.name;
                    
                    // Buat pratinjau jika file adalah gambar
                    if (file.type.startsWith('image/')) {
                        previewContainer.innerHTML = ''; // Kosongkan pratinjau sebelumnya
                        const img = document.createElement('img');
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            img.src = e.target.result;
                            previewContainer.appendChild(img);
                        }
                        reader.readAsDataURL(file);
                    } else {
                        previewContainer.innerHTML = '📄'; // Tampilkan ikon file
                    }
                }
            }
        });
    </script>
</body>
</html>