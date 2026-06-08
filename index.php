<?php

if (!file_exists(__DIR__ . '/sessions')) {
    mkdir(__DIR__ . '/sessions', 0777, true);
}
session_save_path(__DIR__ . '/sessions');
session_start();
include 'koneksi.php';

// --- 1. LOGIKA AKSES GURU (VIA POST DARI PROMPT JS) ---
if (isset($_POST['aksi_guru'])) {
    if (isset($_SESSION['is_guru'])) {
        unset($_SESSION['is_guru']); // Keluar mode guru
    } else {
        $password = $_POST['password_guru'];
        if ($password === "guru123") {
            $_SESSION['is_guru'] = true;
        } else {
            echo "<script>alert('Password Admin Salah!'); window.location='index.php';</script>";
            exit;
        }
    }
    header("Location: index.php");
    exit;
}

// --- 2. LOGIKA SIMPAN / UPDATE DATA ---
if (isset($_POST['simpan'])) {
    $id = $_POST['editId'];
    $tanggal = $_POST['tanggal'];
    $nama = $_POST['nama'];
    $kelas = $_POST['kelas'];
    $barang_pilihan = $_POST['barang'];
    $alasan = $_POST['alasan'];

    if ($id == "") {
        $query = "INSERT INTO barang (tanggal, nama, kelas, barang, alasan) VALUES ('$tanggal', '$nama', '$kelas', '$barang_pilihan', '$alasan')";
    } else {
        $query = "UPDATE barang SET tanggal='$tanggal', nama='$nama', kelas='$kelas', barang='$barang_pilihan', alasan='$alasan' WHERE id=$id";
    }
    
    mysqli_query($conn, $query);
    header("Location: index.php");
    exit;
}

// --- 3. LOGIKA AMBIL DATA UNTUK DIEDIT ---
$edit_data = ['id'=>'', 'tanggal'=>'', 'nama'=>'', 'kelas'=>'', 'barang'=>'', 'alasan'=>''];
if (isset($_GET['edit']) && !isset($_SESSION['is_guru'])) {
    $id_edit = $_GET['edit'];
    $ambil = mysqli_query($conn, "SELECT * FROM barang WHERE id=$id_edit");
    if (mysqli_num_rows($ambil) > 0) {
        $edit_data = mysqli_fetch_assoc($ambil);
    }
}

// --- 4. LOGIKA HAPUS DATA (GURU ONLY) ---
if (isset($_GET['hapus']) && isset($_SESSION['is_guru'])) {
    $id_hapus = $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM barang WHERE id=$id_hapus");
    header("Location: index.php");
    exit;
}

