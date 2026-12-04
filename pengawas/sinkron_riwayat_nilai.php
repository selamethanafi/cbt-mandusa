<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once '../inc/config.php';
require_once '../inc/fungsi.php';
require_once '../inc/admin.php';

header('Content-Type: text/html; charset=utf-8');

// ==================================================
// AMBIL PARAMETER
// ==================================================

$id_siswa = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$tes_id   = isset($_GET['tes_id']) ? (int)$_GET['tes_id'] : 0;

if ($id_siswa <= 0) {
    exit('ID siswa tidak valid.');
}

$pesan = '';
$jenis_pesan = '';

// ==================================================
// AMBIL URL SERVER PUSAT
// ==================================================

$ta = mysqli_query($db, "
    SELECT konfigurasi_isi
    FROM cbt_konfigurasi
    WHERE konfigurasi_kode = 'ubk_pusat'
");

$da = mysqli_fetch_assoc($ta);
$ubk_pusat = trim($da['konfigurasi_isi'] ?? '');
$ta = $db->query( "SELECT * FROM `cbt_konfigurasi` WHERE `konfigurasi_kode` = 'app_key_server_cbt_lokal'");
$da = mysqli_fetch_assoc($ta);
$key = $da['konfigurasi_isi'];

// ==================================================
// DATA SISWA
// ==================================================

$stmt = $db->prepare("
    SELECT id_siswa, nama_siswa, kelas
    FROM siswa
    WHERE id_siswa = ?
    LIMIT 1
");

$stmt->bind_param("i", $id_siswa);
$stmt->execute();

$result = $stmt->get_result();
$siswa = $result->fetch_assoc();
$stmt->close();

if (!$siswa) {
    die("Data siswa tidak ditemukan.");
}

$kelas = $siswa['kelas'];

// ==================================================
// PROSES SINKRONISASI PER UJIAN
// ==================================================


if ($tes_id > 0) {

    // ==========================================
    // CEK NILAI DI SERVER RUANG
    // ==========================================

    $cek = $db->prepare("
        SELECT 1 FROM nilai
        WHERE id_siswa = ? AND id_ujian = ?
        LIMIT 1
    ");

    $cek->bind_param("ii", $id_siswa, $tes_id);
    $cek->execute();

    $nilai_lokal_ada = $cek->get_result()->num_rows > 0;
    $cek->close();

    // ==========================================
    // CEK RIWAYAT UJIAN DI SERVER RUANG
    // ==========================================

    $cek = $db->prepare("
        SELECT 1 FROM ujian
        WHERE id_siswa = ? AND id_ujian = ?
        LIMIT 1
    ");

    $cek->bind_param("ii", $id_siswa, $tes_id);
    $cek->execute();

    $ujian_lokal_ada = $cek->get_result()->num_rows > 0;
    $cek->close();

    // ==========================================
    // PERIKSA APAKAH KEDUANYA SUDAH ADA
    // ==========================================

    if ($nilai_lokal_ada && $ujian_lokal_ada) {

        $pesan = 'Nilai dan riwayat ujian sudah tersedia di server ruang.';
        $jenis_pesan = 'success';

    } elseif (empty($ubk_pusat)) {

        $pesan = 'Alamat server pusat belum dikonfigurasi.';
        $jenis_pesan = 'danger';

    } elseif (empty($key)) {

        $pesan = 'App key tidak tersedia.';
        $jenis_pesan = 'danger';

    } else {

        // ==========================================
        // REQUEST KE SERVER PUSAT
        // ==========================================

        $url = rtrim($ubk_pusat, '/') . '/tukardata/riwayat_nilai.php';

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'app_key'  => $key,
                'id_siswa' => $id_siswa,
                'id_ujian' => $tes_id
            ]),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/x-www-form-urlencoded',
                'Accept: application/json'
            ],
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => false
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($error) {

            $pesan = 'Koneksi ke server pusat gagal: ' . $error;
            $jenis_pesan = 'danger';

        } elseif ($httpCode != 200) {

            $pesan = 'Server pusat memberikan HTTP ' . $httpCode;
            $jenis_pesan = 'danger';

        } else {

            $data_api = json_decode($response, true);

            if (
                !$data_api ||
                ($data_api['status'] ?? '') !== 'berhasil'
            ) {

                $pesan = 'Respons server pusat tidak valid.';
                $jenis_pesan = 'danger';

            } else {

                $hasil_sinkron = [];
                $gagal_sinkron = [];

                // ==========================================
                // SINKRONISASI TABEL NILAI
                // ==========================================

                if ($nilai_lokal_ada) {

                    $hasil_sinkron[] = 'Nilai sudah tersedia.';

                } elseif (!empty($data_api['ada_nilai'])) {

                    $row = $data_api['data_nilai'];

                    if (
                        (int)$row['id_siswa'] !== $id_siswa ||
                        (int)$row['id_ujian'] !== $tes_id
                    ) {

                        $gagal_sinkron[] = 'Identitas data nilai tidak sesuai.';

                    } else {

                        $nilai = $row['nilai'];

                        $insert = $db->prepare("
                            INSERT IGNORE INTO nilai
                            (id_siswa, id_ujian, nilai)
                            VALUES (?, ?, ?)
                        ");

                        $insert->bind_param(
                            "iis",
                            $id_siswa,
                            $tes_id,
                            $nilai
                        );

                        if ($insert->execute()) {
                            $hasil_sinkron[] = 'Nilai berhasil disinkronkan.';
                        } else {
                            $gagal_sinkron[] = 'Gagal menyimpan nilai: ' . $insert->error;
                        }

                        $insert->close();
                    }

                } else {

                    $gagal_sinkron[] = 'Nilai tidak ditemukan di server pusat.';
                }

                // ==========================================
                // SINKRONISASI TABEL UJIAN
                // ==========================================

                if ($ujian_lokal_ada) {

                    $hasil_sinkron[] = 'Riwayat ujian sudah tersedia.';

                } elseif (!empty($data_api['ada_ujian'])) {

                    $row = $data_api['data_ujian'];

                    if (
                        (int)$row['id_siswa'] !== $id_siswa ||
                        (int)$row['id_ujian'] !== $tes_id
                    ) {

                        $gagal_sinkron[] = 'Identitas data riwayat ujian tidak sesuai.';

                    } else {

                        $mulai   = $row['mulai'];
                        $selesai = $row['selesai'];
                        $status  = $row['status'];

                        $insert = $db->prepare("
                            INSERT IGNORE INTO ujian
                            (id_siswa, id_ujian, mulai, selesai, status)
                            VALUES (?, ?, ?, ?, ?)
                        ");

                        $insert->bind_param(
                            "iisss",
                            $id_siswa,
                            $tes_id,
                            $mulai,
                            $selesai,
                            $status
                        );

                        if ($insert->execute()) {
                            $hasil_sinkron[] = 'Riwayat ujian berhasil disinkronkan.';
                        } else {
                            $gagal_sinkron[] = 'Gagal menyimpan riwayat ujian: ' . $insert->error;
                        }

                        $insert->close();
                    }

                } else {

                    $gagal_sinkron[] = 'Riwayat ujian tidak ditemukan di server pusat.';
                }

                // ==========================================
                // HASIL SINKRONISASI
                // ==========================================

                $pesan = implode(' ', $hasil_sinkron);

                if (!empty($gagal_sinkron)) {
                    $pesan .= ' ' . implode(' ', $gagal_sinkron);
                    $jenis_pesan = 'danger';
                } else {
                    $jenis_pesan = 'success';
                }
            }
        }
    }
}


// ==================================================
// AMBIL DAFTAR UJIAN SISWA
// ==================================================

$stmt = $db->prepare("
    SELECT DISTINCT
        ua.id_ujian,
        ua.nama_soal,
        ua.tanggal,
        MAX(n.id_ujian IS NOT NULL) AS sudah_ada
    FROM ujian_aktif ua
    LEFT JOIN (
        SELECT DISTINCT id_ujian
        FROM nilai
        WHERE id_siswa = ?
    ) n ON n.id_ujian = ua.id_ujian
    WHERE ua.kelas = ?
    GROUP BY ua.id_ujian, ua.nama_soal
    ORDER BY ua.tanggal ASC
");

$stmt->bind_param("is", $id_siswa, $kelas);
$stmt->execute();

$hasil = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sinkronisasi Riwayat Nilai</title>

    <link rel="stylesheet" href="../css/style.css">

    <style>
        .box-sinkron {
            max-width: 900px;
            margin: 25px auto;
            padding: 15px;
        }

        .info-siswa {
            background: #f8f9fa;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 20px;
        }

        .alert-success {
            color: #0f5132;
            background: #d1e7dd;
            border: 1px solid #badbcc;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        .alert-danger {
            margin-bottom: 15px;
        }

        .status {
            white-space: nowrap;
        }

        .judul {
            margin-top: 0;
        }

        @media(max-width: 600px) {
            .box-sinkron {
                padding: 10px;
            }

            .table {
                font-size: 12px;
            }
        }
    </style>
</head>

<body>

<div class="box-sinkron">

    <div class="card shadow-sm">

        <h2 class="judul">Sinkronisasi Riwayat Nilai</h2>

        <p>
            <a href="menu.php" class="btn btn-secondary">Menu</a>
        </p>

        <hr>

        <!-- DATA SISWA -->

        <div class="info-siswa">

            <strong>
                <?php echo htmlspecialchars($siswa['nama_siswa']); ?>
            </strong>

            <br>

            ID Siswa:
            <?php echo (int)$siswa['id_siswa']; ?>

            <br>

            Kelas:
            <?php echo htmlspecialchars($siswa['kelas']); ?>

            <br>
            <small>
                Server pusat:
                <?php echo htmlspecialchars($ubk_pusat ?: 'Belum dikonfigurasi'); ?>
            </small>

        </div>
        <?php
echo '<pre>';
echo "ID Siswa : " . $id_siswa . "\n";
echo "Nama     : " . $siswa['nama_siswa'] . "\n";
echo "Kelas    : " . $kelas . "\n";
echo "Jumlah ujian: " . $hasil->num_rows . "\n";
echo '</pre>';
?>
        <!-- PESAN HASIL -->

        <?php if ($pesan != ''): ?>

            <?php if ($jenis_pesan == 'success'): ?>

                <div class="alert-success">
                    <strong>Berhasil!</strong><br>
                    <?php echo htmlspecialchars($pesan); ?>
                </div>

            <?php else: ?>

                <div class="alert-danger">
                    <strong>Perhatian!</strong><br>
                    <?php echo htmlspecialchars($pesan); ?>
                </div>

            <?php endif; ?>

        <?php endif; ?>

        <!-- DAFTAR UJIAN -->

        <h3>Daftar Ujian Siswa</h3>

        <p>
            Pilih ujian yang riwayat nilainya ingin diambil dari server pusat.
        </p>

        <div class="table-responsive">

            <table class="table table-bordered table-striped align-middle">

                <thead>
                    <tr>
                        <th width="45">No</th>
                        <th>ID Ujian</th>
                        <th>Nama Ujian</th>
                        <th>Tanggal</th>                        
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php
                if ($hasil->num_rows == 0) {

    echo '<tr>
        <td colspan="5" class="text-center">
            Tidak ada data ujian.
        </td>
    </tr>';

} else {

    $no = 1;

    while ($row = $hasil->fetch_assoc()) {

        echo '<tr>';
        echo '<td>' . $no++ . '</td>';
        echo '<td>' . htmlspecialchars($row['id_ujian']) . '</td>';
       
        echo '<td>' . htmlspecialchars($row['nama_soal']) . '</td>';
        echo '<td>' . htmlspecialchars($row['tanggal']) . '</td>';
        if ($row['sudah_ada']) {
            echo '<td><span class="badge bg-success">Sudah ada</span></td>';
        } else {
            echo '<td><span class="badge bg-warning">Belum ada</span></td>';
        }

        echo '<td>
            <a href="?id=' . $id_siswa . '&tes_id=' . $row['id_ujian'] . '"
               class="btn btn-primary btn-sm">
               Sinkronkan
            </a>
        </td>';

        echo '</tr>';
    }
}
                ?>

                </tbody>

            </table>

        </div>

        <p class="mt-3">
            <small>
                Nilai yang sudah tersedia di server ruang tidak akan ditimpa.
            </small>
        </p>

    </div>

</div>

</body>
</html>

<?php
$stmt->close();
?>
