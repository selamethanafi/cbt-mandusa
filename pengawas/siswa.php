<?php
require_once '../inc/config.php';
require_once '../inc/fungsi.php';
require_once '../inc/admin.php';
$semester = cari_semester();
$ajaran = cari_thnajaran();
$peran = $_SESSION['role'];
$getnopes = $_GET['nopes'] ?? '';
$aksi = '';
if($peran == 'panitia')
{
	$aksi = 'pw';
}
if(!empty($getnopes))
{
	$db->query("update `siswa` set `rombel` = '' where `username` = '$getnopes'");
	header("Location: siswa.php");
	exit;
}
if ($_SERVER['REQUEST_METHOD'] == 'POST') 
{
	// Update data soal
	$nopes = $_POST['nopes'];
	$ta  = $db->query("select * from `siswa` where `username` = '$nopes'");
	if(mysqli_num_rows($ta) == 0)
	{
		die('siswa tidak ditemukan <a href="tambah_siswa.php">Tambah peseserta');
	}
	else
	{
		$db->query("update `siswa` set `rombel` = '$ruang' where `username` = '$nopes'");
	}

}

$query= "SELECT * from siswa where `rombel` = '$ruang' ORDER BY nama_siswa";

$q = $db->query($query);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Siswa</title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="container-fluid">
<p><a class="btn btn-primary" href="menu.php">Menu</a></p>
 <div class="card">
<div class="card-body">
<form method="POST">
<div class="mb-3">
<label for="nopes" class="form-label">Nomor Peserta</label>
<input type="text" class="form-control" id="nopes" name="nopes" required autofocus>
</div>
<button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Masukkan ke Ruang Ini</button>
									
</form>
</div></div>
<table class="table table-bordered table-striped table-sm align-middle">
<thead class="table-light text-center">
<tr>
    <th style="width:40px;">No</th>

    <th>Nama Siswa</th>
    <th>Nomor Peserta</th>
    <th style="width:90px;">Kelas</th>
    <th>Hasil</th>
    <th>Susulan</th>    
    <th>Kode QR</th>
    <?php
    if($aksi == 'pw')
    {
    	echo '<th>Ubah Password</th>';
    		echo '<th>Ambil Riwayat</th>';
    }
    else
    {
        echo '<th>Sinkron</th>';
     }
     ?>
        <th>Keluarkan</th>
</tr>
</thead>
<tbody>
<?php
$no = 1;
while($r = $q->fetch_assoc())
{
	$nama_siswa = $r['nama_siswa'];
	?>
	<tr>
   		 <td><?= $no++ ?></td>
		    <td class="text-start"><?= htmlspecialchars($nama_siswa) ?></td>    
		    <td class="text-start"><?= htmlspecialchars($r['username']) ?></td>    
		        <td><?= $r['kelas'] ?></td>
	<?php
	if($aksi == 'pw')
	{
    		echo '<td><a class="btn btn-primary" href="hasil_siswa.php?id='.$r['id_siswa'].'">Lihat Hasil</a></td>';
    		echo '<td class="text-start">';
		echo $r['nis'].'/'.$r['page_url'];
		$nis = $r['id_siswa'];
    		if($r['nis'] == 0)
    		{?>
    		<a class="btn btn-primary" href="ikutkansusulan.php?id_siswa=<?= $r['id_siswa'];?>">SUSULAN</a>
    		<?php
    		}
    		$ttgs  = $db->query("select * from `siswa_absen` where `nis` = '$nis'");
		if(mysqli_num_rows($ttgs) > 0)
		{
	    		echo '<a class="btn btn-danger" href="siswa_tertunda.php?id_siswa='.$r['id_siswa'].'"> HAPUS TUGAS/TES</a>';
	    	}
    		echo '</td><td>';
    		?>
    		<a href="generate_qrcode.php?nopes=<?= urlencode($r['username']) ?>&kode=<?= urlencode($r['password']) ?>"
       class="btn btn-success btn-sm"
       target="_blank">
        QR Code
	    </a>
	    	<?php
	    	echo '</td>';
 ?>
 <td><a class="btn btn-primary" href="sinkron_siswa.php?id=<?= $r['id_siswa'];?>">Sinkron</a></td>
		
		    <td><a class="btn btn-primary" href="sinkron_riwayat_nilai.php?id=<?= $r['id_siswa'];?>">Ambil</a></td>
		<td>
    <a class="btn btn-primary" href="siswa.php?nopes=<?php echo $r['username'];?>" onclick="return confirm('Yakin mengeluarkan siswa ini dari ruang ini?')">Keluarkan</a> </td>
		<?php
    	}
    	
	else
	{
		echo '<td><a class="btn btn-primary" href="hasil_siswa.php?id='.$r['id_siswa'].'">Lihat Hasil</a></td>';
		echo '<td class="text-start">';
		echo $r['nis'].'/'.$r['page_url'];
    		if($r['nis'] == 0)
    		{?>
    		<a class="btn btn-primary" href="ikutkansusulan.php?id_siswa=<?= $r['id_siswa'];?>"> SUSULAN</a>
    		<?php
    		}
		?>
		
		<td colspan="2"></td>
		<td>
    <a class="btn btn-primary" href="siswa.php?nopes=<?php echo $r['username'];?>" onclick="return confirm('Yakin mengeluarkan siswa ini dari ruang ini?')">Keluarkan</a> </td>
		<?php
	}
}
?>
</tbody>
</table>

  
</body>

</html>
