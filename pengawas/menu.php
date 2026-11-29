<?php
require_once '../inc/config.php';
require_once '../inc/fungsi.php';
require_once '../inc/admin.php';
require_once '../inc/panitia.php';
/*
$cek = mysqli_query($db, "SHOW COLUMNS FROM `jawaban` LIKE 'tipe'");
if (mysqli_num_rows($cek) == 0) {
    $sql = "ALTER TABLE `jawaban` ADD `tipe` VARCHAR(100) NULL DEFAULT NULL AFTER `waktu_menjawab`";
    if (mysqli_query($db, $sql)) {
        echo "Kolom tipe berhasil ditambahkan";
    } else {
        echo "Error: " . mysqli_error($db);
    }
} else {
    //echo "Kolom murid sudah ada";
}
*/
$cek = mysqli_query($db, "SHOW COLUMNS FROM `daftar_pengawas` LIKE 'pengawas_dua'");
if (mysqli_num_rows($cek) == 0) {
    $sql = "ALTER TABLE `daftar_pengawas` ADD `pengawas_dua` TEXT NULL DEFAULT NULL AFTER `murid`;";
    if (mysqli_query($db, $sql)) {
        echo "Kolom pengawas_dua berhasil ditambahkan";
    } else {
        echo "Error: " . mysqli_error($db);
    }
} else {
    //echo "Kolom murid sudah ada";
}
$ta = mysqli_query($db,"SELECT * FROM `cbt_konfigurasi` WHERE `konfigurasi_kode`='waktu_semula'");
if(mysqli_num_rows($ta) == 0)
{
	mysqli_query($db,"insert into `cbt_konfigurasi` (`konfigurasi_kode`, `konfigurasi_isi`, `konfigurasi_keterangan`) values ('waktu_semula', '07:00:00', 'waktu awal / sesi pertama')");
}
$ta = mysqli_query($db,"SELECT * FROM `cbt_konfigurasi` WHERE `konfigurasi_kode`='waktu_akhir'");
if(mysqli_num_rows($ta) == 0)
{
	mysqli_query($db,"insert into `cbt_konfigurasi` (`konfigurasi_kode`, `konfigurasi_isi`, `konfigurasi_keterangan`) values ('waktu_akhir', '12:45:00', 'waktu akhir / sesi 4')");
}
$ta = $db->query("SELECT * FROM `cbt_konfigurasi` WHERE `konfigurasi_kode` = 'cbt_ruang'");
                                        $da = mysqli_fetch_assoc($ta);
                                        $ruang = $da['konfigurasi_isi'];
$ta = $db->query("SELECT * FROM `cbt_konfigurasi` WHERE `konfigurasi_kode` = 'versi'");
                                        $da = mysqli_fetch_assoc($ta);
                                        $versi = $da['konfigurasi_isi'];
