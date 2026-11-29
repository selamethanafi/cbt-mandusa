<?php
require_once '../inc/config.php';
require_once '../inc/fungsi.php';
require_once '../inc/admin.php';

// Query data siswa yang memiliki absen
$query = "
    SELECT
        sa.nis,
        sa.tes_id,
        s.nama_siswa,
        ua.nama_soal
    FROM siswa_absen sa
    LEFT JOIN siswa s
        ON s.id_siswa = sa.nis
    LEFT JOIN ujian_aktif ua
    ON ua.kode_soal COLLATE utf8mb4_unicode_ci
    LIKE CONCAT('%', sa.tes_id) COLLATE utf8mb4_unicode_ci
    ORDER BY s.nama_siswa ASC
";

$q = $db->query($query);

if (!$q) {
    die('Query gagal: ' . $db->error);
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Siswa Absen</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="container-fluid">

    <p>
        <a class="btn btn-primary" href="menu.php">Menu</a>
    </p>

    <div class="card">
        <div class="card-body">

            <h5>Daftar Siswa Absen</h5>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-sm align-middle">

                    <thead class="table-light text-center">
                        <tr>
                            <th style="width:50px;">No</th>
                            <th>Nama Siswa</th>
                            <th>Tes ID</th>
                            <th>Nama Soal</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php
                    $no = 1;

                    while ($r = $q->fetch_assoc()) {
                    ?>
                        <tr>
                            <td class="text-center">
                                <?= $no++ ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($r['nama_siswa'] ?? '-') ?>
                            </td>

                            <td class="text-center">
                                <?= htmlspecialchars($r['tes_id']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($r['nama_soal'] ?? '-') ?>
                            </td>
                        </tr>
                    <?php
                    }

                    if ($no == 1) {
                    ?>
                        <tr>
                            <td colspan="4" class="text-center">
                                Tidak ada data siswa absen.
                            </td>
                        </tr>
                    <?php } ?>

                    </tbody>

                </table>
            </div>

        </div>
    </div>

</div>

</body>
</html>

