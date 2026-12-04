<?php
require_once '../inc/config.php';
require_once '../inc/fungsi.php';
require_once '../inc/admin.php';

// ==========================================
// KONFIGURASI
// ==========================================
$urlApi = $sianis.'/cbt/jadwal';

$tokenApi = $key;

$thnajaran = '2026/2027';
$semester = '1';
$jenis = 'PAS';

// ==========================================
// UNDUH JADWAL DARI SIMAMAD
// ==========================================

$parameter = http_build_query([
    'jenis' => $jenis,
    'thnajaran' => $thnajaran,
    'semester' => $semester
]);

$ch = curl_init($urlApi . '?' . $parameter);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'X-API-TOKEN: ' . $tokenApi
    ],
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 60,
    CURLOPT_SSL_VERIFYPEER => true
]);

$response = curl_exec($ch);
$error = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

// ==========================================
// PERIKSA RESPONS API
// ==========================================

if ($error || $httpCode != 200) {
    die('Gagal mengunduh jadwal SIMAMAD: ' .
        htmlspecialchars($error ?: 'HTTP ' . $httpCode));
}

$api = json_decode($response, true);

if (!is_array($api) || !($api['status'] ?? false)) {
    die('Respons API SIMAMAD tidak valid.');
}

if (!isset($api['data']) || !is_array($api['data'])) {
    die('Data jadwal tidak ditemukan.');
}

// ==========================================
// PROSES SINKRONISASI
// ==========================================

$total = count($api['data']);
$berhasil = 0;
$gagal = 0;
$hasil = [];

foreach ($api['data'] as $row) {

    $kode_soal = trim($row['kode_soal'] ?? '');
    $mapel     = $row['mapel'] ?? '-';
    $kelas     = $row['kelas'] ?? '-';
    $tanggal   = $row['tanggal'] ?? '';
    $jenisTes  = $row['jenis'] ?? '-';

    // Validasi data
    if ($kode_soal === '' || $tanggal === '') {

        $status = false;
        $pesan = 'Kode soal atau tanggal kosong';

    } else {

        // Validasi format DATETIME
        $tgl = DateTime::createFromFormat(
            '!Y-m-d H:i:s',
            $tanggal
        );

        if (!$tgl || $tgl->format('Y-m-d H:i:s') !== $tanggal) {

            $status = false;
            $pesan = 'Format tanggal tidak valid';

        } else {

            // Cek kode soal di CBT
            $stmt = $db->prepare(
                "SELECT COUNT(*) AS jumlah
                 FROM ujian_aktif
                 WHERE kode_soal = ?"
            );

            $stmt->bind_param('s', $kode_soal);
            $stmt->execute();

            $cek = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($cek['jumlah'] == 0) {

                $status = false;
                $pesan = 'Kode soal tidak ditemukan di CBT';

            } else {

                // Update tanggal ujian
                $stmt = $db->prepare(
                    "UPDATE ujian_aktif
                     SET tanggal = ?
                     WHERE kode_soal = ?"
                );

                $stmt->bind_param(
                    'ss',
                    $tanggal,
                    $kode_soal
                );

                if ($stmt->execute()) {
                    $status = true;
                    $pesan = 'Berhasil';
                } else {
                    $status = false;
                    $pesan = $stmt->error;
                }

                $stmt->close();
            }
        }
    }

    if ($status) {
        $berhasil++;
    } else {
        $gagal++;
    }

    $hasil[] = [
        'jenis' => $jenisTes,
        'kode_soal' => $kode_soal,
        'mapel' => $mapel,
        'kelas' => $kelas,
        'tanggal' => $tanggal,
        'status' => $status,
        'pesan' => $pesan
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Unduh Jadwal CBT</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-4">

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <h4>Unduh Jadwal dari SIMAMAD</h4>
            <div class="text-muted mb-3">
                Tahun Ajaran <?= htmlspecialchars($thnajaran) ?>
                | Semester <?= htmlspecialchars($semester) ?>
            </div>

            <hr>

            <div class="row g-3 mb-4">

                <div class="col-md-4">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            Total Jadwal
                            <h2><?= $total ?></h2>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            Berhasil
                            <h2><?= $berhasil ?></h2>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            Gagal
                            <h2><?= $gagal ?></h2>
                        </div>
                    </div>
                </div>

            </div>

            <?php if ($gagal > 0): ?>

                <div class="alert alert-danger">
                    <strong>Perhatian!</strong>
                    Ada <?= $gagal ?> jadwal yang gagal disinkronkan.
                </div>

                <h5 class="text-danger mb-3">
                    Rincian Jadwal Gagal
                </h5>

                <div class="table-responsive">

                    <table class="table table-bordered table-striped table-sm">

                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>Jenis</th>
                                <th>Mapel</th>
                                <th>Kelas</th>
                                <th>Kode Soal</th>
                                <th>Tanggal</th>
                                <th>Pesan</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php $no = 1; ?>

                        <?php foreach ($hasil as $row): ?>

                            <?php if (!$row['status']): ?>

                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($row['jenis']) ?></td>
                                    <td><?= htmlspecialchars($row['mapel']) ?></td>
                                    <td><?= htmlspecialchars($row['kelas']) ?></td>
                                    <td><?= htmlspecialchars($row['kode_soal']) ?></td>
                                    <td><?= htmlspecialchars($row['tanggal']) ?></td>
                                    <td class="text-danger">
                                        <?= htmlspecialchars($row['pesan']) ?>
                                    </td>
                                </tr>

                            <?php endif; ?>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="alert alert-success">
                    <strong>Sempurna!</strong>
                    Semua jadwal berhasil diperbarui.
                </div>

            <?php endif; ?>

            <a href="unduh_jadwal.php"
               class="btn btn-primary"
               onclick="return confirm('Unduh ulang jadwal dari SIMAMAD?')">
                Unduh Ulang Jadwal
            </a>
        </div>
    </div>

</div>

</body>
</html>

