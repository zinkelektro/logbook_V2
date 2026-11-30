<?php
session_start(); require_once __DIR__.'/config.php'; require_role('petugas'); $pdo=db();
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(isset($_GET['id']) && !$id){http_response_code(400); exit('ID alat tidak valid.');}
$sql='SELECT id,kode_alat,nama_alat FROM alat WHERE aktif=1';
if($id){$sql.=' AND id=?';}
$sql.=' ORDER BY kode_alat'; $st=$pdo->prepare($sql); $st->execute($id?[$id]:[]); $rows=$st->fetchAll();
header('Cache-Control: private, no-store');
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Label QR Alat Laboratorium</title><link rel="stylesheet" href="assets/qr-labels.css"><script defer src="assets/qr-encoder-v2.js"></script><script defer src="assets/qr-labels-v2.js"></script></head><body>
<header class="toolbar"><a href="alat.php">← Data Alat</a><h1>Label QR Inventaris</h1><p><?=count($rows)?> alat aktif · QR berisi kode alat saja. Cetak ukuran aktual 100%.</p><a id="print-labels" href="lablogbook://print" hidden>Cetak / Simpan PDF</a><p id="label-status" role="status"></p></header>
<main class="label-grid"><?php foreach($rows as $r):?><article class="qr-label"><div class="qr-symbol" data-code="<?=e($r['kode_alat'])?>"></div><strong><?=e($r['kode_alat'])?></strong><span><?=e($r['nama_alat'])?></span></article><?php endforeach;?></main>
<?php if(!$rows):?><p>Tidak ada alat aktif yang sesuai.</p><?php endif;?>
<noscript>Aktifkan JavaScript untuk membuat QR Code.</noscript></body></html>