$stmt = $db->prepare("
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = ? 
    AND COLUMN_NAME = ?
");

$table = 'ujian_aktif';
$column = 'nilai';

$stmt->bind_param("ss", $table, $column);
$stmt->execute();
$stmt->bind_result($exists);
$stmt->fetch();
$stmt->close();

if (!$exists) {
    $db->query("ALTER TABLE ujian_aktif 
                ADD nilai TINYINT(1) NOT NULL DEFAULT 1 
                AFTER tanggal_selesai");
}                                        
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Menu</title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="container-fluid">
<h4 class="mb-2">Menu</h4>
<div class="mb-3 text-muted">
Ruang: <strong><?= htmlspecialchars($ruang) ?></strong>
</div>
<a href="logout.php">Log out</a>
<table class="table table-bordered table-striped table-sm align-middle">
<thead class="table-light text-center">
<tr>
    <th style="width:25%;">Persiapan</th>
    <th style="width:25%;">Daftar Tes</th>
    <th style="width:25%;">Pengawasan</th>
    <th style="width:25%;">Laporan</th>
</tr>
</thead>
<tbody>
<tr>
    <td>
    <p><a class="btn btn-primary" href="sinkron_peserta_simulasi.php" onclick="return confirm('Yakin mengunduh peserta simulasi?')">
Unduh Peserta Simulasi</a></p>

    <p><a class="btn btn-primary" href="sinkron_peserta.php" onclick="return confirm('Yakin mengunduh peserta semua?')">
Unduh Peserta</a></p><p><a class="btn btn-primary" href="sinkron_peserta_per_ruang.php" onclick="return confirm('Yakin mengunduh peserta di ruang ini?')">
Unduh Peserta Ruang ini</a></p><p><a class="btn btn-primary" href="unduh_tes.php"  onclick="return confirm('Yakin mengunduh tes dari server pusat?')">Unduh Tes</a></p><p><a class="btn btn-primary" href="unduh_soal_per_kode_soal.php"  onclick="return confirm('Yakin mengunduh soal dari server pusat?')">Unduh Soal</a></p>
<p><a class="btn btn-primary" href="tambah_tes.php"> Tambah Tes</a></p>
<p><a class="btn btn-primary" href="siswa.php">Daftar Peserta Ruang ini</a></p>
<p><a class="btn btn-primary" href="daftar_peserta.php">Daftar Peserta</a></p>
<p><a class="btn btn-primary" href="update_jadwal.php"  onclick="return confirm('Yakin memutahirkan data cbt dari server pusat?')">Update Data CBT</a></p>
<p><a class="btn btn-primary" href="tagihan.php">Daftar Tagihan</a></p>
<p><a class="btn btn-primary" href="pengaturan.php">Pengaturan</a></p>
</td>
    <td>
       	<p><a class="btn btn-primary" href="daftar_tes_hapus.php">Hapus Tes</a></p>    
       	<p><a class="btn btn-primary" href="soal_hari_ini.php">Daftar Tes Hari Ini</a></p>
    	<p><a class="btn btn-primary" href="daftar_tes.php">Daftar Tes</a></p>
    	<p><a class="btn btn-primary" href="daftar_tes_per_tanggal.php">Daftar Tes Per Sesi</a></p>
    	<p><a class="btn btn-primary" href="susulan.php">Unduh Peserta Susulan</a></p>
    	<p><a class="btn btn-primary" href="peserta_susulan.php">Daftar Peserta Susulan</a></p>
    	<p><a class="btn btn-primary" href="kelas_jadi_ruang.php">Kelas Per Ruang</a></p>
    	<p><a class="btn btn-primary" href="ambil_siswa_susulan.php">Ambil Siswa Susulan</a></p>
    </td>
    <td><p><a class="btn btn-primary" href="soal_hari_ini.php">Pengawasan</a></p>
    <p><a class="btn btn-primary" href="tes_susulan.php">Pengawasan Susulan</a></p>    
    <p><a class="btn btn-primary" href="laporan.php">Kirim Hasil</a></p></td>
    <td><p><a class="btn btn-primary" href="daftar_hadir_tes_bersama.php">Daftar Hadir dan Berita Acara</a></p>
    <p><a class="btn btn-primary" href="kirim_berita_acara.php"> Kirim Berita Acara</a></p>
    <p><a class="btn btn-primary" href="laporan.php">Daftar Pekerjaan Peserta</a></p>
    <p><a class="btn btn-primary" href="cari_peserta.php">Cari Peserta</a></p>
    <p><a class="btn btn-primary" href="belum_tes_ruang_ini.php">Belum Tes</a></p>
    <p><a class="btn btn-primary" href="hutang_tugas.php?ruang=ini">Periksa Tugas Ruang ini</a></p>            
    </td>
</tr>
</tbody>
</table>
Versi <?= $versi;?> <a href="update.php"  class="btn btn-success">Update</a>
</div>
</div>

</body>
</html>

