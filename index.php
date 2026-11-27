<?php
require_once 'config/session.php';
require_once 'config/koneksi.php';

wajib_sesi('auth/login.php');
wajib_akun_aktif($conn, 'auth/login.php');

$user_id   = sesi_user_id();
$user_role = sesi_role();
$user_nama = sesi_nama();

// Ambil daftar kategori dari database
$kategori_result = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori ASC");
$daftar_kategori = [];
while ($kat = $kategori_result->fetch_assoc()) {
    $daftar_kategori[] = $kat['nama_kategori'];
}

if ($user_role === 'admin') {
    $transaksi_query = "SELECT transaksi.*, users.nama AS nama_user FROM transaksi JOIN users ON transaksi.user_id = users.id ORDER BY tanggal DESC, id DESC";
    $transaksi_result = $conn->query($transaksi_query);
    
    $users_result = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
    $kategori_admin_result = $conn->query("SELECT * FROM kategori ORDER BY id ASC");
    $stats_transaksi = $conn->query("SELECT COUNT(*) as total_trx, SUM(nominal) as total_nominal FROM transaksi")->fetch_assoc();
    $stats_users = $conn->query("SELECT COUNT(*) as total_user FROM users WHERE role = 'klien'")->fetch_assoc();

    // Ambil pesan bantuan dari klien
    $pesan_result = $conn->query("SELECT * FROM pesan_bantuan ORDER BY created_at DESC");

    // Hitung statistik global pemasukan & pengeluaran untuk grafik admin
    $q_global = $conn->query("SELECT jenis, SUM(nominal) as total FROM transaksi GROUP BY jenis");
    $global_masuk = 0;
    $global_keluar = 0;
    while ($rg = $q_global->fetch_assoc()) {
        if ($rg['jenis'] === 'pemasukan') {
            $global_masuk = (float) $rg['total'];
        } else {
            $global_keluar = (float) $rg['total'];
        }
    }
    $global_saldo = $global_masuk - $global_keluar;

    // Hitung proporsi kategori global sistem
    $q_kat_global = $conn->query("SELECT kategori, SUM(nominal) as total FROM transaksi WHERE jenis = 'pengeluaran' GROUP BY kategori");
    $global_kategori_data = [];
    foreach ($daftar_kategori as $kat_name) {
        $global_kategori_data[$kat_name] = 0;
    }
    while ($rk = $q_kat_global->fetch_assoc()) {
        $nama_kat = $rk['kategori'];
        if (array_key_exists($nama_kat, $global_kategori_data)) {
            $global_kategori_data[$nama_kat] += (float) $rk['total'];
        } else {
            $global_kategori_data['Lainnya'] = ($global_kategori_data['Lainnya'] ?? 0) + (float) $rk['total'];
        }
    }

} else {
    // Ambil target anggaran user
    $stmt_user = $conn->prepare("SELECT target_anggaran FROM users WHERE id = ?");
    $stmt_user->bind_param("i", $user_id);
    $stmt_user->execute();
    $res_user = $stmt_user->get_result()->fetch_assoc();
    $target_anggaran = (float) ($res_user['target_anggaran'] ?? 0);
    $stmt_user->close();

    $start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
    $end_date   = isset($_GET['end_date']) ? $_GET['end_date'] : '';

    $query_sql = "SELECT * FROM transaksi WHERE user_id = ?";
    $params = [$user_id];
    $types = "i";

    if (!empty($start_date) && !empty($end_date)) {
        $query_sql .= " AND tanggal BETWEEN ? AND ?";
        $params[] = $start_date;
        $params[] = $end_date;
        $types .= "ss";
    }

    $query_sql .= " ORDER BY tanggal DESC, id DESC";

    $stmt = $conn->prepare($query_sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $transaksi_list = [];
    $total_masuk = 0;
    $total_keluar = 0;

    $kategori_data = [];
    foreach ($daftar_kategori as $kat_name) {
        $kategori_data[$kat_name] = 0;
    }
    $kategori_data['Lainnya'] = 0;

    while ($row = $result->fetch_assoc()) {
        $transaksi_list[] = $row;
        if ($row['jenis'] === 'pemasukan') {
            $total_masuk += $row['nominal'];
        } else {
            $total_keluar += $row['nominal'];
            if (array_key_exists($row['kategori'], $kategori_data)) {
                $kategori_data[$row['kategori']] += $row['nominal'];
            } else {
                $kategori_data['Lainnya'] += $row['nominal'];
            }
        }
    }
    $saldo = $total_masuk - $total_keluar;

    $persen_anggaran = ($target_anggaran > 0) ? ($total_keluar / $target_anggaran) * 100 : 0;
    if ($persen_anggaran > 100) $persen_anggaran = 100;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - <?= ucfirst($user_role); ?></title>
    <link rel="stylesheet" href="assets/style.css?v=2">
    <!-- Load Chart.js CDN -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
</head>
<body>

    <!-- NAVBAR UTAMA ATAS -->
    <nav class="navbar">
        <div class="navbar-brand">e-FINANCE</div>
        <div class="navbar-right">
            <span>📅 <?= date('d M Y'); ?></span>
            <span>👤 Halo, <strong><?= htmlspecialchars($user_nama); ?></strong> <span class="badge-role <?= $user_role; ?>"><?= strtoupper($user_role); ?></span></span>
            <a href="auth/logout.php" class="btn-logout">Logout</a>
        </div>
    </nav>

    <?php if ($user_role === 'admin'): ?>
        <div class="container">
            <div class="client-hero-banner" style="text-align: center; margin-bottom: 2rem;">
                <h2>SELAMAT DATANG DI ADMIN PANEL</h2>
                <p>Kelola data kategori, transaksi, dan pengguna sistem dengan terstruktur.</p>
            </div>

            <div class="summary-grid">
                <div class="card income">
                    <h4>Total Klien</h4>
                    <p><?= $stats_users['total_user']; ?> Orang</p>
                </div>
                <div class="card expense">
                    <h4>Total Transaksi</h4>
                    <p><?= $stats_transaksi['total_trx']; ?> Data</p>
                </div>
                <div class="card balance">
                    <h4>Akumulasi Nominal</h4>
                    <p>Rp <?= number_format($stats_transaksi['total_nominal'] ?? 0, 0, ',', '.'); ?></p>
                </div>
            </div>

            <!-- KOTAK MASUK PENGAJUAN / PESAN BANTUAN DARI KLIEN -->
            <div class="table-box" id="kotakPesan" style="border-top-color: #f39c12;">
                <div class="table-header">
                    <h3>📩 Kotak Masuk Pengajuan & Bantuan Klien</h3>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Nama Klien</th>
                            <th>Email</th>
                            <th>Pesan / Status</th>
                            <th>Aksi Admin</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($pesan_result->num_rows === 0): ?>
                            <tr><td colspan="5" style="text-align:center; color: #666;">Tidak ada pesan masuk dari klien.</td></tr>
                        <?php else: ?>
                            <?php while ($msg = $pesan_result->fetch_assoc()): ?>
                                <tr>
                                    <td style="font-size: 0.8rem;"><?= date('d M Y, H:i', strtotime($msg['created_at'])); ?></td>
                                    <td><strong><?= htmlspecialchars($msg['nama_klien']); ?></strong></td>
                                    <td><?= htmlspecialchars($msg['email_klien']); ?></td>
                                    <td>
                                        <?= nl2br(htmlspecialchars($msg['pesan'])); ?>
                                        <?php if (!empty($msg['balasan'])): ?>
                                            <div style="margin-top: 0.4rem; color: #00a65a; font-size: 0.8rem; font-weight: 600;">✓ Sudah dibalas</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="admin/balas_pesan.php?id=<?= $msg['id']; ?>" class="btn-filter" style="background: #f39c12; text-decoration: none; padding: 0.3rem 0.6rem; font-size: 0.75rem; display: inline-block;">💬 Balas</a>
                                        <a href="admin/hapus_pesan.php?id=<?= $msg['id']; ?>" class="btn-delete" onclick="return confirm('Hapus pesan ini?')" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;">Hapus</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- GRAFIK STATISTIK GLOBAL SISTEM (ADMIN) -->
            <div class="chart-container-grid">
                <div class="chart-box">
                    <h3>Grafik Global Pemasukan vs Pengeluaran Sistem</h3>
                    <div class="canvas-wrapper">
                        <canvas id="adminBarChart"></canvas>
                    </div>
                </div>
                <div class="chart-box">
                    <h3>Proporsi Pengeluaran Global per Kategori</h3>
                    <div class="canvas-wrapper">
                        <canvas id="adminDoughnutChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- SCRIPT CHART.JS ADMIN -->
            <script>
                const ctxAdminBar = document.getElementById('adminBarChart').getContext('2d');
                new Chart(ctxAdminBar, {
                    type: 'bar',
                    data: {
                        labels: ['Total Pemasukan', 'Total Pengeluaran', 'Akumulasi Saldo'],
                        datasets: [{
                            label: 'Nominal Global (Rp)',
                            data: [<?= $global_masuk; ?>, <?= $global_keluar; ?>, <?= $global_saldo; ?>],
                            backgroundColor: ['#00a65a', '#dd4b39', '#00c0ef'],
                            borderRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } }
                    }
                });

                const adminCatLabels = <?= json_encode(array_keys($global_kategori_data)); ?>;
                const adminCatValues = <?= json_encode(array_values($global_kategori_data)); ?>;

                const defaultColorsAdmin = ['#00c0ef', '#00a65a', '#f39c12', '#dd4b39', '#605ca8', '#39cccc'];
                let colIdx = 0;
                const adminBgColors = adminCatLabels.map(() => defaultColorsAdmin[colIdx++ % defaultColorsAdmin.length]);

                const ctxAdminDoughnut = document.getElementById('adminDoughnutChart').getContext('2d');
                new Chart(ctxAdminDoughnut, {
                    type: 'doughnut',
                    data: {
                        labels: adminCatLabels,
                        datasets: [{
                            data: adminCatValues,
                            backgroundColor: adminBgColors,
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
                        }
                    }
                });
            </script>

            <!-- MASTER KATEGORI TERPUSAT -->
            <div class="table-box" id="kelolaKategori">
                <div class="table-header">
                    <h3>Kelola Master Kategori Transaksi</h3>
                    <a href="admin/tambah_kategori.php" class="btn-filter" style="background: #00a65a; text-decoration: none; display: inline-block;">+ Tambah Kategori Baru</a>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th style="width: 80px;">ID</th>
                            <th>Nama Kategori</th>
                            <th style="width: 150px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($kategori_admin_result->num_rows === 0): ?>
                            <tr><td colspan="3" style="text-align:center;">Belum ada kategori tersedia.</td></tr>
                        <?php else: ?>
                            <?php while ($kat = $kategori_admin_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($kat['id']); ?></td>
                                    <td><strong><?= htmlspecialchars($kat['nama_kategori']); ?></strong></td>
                                    <td>
                                        <a href="admin/hapus_kategori.php?id=<?= $kat['id']; ?>" class="btn-delete" onclick="return confirm('Yakin ingin menghapus kategori ini?')">Hapus</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- MANAJEMEN, PENCARIAN & SUSPEND PENGGUNA SISTEM -->
            <div class="table-box">
                <div class="table-header">
                    <h3>Daftar Pengguna Sistem & Aktivitas</h3>
                    <input type="text" id="searchUser" placeholder="Cari nama atau email klien..." style="width: 260px; padding: 0.5rem 0.75rem; border: 1px solid #d2d6de; border-radius: 6px; font-size: 0.9rem;" onkeyup="filterTabelUser()">
                </div>
                <table id="tabelUser">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Lengkap</th>
                            <th>Email</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Status Akun</th>
                            <th>Bergabung</th>
                            <th>Aksi Admin</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($u = $users_result->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($u['id']); ?></td>
                                <td><strong><?= htmlspecialchars($u['nama']); ?></strong></td>
                                <td><?= htmlspecialchars($u['email']); ?></td>
                                <td><strong><?= htmlspecialchars($u['username'] ?? '-'); ?></strong></td>
                                <td><span class="badge <?= $u['role']; ?>"><?= ucfirst($u['role']); ?></span></td>
                                <td>
                                    <?php 
                                    $status_akun = $u['status'] ?? 'aktif';
                                    if ($status_akun === 'diblokir'): 
                                    ?>
                                        <span class="badge" style="background: #dd4b39; color: #fff;">Diblokir</span>
                                    <?php else: ?>
                                        <span class="badge" style="background: #00a65a; color: #fff;">Aktif</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('d M Y', strtotime($u['created_at'])); ?></td>
                                <td>
                                    <?php if ($u['role'] === 'klien'): ?>
                                        <a href="admin/detail_user.php?id=<?= $u['id']; ?>" class="btn-filter" style="background: #3c8dbc; text-decoration: none; padding: 0.3rem 0.6rem; font-size: 0.75rem; display: inline-block;">🔍 Detail</a>
                                        
                                        <?php if ($status_akun === 'diblokir'): ?>
                                            <a href="admin/toggle_status.php?id=<?= $u['id']; ?>" class="btn-filter" style="background: #00a65a; text-decoration: none; padding: 0.3rem 0.6rem; font-size: 0.75rem; display: inline-block;" onclick="return confirm('Aktifkan kembali akun ini?')">Aktifkan</a>
                                        <?php else: ?>
                                            <a href="admin/toggle_status.php?id=<?= $u['id']; ?>" class="btn-filter" style="background: #f39c12; text-decoration: none; padding: 0.3rem 0.6rem; font-size: 0.75rem; display: inline-block;" onclick="return confirm('Blokir/Suspend akun ini?')">Blokir</a>
                                        <?php endif; ?>

                                    <?php endif; ?>

                                    <?php if ($u['id'] != $user_id): ?>
                                        <a href="admin/hapus_user.php?id=<?= $u['id']; ?>" class="btn-delete" onclick="return confirm('Hapus pengguna ini beserta seluruh data transaksinya?')" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;">Hapus</a>
                                    <?php else: ?>
                                        <span style="color: #888; font-size: 0.75rem;">(Akun Anda)</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- KELOLA SELURUH TRANSAKSI PENGGUNA -->
            <div class="table-box">
                <div class="table-header">
                    <h3>Kelola Seluruh Transaksi Pengguna</h3>
                    <input type="text" id="searchInput" placeholder="Cari transaksi / user..." style="width: 260px; padding: 0.5rem 0.75rem; border: 1px solid #d2d6de; border-radius: 6px; font-size: 0.9rem;">
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Kategori</th>
                            <th>Jenis</th>
                            <th>Nominal</th>
                            <th>Aksi Admin</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($transaksi_result->num_rows === 0): ?>
                            <tr><td colspan="7" style="text-align:center;">Belum ada transaksi dalam sistem.</td></tr>
                        <?php else: ?>
                            <?php while ($t = $transaksi_result->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($t['nama_user']); ?></strong></td>
                                    <td><?= date('d M Y', strtotime($t['tanggal'])); ?></td>
                                    <td><?= htmlspecialchars($t['judul']); ?></td>
                                    <td><?= htmlspecialchars($t['kategori']); ?></td>
                                    <td><span class="badge <?= $t['jenis']; ?>"><?= ucfirst($t['jenis']); ?></span></td>
                                    <td>Rp <?= number_format($t['nominal'], 0, ',', '.'); ?></td>
                                    <td>
                                        <a href="transaksi/edit.php?id=<?= $t['id']; ?>" class="btn-edit">Edit</a>
                                        <a href="transaksi/hapus.php?id=<?= $t['id']; ?>" class="btn-delete" onclick="return confirm('Hapus transaksi ini?')">Hapus</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SCRIPT PENCARIAN LIVE USER -->
        <script>
            function filterTabelUser() {
                let input = document.getElementById('searchUser').value.toLowerCase();
                let table = document.getElementById('tabelUser');
                let tr = table.getElementsByTagName('tr');

                for (let i = 1; i < tr.length; i++) {
                    let tdNama = tr[i].getElementsByTagName('td')[1];
                    let tdEmail = tr[i].getElementsByTagName('td')[2];
                    if (tdNama || tdEmail) {
                        let textNama = tdNama.textContent || tdNama.innerText;
                        let textEmail = tdEmail.textContent || tdEmail.innerText;
                        if (textNama.toLowerCase().indexOf(input) > -1 || textEmail.toLowerCase().indexOf(input) > -1) {
                            tr[i].style.display = "";
                        } else {
                            tr[i].style.display = "none";
                        }
                    }
                }
            }
        </script>

    <?php else: ?>
        <!-- BANNER HERO KLIEN -->
        <div class="client-hero-banner" style="margin: 2rem 2rem 0 2rem; width: auto;">
            <div class="hero-content">
                <div class="hero-text">
                    <h2>Selamat Datang, <?= htmlspecialchars($user_nama); ?>!</h2>
                    <p>Pantau catatan keuangan dan anggaran bulananmu di sini.</p>
                </div>
                <div class="hero-action-area">
                    <div class="hero-coin-badge">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="money-icon"><rect x="2" y="6" width="20" height="12" rx="2"></rect><circle cx="12" cy="12" r="2"></circle><path d="M6 12h.01M18 12h.01"></path></svg>
                        <span>Budgeting</span>
                    </div>
                    <a href="auth/edit_target.php" class="btn-edit-saldo">Atur Target Anggaran</a>
                </div>
            </div>
        </div>

        <div class="container client-dashboard-content">
            <!-- Catat Transaksi (4 kolom) berdampingan dengan daftar transaksi (8 kolom) -->
            <div class="grid-12">
            <!-- Form Catat Transaksi Baru -->
            <div class="form-box col-4">
                <h3>Catat Transaksi Baru</h3>
                <p class="form-hint">Isi data di bawah, lalu klik Simpan. Catatan langsung muncul di daftar sebelah.</p>
                <form action="transaksi/tambah.php" method="POST" class="form-trx">
                    <div class="field">
                        <label for="trxJudul">Keterangan</label>
                        <input type="text" id="trxJudul" name="judul" placeholder="misal: Gaji bulanan" required>
                    </div>

                    <div class="field">
                        <label for="trxJenis">Jenis Transaksi</label>
                        <select name="jenis" id="trxJenis" class="select-jenis" required>
                            <option value="pengeluaran">Pengeluaran</option>
                            <option value="pemasukan">Pemasukan</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="trxKategori">Kategori</label>
                        <select name="kategori" id="trxKategori" required>
                            <?php foreach ($daftar_kategori as $kat): ?>
                                <option value="<?= htmlspecialchars($kat); ?>"><?= htmlspecialchars($kat); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="inputNominal">Nominal</label>
                        <div class="input-prefix">
                            <span>Rp</span>
                            <input type="text" name="nominal" id="inputNominal" placeholder="0" required onkeyup="formatRupiah(this)" inputmode="numeric" autocomplete="off">
                        </div>
                    </div>

                    <div class="field">
                        <label for="trxTanggal">Tanggal</label>
                        <input type="date" name="tanggal" id="trxTanggal" value="<?= date('Y-m-d'); ?>" required>
                    </div>

                    <button type="submit" class="btn-simpan-trx">Simpan Transaksi</button>
                </form>
            </div>
            <!-- Tabel Riwayat Transaksi & Filter Tanggal + Tombol Ekspor -->
            <div class="table-box col-8">
                <div class="table-header" style="flex-direction: column; align-items: stretch; gap: 1rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                        <h3>Riwayat Transaksi Pribadi</h3>
                        <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                            <a href="transaksi/ekspor_excel.php<?= (!empty($start_date) && !empty($end_date)) ? "?start_date=$start_date&end_date=$end_date" : ""; ?>" class="btn-filter" style="background: #00a65a; text-decoration: none; display: inline-block;">📥 Ekspor Excel</a>
                            <a href="transaksi/ekspor_pdf.php<?= (!empty($start_date) && !empty($end_date)) ? "?start_date=$start_date&end_date=$end_date" : ""; ?>" target="_blank" class="btn-filter" style="background: #dd4b39; text-decoration: none; display: inline-block;">🖨️ Cetak / PDF</a>
                            <input type="text" id="searchInput" placeholder="Cari transaksi..." style="width: 200px; padding: 0.5rem 0.75rem; border: 1px solid #d2d6de; border-radius: 6px; font-size: 0.9rem;">
                        </div>
                    </div>
                    
                    <form method="GET" class="filter-date-form">
                        <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                            <label style="font-size: 0.85rem; font-weight: 600; color: #333;">Dari:</label>
                            <input type="date" name="start_date" value="<?= htmlspecialchars($start_date); ?>" class="filter-input" required>
                            <label style="font-size: 0.85rem; font-weight: 600; color: #333;">Sampai:</label>
                            <input type="date" name="end_date" value="<?= htmlspecialchars($end_date); ?>" class="filter-input" required>
                            <button type="submit" class="btn-filter">Filter</button>
                            <?php if (!empty($start_date) || !empty($end_date)): ?>
                                <a href="index.php" class="btn-reset-filter">Reset</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <table id="tabelTransaksiTable">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Kategori</th>
                            <th>Jenis</th>
                            <th>Nominal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transaksi_list)): ?>
                            <tr><td colspan="6" style="text-align:center;">Tidak ada catatan transaksi pada rentang tanggal tersebut.</td></tr>
                        <?php else: ?>
                            <?php foreach ($transaksi_list as $t): ?>
                                <tr>
                                    <td><?= date('d M Y', strtotime($t['tanggal'])); ?></td>
                                    <td><?= htmlspecialchars($t['judul']); ?></td>
                                    <td><?= htmlspecialchars($t['kategori']); ?></td>
                                    <td>
                                        <span class="badge <?= $t['jenis']; ?>">
                                            <?= ucfirst($t['jenis']); ?>
                                        </span>
                                    </td>
                                    <td>Rp <?= number_format($t['nominal'], 0, ',', '.'); ?></td>
                                    <td>
                                        <a href="transaksi/edit_klien.php?id=<?= $t['id']; ?>" class="btn-edit">Edit</a>
                                        <a href="transaksi/hapus_klien.php?id=<?= $t['id']; ?>" class="btn-delete" onclick="return confirm('Yakin ingin menghapus transaksi ini?')">Hapus</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            </div>
            <!-- WIDGET TARGET ANGGARAN -->
            <div class="budget-card">
                <div class="budget-header">
                    <h3>Target Batas Pengeluaran</h3>
                    <span class="budget-nominal">Rp <?= number_format($total_keluar, 0, ',', '.'); ?> / <strong style="color: #3c8dbc;"><?= $target_anggaran > 0 ? 'Rp ' . number_format($target_anggaran, 0, ',', '.') : 'Belum diatur'; ?></strong></span>
                </div>
                <?php if ($target_anggaran > 0): ?>
                    <div class="progress-bar-container">
                        <div class="progress-bar-fill <?= $total_keluar > $target_anggaran ? 'danger' : ''; ?>" style="width: <?= $persen_anggaran; ?>%;"></div>
                    </div>
                    <p class="budget-status">
                        <?php if ($total_keluar > $target_anggaran): ?>
                            <span style="color: #dd4b39; font-weight: 700;">⚠️ Peringatan: Pengeluaran Anda telah melewati batas target anggaran bulanan!</span>
                        <?php else: ?>
                            <span style="color: #00a65a; font-weight: 600;">✅ Pengeluaran Anda masih dalam batas aman anggaran.</span>
                        <?php endif; ?>
                    </p>
                <?php else: ?>
                    <p style="font-size: 0.9rem; color: #666666; margin-top: 0.5rem;">Anda belum menetapkan batas maksimal pengeluaran. Klik tombol <strong>"Atur Target Anggaran"</strong> di atas.</p>
                <?php endif; ?>
            </div>

            <!-- Kartu Ringkasan Keuangan: pemasukan, pengeluaran, sisa saldo -->
            <div class="summary-grid">
                <div class="card income">
                    <h4>Total Pemasukan</h4>
                    <p>Rp <?= number_format($total_masuk, 0, ',', '.'); ?></p>
                </div>
                <div class="card expense">
                    <h4>Total Pengeluaran</h4>
                    <p>Rp <?= number_format($total_keluar, 0, ',', '.'); ?></p>
                </div>
                <div class="card balance">
                    <h4>Sisa Saldo</h4>
                    <p>Rp <?= number_format($saldo, 0, ',', '.'); ?></p>
                </div>
            </div>

            <!-- GRAFIK KEUANGAN (CHART.JS) -->
            <div class="chart-container-grid">
                <div class="chart-box">
                    <h3>Grafik Perbandingan Keuangan</h3>
                    <div class="canvas-wrapper">
                        <canvas id="barChart"></canvas>
                    </div>
                </div>
                <div class="chart-box">
                    <h3>Proporsi Pengeluaran per Kategori</h3>
                    <div class="canvas-wrapper">
                        <canvas id="doughnutChart"></canvas>
                    </div>
                </div>
            </div>



        </div>

        <!-- SCRIPT CHART.JS KLIEN -->
        <script>
            const ctxBar = document.getElementById('barChart').getContext('2d');
            new Chart(ctxBar, {
                type: 'bar',
                data: {
                    labels: ['Pemasukan', 'Pengeluaran', 'Saldo Akhir'],
                    datasets: [{
                        label: 'Nominal (Rp)',
                        data: [<?= $total_masuk; ?>, <?= $total_keluar; ?>, <?= $saldo; ?>],
                        backgroundColor: ['#00a65a', '#dd4b39', '#00c0ef'],
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } }
                }
            });

            // Data pengeluaran per kategori dari server
            const kategoriLabels = <?= json_encode(array_keys($kategori_data)); ?>;
            const kategoriValues = <?= json_encode(array_values($kategori_data)); ?>;

            // Warna khusus per kategori, disesuaikan dengan maknanya
            const warnaKategoriTetap = {
                'makanan & minuman': '#f39c12',  // oranye
                'transportasi': '#3498db',       // biru
                'tagihan': '#9b59b6',            // ungu
                'gaji / bonus': '#00a65a',       // hijau
                'uang saku': '#16a085',          // hijau tosca
                'belanja': '#e74c3c',            // merah
                'kesehatan': '#1abc9c',          // tosca muda
                'pendidikan': '#34495e',         // biru tua
                'hiburan': '#d81b60',            // magenta
                'investasi': '#2ecc71',          // hijau terang
                'tabungan': '#7f8c8d',           // abu kebiruan
                'lainnya': '#95a5a6'             // abu netral
            };

            // Cadangan untuk kategori baru: tetap unik, tidak menimpa warna terpakai
            const paletKategori = [
                '#dd4b39', '#00a65a', '#f39c12', '#00c0ef', '#605ca8',
                '#39cccc', '#001f3f', '#d81b60', '#8e44ad', '#16a085',
                '#c0392b', '#2c3e50'
            ];

            const warnaKategori = {};
            const warnaTerpakai = [];

            kategoriLabels.forEach((label, index) => {
                const kunci = label.trim().toLowerCase();
                let warna = warnaKategoriTetap[kunci];

                if (!warna) {
                    warna = paletKategori.find((kandidat) => warnaTerpakai.indexOf(kandidat) === -1)
                        || paletKategori[index % paletKategori.length];
                }

                warnaKategori[label] = warna;
                warnaTerpakai.push(warna);
            });

            // Semua kategori tampil di legenda, urut dari nominal terbesar
            let dataKategori = kategoriLabels
                .map((label, index) => ({ label: label, nilai: Number(kategoriValues[index]) || 0 }))
                .sort((a, b) => b.nilai - a.nilai);

            const totalKategori = dataKategori.reduce((total, item) => total + item.nilai, 0);
            const kosong = totalKategori <= 0;

            if (kosong) {
                dataKategori = [{ label: 'Belum ada pengeluaran', nilai: 1 }];
            }

            const labelKategori = dataKategori.map(item => item.label);
            const nilaiKategori = dataKategori.map(item => item.nilai);
            const warnaSlice = dataKategori.map(item => kosong ? '#e9edf2' : warnaKategori[item.label]);

            const persenKategori = (nilai) => totalKategori > 0 ? (nilai / totalKategori * 100) : 0;
            const rupiahKategori = (nilai) => 'Rp ' + Number(nilai).toLocaleString('id-ID');

            // Plugin kecil: tulis persentase di tengah tiap potongan
            const pluginPersenSlice = {
                id: 'persenSlice',
                afterDatasetsDraw(chart) {
                    if (kosong) return;

                    const ctx = chart.ctx;
                    const meta = chart.getDatasetMeta(0);
                    const dataset = chart.data.datasets[0];

                    ctx.save();
                    ctx.font = 'bold 12px "Segoe UI", Tahoma, sans-serif';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';

                    meta.data.forEach((arc, index) => {
                        const persen = totalKategori > 0 ? (dataset.data[index] / totalKategori * 100) : 0;
                        if (persen < 7) return;

                        const posisi = arc.tooltipPosition();
                        const hex = String(dataset.backgroundColor[index] || '#000000').replace('#', '');
                        const r = parseInt(hex.substr(0, 2), 16) || 0;
                        const g = parseInt(hex.substr(2, 2), 16) || 0;
                        const b = parseInt(hex.substr(4, 2), 16) || 0;
                        const terang = (0.299 * r + 0.587 * g + 0.114 * b) > 150;

                        ctx.fillStyle = terang ? '#2c3e50' : '#ffffff';
                        ctx.fillText(persen.toFixed(0) + '%', posisi.x, posisi.y);
                    });

                    ctx.restore();
                }
            };

            const ctxDoughnut = document.getElementById('doughnutChart').getContext('2d');
            new Chart(ctxDoughnut, {
                type: 'doughnut',
                data: {
                    labels: labelKategori,
                    datasets: [{
                        data: nilaiKategori,
                        backgroundColor: warnaSlice,
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '58%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 12,
                                font: { size: 11 },
                                generateLabels: (chart) => {
                                    const dataset = chart.data.datasets[0];
                                    return chart.data.labels.map((label, index) => ({
                                        text: label + (kosong ? '' : ' — ' + persenKategori(dataset.data[index]).toFixed(1) + '%'),
                                        fillStyle: dataset.backgroundColor[index],
                                        strokeStyle: dataset.backgroundColor[index],
                                        lineWidth: 0,
                                        index: index
                                    }));
                                }
                            }
                        },
                        tooltip: {
                            enabled: !kosong,
                            callbacks: {
                                label: (item) => ' ' + item.label + ': ' + rupiahKategori(item.parsed)
                                    + ' (' + persenKategori(item.parsed).toFixed(1) + '%)'
                            }
                        }
                    }
                },
                plugins: [pluginPersenSlice]
            });
        </script>
    <?php endif; ?>

    <script src="assets/script.js?v=2"></script>
</body>
</html>