// --- 5. AMBIL DATA UNTUK TABEL ---
$tabel_data = mysqli_query($conn, "SELECT * FROM barang ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LobbyLog</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f6f9; }
        .navbar { background-color: #0d6efd; padding: 15px 0; }
        .navbar-brand { font-size: 24px; font-weight: bold; color: white !important; }
        .card { border-radius: 8px; border: 1px solid #e3e6f0; }
        .card-header { font-weight: bold; background-color: #fff; border-bottom: 1px solid #e3e6f0; }
        .table th { border-bottom: 2px solid #e3e6f0; color: #333; }
    </style>
</head>
<body>

    <nav class="navbar mb-5 shadow-sm">
        <div class="container">
            <span class="navbar-brand">LobbyLog</span>
        </div>
    </nav>

    <div class="container mb-5">
        <?php if(!isset($_SESSION['is_guru'])): ?>
            
            <div class="row g-4">
                
                <div class="col-lg-4">
                    <div class="card shadow-sm">
                        <div class="card-header py-3">
                            <i class=" text-primary me-2"></i>
                            <?= $edit_data['id'] != '' ? 'Form Edit Data' : 'Form Pengambilan' ?>
                        </div>
                        <div class="card-body">
                            <form action="index.php" method="POST">
                                <input type="hidden" name="editId" value="<?= $edit_data['id'] ?>">
                                
                                <div class="mb-3">
                                    <label class="form-label text-secondary small fw-semibold">Tanggal</label>
                                    <input type="date" class="form-control" name="tanggal" value="<?= $edit_data['tanggal'] ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-secondary small fw-semibold">Nama</label>
                                    <input type="text" class="form-control" name="nama" autocomplete="off" placeholder="Masukkan Nama" value="<?= $edit_data['nama'] ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-secondary small fw-semibold">Kelas</label>
                                    <select class="form-select" name="kelas" required>
                                        <option value="" disabled <?= $edit_data['kelas'] == '' ? 'selected' : '' ?>>Pilih Kelas</option>
                                        <?php
                                        $daftar_kelas = ["X PPLG 1", "X PPLG 2", "XI PPLG 1", "XI PPLG 2", "X TJKT 1", "XI TJKT 1"];
                                        foreach($daftar_kelas as $kls) {
                                            $selected = ($edit_data['kelas'] == $kls) ? 'selected' : '';
                                            echo "<option value='$kls' $selected>$kls</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-secondary small fw-semibold">Barang</label>
                                    <select class="form-select" name="barang" required>
                                        <option value="" disabled <?= $edit_data['barang'] == '' ? 'selected' : '' ?>>Pilih Barang</option>
                                        <option value="Spidol" <?= $edit_data['barang'] == 'Spidol' ? 'selected' : '' ?>>Spidol</option>
                                        <option value="Penghapus" <?= $edit_data['barang'] == 'Penghapus' ? 'selected' : '' ?>>Penghapus</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-secondary small fw-semibold">Alasan</label>
                                    <input type="text" class="form-control" name="alasan" autocomplete="off" placeholder="Berikan Alasan" value="<?= $edit_data['alasan'] ?>" required>
                                </div>
                                
                                <button type="submit" name="simpan" class="btn btn-primary w-100 fw-semibold">
                                    <?= $edit_data['id'] != '' ? 'Update Data' : 'Simpan Data' ?>
                                </button>
                                
                                <?php if($edit_data['id'] != ''): ?>
                                    <a href="index.php" class="btn btn-secondary w-100 mt-2">Batal Edit</a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>

                    <div class="text-center mt-4">
                        <button type="button" onclick="mintaPassword()" class="btn btn-outline-primary btn-sm px-4">Akses Guru</button>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="card shadow-sm">
                        <div class="card-header py-3">
                            <i class=" text-primary me-2"></i>Riwayat Pengambilan
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Nama</th>
                                        <th>Kelas</th>
                                        <th>Barang</th>
                                        <th>Alasan</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(mysqli_num_rows($tabel_data) == 0): ?>
                                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data.</td></tr>
                                    <?php else: ?>
                                        <?php while($row = mysqli_fetch_assoc($tabel_data)): ?>
                                        <tr>
                                            <td><?= $row['tanggal'] ?></td>
                                            <td><?= $row['nama'] ?></td>
                                            <td><?= $row['kelas'] ?></td>
                                            <td><?= $row['barang'] ?></td>
                                            <td><?= $row['alasan'] ?></td>
                                            <td>
                                                <a href="index.php?edit=<?= $row['id'] ?>" class="btn btn-sm btn-warning fw-semibold px-3 text-dark">Edit</a>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>

        <?php else: ?>
            
            <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white py-3 fw-bold border-bottom">
                        <i class="text-danger me-2"></i>Riwayat Pengambilan
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Tanggal</th><th>Nama</th><th>Kelas</th><th>Barang</th><th>Alasan</th><th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = mysqli_fetch_assoc($tabel_data)): ?>
                                <tr>
                                    <td><?= $row['tanggal'] ?></td>
                                    <td><?= $row['nama'] ?></td>
                                    <td><?= $row['kelas'] ?></td>
                                    <td><?= $row['barang'] ?></td>
                                    <td><?= $row['alasan'] ?></td>
                                    <td>
                                        <a href="index.php?hapus=<?= $row['id'] ?>" onclick="return konfirmasiHapus('<?= $row['nama'] ?>')" class="btn btn-sm btn-danger fw-semibold px-3">Hapus</a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="text-center">
                    <form action="index.php" method="POST">
                        <button type="submit" name="aksi_guru" class="btn btn-outline-danger px-5">Keluar Akses Guru</button>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // 1. Fungsi memunculkan input password dari atas (Prompt Browser)
        function mintaPassword() {
            let password = prompt("Masukkan Password Admin:");
            
            if (password !== null) { 
                if (password.trim() === "") {
                    alert("Password tidak boleh kosong!");
                    return;
                }
                
                // Membuat form bayangan secara otomatis untuk dikirimkan ke PHP via POST
                let form = document.createElement('form');
                form.method = 'POST';
                form.action = 'index.php';
                
                let inputAksi = document.createElement('input');
                inputAksi.type = 'hidden';
                inputAksi.name = 'aksi_guru';
                inputAksi.value = '1';
                form.appendChild(inputAksi);
                
                let inputPw = document.createElement('input');
                inputPw.type = 'hidden';
                inputPw.name = 'password_guru';
                inputPw.value = password;
                form.appendChild(inputPw);
                
                document.body.appendChild(form);
                form.submit();
            }
        }

        // 2. Fungsi konfirmasi hapus dari atas (Confirm Browser)
        function konfirmasiHapus(namaSiswa) {
            return confirm("Apakah Anda yakin ingin menghapus data pengambilan milik " + namaSiswa + "?");
        }
    </script>

</body>
</html>