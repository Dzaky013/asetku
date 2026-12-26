<?php
require 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: login.php");
    exit;
}

$id_user    = $_SESSION['id_pengguna'];
$nama_user  = $_SESSION['nama'];
$peran_user = $_SESSION['peran'];

$error = '';
$judul_lama = '';
$deskripsi_lama = '';
$format_lama = 'vektor';

$allowed_ext_map = [
    'vektor'  => ['svg', 'ai', 'eps', 'cdr', 'pdf'],
    'raster'  => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'psd'],
    'video'   => ['mp4', 'mov', 'webm', 'mkv', 'avi'],
    'dokumen' => ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'zip', 'rar'],
];

if (isset($_POST['unggah_aset'])) {
    $judul_lama     = trim($_POST['judul'] ?? '');
    $deskripsi_lama = trim($_POST['deskripsi'] ?? '');
    $format_lama    = strtolower(trim($_POST['format_file'] ?? ''));

    $judul       = mysqli_real_escape_string($conn, $judul_lama);
    $deskripsi   = mysqli_real_escape_string($conn, $deskripsi_lama);
    $format_file = mysqli_real_escape_string($conn, $format_lama);

    $folder_map = [
        'vektor'  => 'uploads/vektor/',
        'raster'  => 'uploads/raster/',
        'video'   => 'uploads/video/',
        'dokumen' => 'uploads/dokumen/',
    ];

    if (!isset($allowed_ext_map[$format_lama])) {
        $error = 'Kategori aset tidak valid.';
    } elseif (!isset($_FILES['file_karya']) || empty($_FILES['file_karya']['name'][0])) {
        $error = 'Pilih minimal satu file karya terlebih dahulu.';
    } else {
        $total_files = count($_FILES['file_karya']['name']);
        $allowed_exts = $allowed_ext_map[$format_lama];
        $file_tidak_valid = [];

        // Validasi semua ekstensi file sebelum memindahkan file apa pun
        for ($i = 0; $i < $total_files; $i++) {
            if ($_FILES['file_karya']['error'][$i] === UPLOAD_ERR_OK) {
                $nama_file_cek = basename($_FILES['file_karya']['name'][$i]);
                $ext_cek = strtolower(pathinfo($nama_file_cek, PATHINFO_EXTENSION));
                if (!in_array($ext_cek, $allowed_exts, true)) {
                    $file_tidak_valid[] = $nama_file_cek . ' (.' . ($ext_cek ?: 'tanpa ekstensi') . ')';
                }
            }
        }

        if (count($file_tidak_valid) > 0) {
            $daftar_format = implode(', ', array_map(fn($e) => '.' . $e, $allowed_exts));
            $error = 'File tidak sesuai dengan kategori ' . strtoupper($format_lama) . ': '
                   . implode(', ', $file_tidak_valid)
                   . '. Format yang diizinkan: ' . $daftar_format . '.';
        } else {
            $folder_tujuan = $folder_map[$format_lama];

            if (!is_dir($folder_tujuan)) {
                mkdir($folder_tujuan, 0777, true);
            }

            $uploaded_files = [];
            $ext_gambar = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];

            for ($i = 0; $i < $total_files; $i++) {
                if ($_FILES['file_karya']['error'][$i] === UPLOAD_ERR_OK) {
                    $nama_asli = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($_FILES['file_karya']['name'][$i]));
                    $nama_baru = time() . '_' . $i . '_' . rand(10, 99) . '_' . $nama_asli;
                    $path_file = $folder_tujuan . $nama_baru;

                    if (move_uploaded_file($_FILES['file_karya']['tmp_name'][$i], $path_file)) {
                        $ext = strtolower(pathinfo($path_file, PATHINFO_EXTENSION));
                        $uploaded_files[] = [
                            'path' => $path_file,
                            'ext'  => $ext,
                            'is_img' => in_array($ext, $ext_gambar)
                        ];
                    }
                }
            }

            if (count($uploaded_files) > 0) {
                $file_utama = $uploaded_files[0]['path'];
                $path_thumbnail = '';
                foreach ($uploaded_files as $uf) {
                    if ($uf['is_img']) {
                        $path_thumbnail = $uf['path'];
                        break;
                    }
                }

                $tanggal = date('Y-m-d');
                $id_aset_baru = 'AST-' . strtoupper(substr(uniqid(), -6));

                $cek_tipe = mysqli_query($conn, "SHOW COLUMNS FROM aset_digital LIKE 'id_aset'");
                $info_kolom = mysqli_fetch_assoc($cek_tipe);
                $is_auto_inc = ($info_kolom && strpos(strtolower($info_kolom['Extra'] ?? ''), 'auto_increment') !== false);

                if ($is_auto_inc) {
                    $sql = "INSERT INTO aset_digital (id_pengguna, judul, deskripsi, format_file, path_file, path_thumbnail, tanggal_unggah)
                            VALUES ('$id_user', '$judul', '$deskripsi', '$format_file', '$file_utama', '$path_thumbnail', '$tanggal')";
                } else {
                    $sql = "INSERT INTO aset_digital (id_aset, id_pengguna, judul, deskripsi, format_file, path_file, path_thumbnail, tanggal_unggah)
                            VALUES ('$id_aset_baru', '$id_user', '$judul', '$deskripsi', '$format_file', '$file_utama', '$path_thumbnail', '$tanggal')";
                }

                if (mysqli_query($conn, $sql)) {
                    $id_final = $is_auto_inc ? mysqli_insert_id($conn) : $id_aset_baru;
                    $id_final_safe = mysqli_real_escape_string($conn, (string)$id_final);

                    // Simpan semua file gambar ke tabel aset_gambar untuk carousel feed
                    $urutan = 0;
                    foreach ($uploaded_files as $uf) {
                        if ($uf['is_img']) {
                            $path_safe = mysqli_real_escape_string($conn, $uf['path']);
                            mysqli_query($conn, "INSERT INTO aset_gambar (id_aset, file_gambar, urutan) VALUES ('$id_final_safe', '$path_safe', $urutan)");
                            $urutan++;
                        }
                    }

                    header("Location: dashboard.php");
                    exit;
                } else {
                    $error = 'Gagal menyimpan data ke database: ' . mysqli_error($conn);
                }
            } else {
                $error = 'Gagal memindahkan file ke folder ' . $folder_tujuan;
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
    <title>Unggah Karya Baru - AsetKu</title>
    <link rel="icon" type="image/png" href="assets/logo_asetku.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' }
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
</head>
<body class="bg-[#F8FAFC] dark:bg-slate-900 text-[#0F172A] dark:text-slate-100 min-h-screen transition-colors duration-200 flex flex-col">

    <nav class="bg-white/90 dark:bg-slate-800/90 backdrop-blur border-b border-slate-200 dark:border-slate-700 sticky top-0 z-20 transition-colors">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-4">
            <a href="dashboard.php" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 dark:text-slate-300 hover:text-[#2563EB] dark:hover:text-blue-400 transition">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                Kembali ke Dashboard
            </a>

            <button onclick="toggleTheme()" id="themeBtn" class="px-3 py-1.5 rounded-full bg-slate-100 dark:bg-slate-700 hover:bg-[#2563EB] dark:hover:bg-blue-600 text-slate-700 dark:text-slate-100 hover:text-white border border-slate-200 dark:border-slate-600 text-xs font-semibold transition">
                Dark
            </button>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-8 w-full flex-1">
        <div class="mb-6">
            <h1 class="text-2xl sm:text-3xl font-bold text-[#0F172A] dark:text-white">Unggah Karya Baru</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Bagikan aset digital terbaik kamu ke galeri AsetKu. Kamu bisa memilih beberapa gambar sekaligus seperti feed Instagram.
            </p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-300 text-xs font-semibold px-4 py-3 rounded-xl mb-6">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div id="clientErrorBox" class="hidden bg-amber-50 dark:bg-amber-900/30 border border-amber-200 dark:border-amber-800 text-amber-700 dark:text-amber-300 text-xs font-semibold px-4 py-3 rounded-xl mb-6"></div>

        <form id="formUnggah" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6 items-start">
            <div class="lg:col-span-2 space-y-4 sm:space-y-5">
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-4 sm:p-6 shadow-sm">
                    <h2 class="text-base font-bold text-[#0F172A] dark:text-white mb-4">File Aset Utama</h2>

                    <div id="dropZone" class="border-2 border-dashed border-slate-300 dark:border-slate-600 rounded-2xl p-6 sm:p-10 text-center bg-slate-50/70 dark:bg-slate-900/50 hover:border-[#2563EB] dark:hover:border-blue-500 transition cursor-pointer">
                        <div class="w-12 h-12 rounded-full bg-blue-100 dark:bg-blue-900/50 text-[#2563EB] dark:text-blue-400 flex items-center justify-center mx-auto mb-3">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                            </svg>
                        </div>
                        <p class="text-sm font-bold text-[#0F172A] dark:text-white">Drag & Drop satu atau banyak file di sini</p>
                        <p id="formatHint" class="text-xs text-slate-500 dark:text-slate-400 mt-1">Format sesuai kategori Vektor: .svg, .ai, .eps, .cdr, .pdf</p>

                        <input type="file" id="fileKarya" name="file_karya[]" multiple required accept=".svg,.ai,.eps,.cdr,.pdf" class="hidden">
                        <button type="button" onclick="document.getElementById('fileKarya').click()" class="mt-4 px-5 py-2 rounded-full text-xs font-semibold bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:border-[#2563EB] transition">
                            Browse Files
                        </button>
                    </div>

                    <div id="filePreviewBox" class="hidden mt-4 p-4 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p id="fileNameLabel" class="text-sm font-bold text-[#0F172A] dark:text-white truncate"></p>
                                <p id="fileSizeLabel" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"></p>
                            </div>
                            <span class="text-xs font-bold text-[#2563EB] dark:text-blue-400 shrink-0">Siap</span>
                        </div>
                        <div id="previewGrid" class="grid grid-cols-3 sm:grid-cols-4 gap-2"></div>
                        <div class="w-full h-1.5 bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden">
                            <div class="h-full w-full bg-[#2563EB] rounded-full"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                <h2 class="text-base font-bold text-[#0F172A] dark:text-white">Detail Karya</h2>

                <div>
                    <label class="block text-xs font-semibold mb-1 text-slate-700 dark:text-slate-200">Judul Karya</label>
                    <input type="text" id="inputJudul" name="judul" value="<?= htmlspecialchars($judul_lama) ?>" required placeholder="Contoh: Sistem Ikon 3D" class="w-full bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-base sm:text-sm focus:outline-none focus:border-[#2563EB]">
                </div>

                <div>
                    <label class="block text-xs font-semibold mb-1 text-slate-700 dark:text-slate-200">Kategori / Format Aset</label>
                    <select id="formatFile" name="format_file" required class="w-full bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-base sm:text-sm focus:outline-none focus:border-[#2563EB]">
                        <option value="vektor" <?= $format_lama === 'vektor' ? 'selected' : '' ?>>Vektor (SVG / AI / EPS / CDR / PDF)</option>
                        <option value="raster" <?= $format_lama === 'raster' ? 'selected' : '' ?>>Raster (PNG / JPG / WEBP / GIF / PSD)</option>
                        <option value="video" <?= $format_lama === 'video' ? 'selected' : '' ?>>Video (MP4 / MOV / WEBM / MKV / AVI)</option>
                        <option value="dokumen" <?= $format_lama === 'dokumen' ? 'selected' : '' ?>>Dokumen (PDF / DOC / PPT / XLS / ZIP)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold mb-1 text-slate-700 dark:text-slate-200">Deskripsi <span class="text-slate-400 font-normal">(Opsional)</span></label>
                    <textarea id="inputDeskripsi" name="deskripsi" rows="4" placeholder="Jelaskan singkat tentang aset digital ini (boleh dikosongkan)..." class="w-full bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-base sm:text-sm focus:outline-none focus:border-[#2563EB]"><?= htmlspecialchars($deskripsi_lama) ?></textarea>
                </div>

                <button type="submit" name="unggah_aset" class="w-full bg-[#2563EB] hover:bg-blue-700 text-white py-3 rounded-full text-sm font-semibold transition">
                    Publikasikan Karya
                </button>
            </div>
        </form>
    </main>

    <script>
        const allowedExtMap = {
            vektor:  ['svg', 'ai', 'eps', 'cdr', 'pdf'],
            raster:  ['jpg', 'jpeg', 'png', 'webp', 'gif', 'psd'],
            video:   ['mp4', 'mov', 'webm', 'mkv', 'avi'],
            dokumen: ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'zip', 'rar']
        };

        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('fileKarya');
        const formatSelect = document.getElementById('formatFile');
        const formatHint = document.getElementById('formatHint');
        const clientErrorBox = document.getElementById('clientErrorBox');
        const dt = new DataTransfer();

        function getExt(filename) {
            const parts = filename.split('.');
            return parts.length > 1 ? parts.pop().toLowerCase() : '';
        }

        function showClientError(msg) {
            if (!msg) {
                clientErrorBox.classList.add('hidden');
                clientErrorBox.textContent = '';
                return;
            }
            clientErrorBox.textContent = msg;
            clientErrorBox.classList.remove('hidden');
        }

        function updateFormatRules() {
            const kat = formatSelect.value;
            const exts = allowedExtMap[kat] || [];
            fileInput.accept = exts.map(e => '.' + e).join(',');
            const labelKat = kat.charAt(0).toUpperCase() + kat.slice(1);
            formatHint.textContent = `Format sesuai kategori ${labelKat}: ${exts.map(e => '.' + e).join(', ')}`;

            // Keluarkan file yang tidak cocok jika user mengganti kategori
            const ditolak = [];
            const newDt = new DataTransfer();
            Array.from(dt.files).forEach(file => {
                if (exts.includes(getExt(file.name))) {
                    newDt.items.add(file);
                } else {
                    ditolak.push(file.name);
                }
            });

            if (ditolak.length > 0) {
                dt.items.clear();
                Array.from(newDt.files).forEach(file => dt.items.add(file));
                fileInput.files = dt.files;
                tampilkanInfoFile(dt.files);
                showClientError(`Kategori diubah ke ${labelKat}, file tidak sesuai otomatis dihapus: ${ditolak.join(', ')}`);
            } else {
                showClientError('');
            }
        }

        formatSelect.addEventListener('change', updateFormatRules);
        updateFormatRules();

        function tambahFiles(newFiles) {
            const kat = formatSelect.value;
            const exts = allowedExtMap[kat] || [];
            const labelKat = kat.charAt(0).toUpperCase() + kat.slice(1);
            const ditolak = [];

            for (const file of newFiles) {
                const ext = getExt(file.name);
                if (!exts.includes(ext)) {
                    ditolak.push(file.name);
                    continue;
                }

                const sudahAda = Array.from(dt.files).some(
                    f => f.name === file.name && f.size === file.size && f.lastModified === file.lastModified
                );
                if (!sudahAda) {
                    dt.items.add(file);
                }
            }

            fileInput.files = dt.files;
            tampilkanInfoFile(dt.files);

            if (ditolak.length > 0) {
                showClientError(`Ditolak! File berikut tidak cocok dengan kategori ${labelKat} (${exts.map(e => '.' + e).join(', ')}): ${ditolak.join(', ')}`);
            } else {
                showClientError('');
            }
        }

        function hapusFile(index) {
            const newDt = new DataTransfer();
            Array.from(dt.files).forEach((file, i) => {
                if (i !== index) newDt.items.add(file);
            });
            dt.items.clear();
            Array.from(newDt.files).forEach(file => dt.items.add(file));
            fileInput.files = dt.files;
            tampilkanInfoFile(dt.files);
        }

        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('border-[#2563EB]', 'bg-blue-50/40', 'dark:bg-blue-900/20');
        });

        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('border-[#2563EB]', 'bg-blue-50/40', 'dark:bg-blue-900/20');
        });

        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('border-[#2563EB]', 'bg-blue-50/40', 'dark:bg-blue-900/20');
            if (e.dataTransfer.files.length > 0) {
                tambahFiles(e.dataTransfer.files);
            }
        });

        fileInput.addEventListener('change', () => {
            if (fileInput.files.length > 0) {
                tambahFiles(fileInput.files);
            }
        });

        function tampilkanInfoFile(files) {
            const box = document.getElementById('filePreviewBox');
            const grid = document.getElementById('previewGrid');
            grid.innerHTML = '';

            if (files.length === 0) {
                box.classList.add('hidden');
                return;
            }

            let totalSize = 0;
            Array.from(files).forEach((f, idx) => {
                totalSize += f.size;

                const wrapper = document.createElement('div');
                wrapper.className = 'relative group';

                if (f.type.startsWith('image/')) {
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(f);
                    img.className = 'w-full h-20 object-cover rounded-lg border border-slate-200 dark:border-slate-700';
                    wrapper.appendChild(img);
                } else {
                    const badge = document.createElement('div');
                    badge.className = 'w-full h-20 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 flex items-center justify-center p-2 text-center text-[10px] font-semibold text-slate-500 break-all';
                    badge.textContent = f.name;
                    wrapper.appendChild(badge);
                }

                const btnHapus = document.createElement('button');
                btnHapus.type = 'button';
                btnHapus.innerHTML = '&times;';
                btnHapus.title = 'Hapus file ini';
                btnHapus.className = 'absolute top-1 right-1 w-5 h-5 rounded-full bg-red-600 hover:bg-red-700 text-white text-xs font-bold flex items-center justify-center shadow';
                btnHapus.onclick = () => hapusFile(idx);
                wrapper.appendChild(btnHapus);

                grid.appendChild(wrapper);
            });

            const sizeKB = (totalSize / 1024).toFixed(1);
            document.getElementById('fileNameLabel').textContent = files.length === 1 ? files[0].name : `${files.length} file dipilih`;
            document.getElementById('fileSizeLabel').textContent = `${sizeKB} KB total • Siap dipublikasikan`;
            box.classList.remove('hidden');
        }

        const themeBtn = document.getElementById('themeBtn');
        function updateThemeLabel() {
            themeBtn.textContent = document.documentElement.classList.contains('dark') ? 'Light' : 'Dark';
        }
        updateThemeLabel();

        function toggleTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            updateThemeLabel();
        }
    </script>

</body>
</html>