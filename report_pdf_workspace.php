<?php
if(!isset($reportType)||!in_array($reportType,['inventory','logbook'],true)){http_response_code(404);exit;}
session_start();require_once __DIR__.'/config.php';require_role($reportType==='inventory'?'petugas':'viewer');
require_once __DIR__.'/report_pdf_common.php';
$inventory=$reportType==='inventory';
$filter=report_filter($reportType,$_GET);$query=http_build_query($filter);
$settings=report_settings($reportType,$_GET);$fields=logbook_pdf_fields();$defaults=report_defaults($reportType);
$logo=report_preferences()['logo']??'';
$logoRight=report_preferences()['logo_right']??'';
$label=$inventory?'Inventory Alat Laboratorium':'Laporan Logbook';
$back=$inventory?'alat.php':'laporan.php';
$filename=$inventory?'inventaris_alat_'.date('Y-m-d').'.pdf':'logbook_'.$filter['from'].'_sd_'.$filter['to'].'.pdf';
if(!$inventory){$alatName='Semua alat';if($filter['alat_id']){$st=db()->prepare('SELECT nama_alat FROM alat WHERE id=?');$st->execute([$filter['alat_id']]);$alatName=$st->fetchColumn()?:'Alat #'.$filter['alat_id'];}}
function pdf_input(string $key,array $fields,array $settings): void {
    [$label,,$limit]=$fields[$key];
    if(in_array($key,['pdf_institution','pdf_lab','pdf_address'],true)){
        echo '<label class="span2">'.e($label).'<textarea name="'.e($key).'" maxlength="'.$limit.'" rows="'.($key==='pdf_institution'?4:2).'" autocomplete="off" style="width:100%;resize:vertical">'.e($settings[$key]).'</textarea></label>';
        return;
    }
    echo '<label>'.e($label).'<input name="'.e($key).'" maxlength="'.$limit.'" value="'.e($settings[$key]).'" autocomplete="off"></label>';
}
header('Cache-Control: private, no-store');
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Preview PDF <?=e($label)?></title><link rel="stylesheet" href="assets/style.css?v=dual-logo-1"></head>
<body><div class="app-shell"><?php $sidebar_base='';include __DIR__.'/sidebar.php';?><main class="container">
<div class="pagehead"><div><div class="eyebrow"><?=e($label)?> / PDF</div><h1>Preview &amp; Cetak PDF</h1><p>Atur logo, kop dan pengesahan. Preview diperbarui otomatis sebelum dicetak.</p></div><div class="actions"><a class="btn" href="<?=e($back.'?'.$query)?>">← Kembali ke <?=e($inventory?'inventaris':'laporan')?></a></div></div>
<section class="panel pdf-filter-summary">
<?php if($inventory):?><div><span class="metric">Filter inventaris</span><strong><?=e(inventory_filter_label($filter['filter']))?></strong></div><div><span class="metric">Pencarian</span><strong><?=e($filter['q']!==''?$filter['q']:'Semua alat')?></strong></div><div><span class="metric">Tanggal laporan</span><strong><?=e(date('d/m/Y'))?></strong></div>
<?php else:?><div><span class="metric">Periode</span><strong><?=e(date('d/m/Y',strtotime($filter['from'])))?> – <?=e(date('d/m/Y',strtotime($filter['to'])))?></strong></div><div><span class="metric">Alat</span><strong><?=e((string)$alatName)?></strong></div><div><span class="metric">Operator</span><strong><?=e($filter['operator']!==''?$filter['operator']:'Semua operator')?></strong></div><?php endif;?>
<div><span class="metric">Kertas</span><strong>A4 Landscape</strong></div></section>
<div class="pdf-workspace"><section class="panel pdf-settings"><div class="panelhead"><h2>Format PDF</h2></div><p class="hint">Logo kiri dan kanan, identitas kop dan pengesahan dipakai bersama pada kedua laporan selama sesi login. Judul dan nomor dokumen tetap terpisah. Perubahan disimpan ke sesi setelah preview berhasil.</p>
<form method="post" action="report_pdf_render.php" id="pdf-settings-form" data-filename="<?=e($filename)?>">
<input type="hidden" name="report_type" value="<?=e($reportType)?>"><input type="hidden" name="csrf" value="<?=e(report_csrf())?>">
<?php foreach($filter as $key=>$value):?><input type="hidden" name="<?=e($key)?>" value="<?=e((string)$value)?>"><?php endforeach;?>
<fieldset class="pdf-fieldset"><legend>01 · Logo &amp; kop laporan</legend><div class="formgrid pdf-inputs">
<?php foreach(['left'=>['Logo kiri','pdf_logo',$logo],'right'=>['Logo kanan','pdf_logo_right',$logoRight]] as $side=>[$logoLabel,$logoName,$logoValue]):?>
<input type="hidden" name="<?=e($logoName)?>" id="pdf-logo-<?=$side?>-value" value="<?=e($logoValue)?>">
<label><?=e($logoLabel)?> (PNG / JPG, maks. 5 MB)<input type="file" id="pdf-logo-<?=$side?>-file" accept="image/png,image/jpeg"></label>
<div class="pdf-logo-row"><img id="pdf-logo-<?=$side?>-image" alt="<?=e($logoLabel)?>" <?=$logoValue!==''?'src="'.e($logoValue).'"':'hidden'?>><span id="pdf-logo-<?=$side?>-empty" <?=$logoValue!==''?'hidden':''?>>Belum ada logo</span><button type="button" class="btn small" id="pdf-logo-<?=$side?>-remove">Hapus <?=e(strtolower($logoLabel))?></button></div><p class="hint pdf-logo-error" id="pdf-logo-<?=$side?>-error" role="alert"></p>
<?php endforeach;?>
<?php foreach(['pdf_institution','pdf_lab','pdf_address'] as $key)pdf_input($key,$fields,$settings);?>
<div class="span2"><p class="hint">Isi setiap baris kop secara terpisah. Spasi antar kata diperbolehkan; teks panjang menyesuaikan lebar kop secara otomatis.</p><button class="btn small" type="button" id="pdf-reset-letterhead">Gunakan identitas instansi bawaan</button></div>
<?php foreach(['pdf_contact','pdf_title','pdf_doc','pdf_revision','pdf_effective'] as $key)pdf_input($key,$fields,$settings);?>
</div><p class="hint">Garis pembatas berada tepat di bawah kop dan logo. Tabel nomor dokumen, revisi dan tanggal berlaku muncul setelah garis hanya jika minimal satu isian terisi.</p></fieldset><fieldset class="pdf-fieldset"><legend>02 · Footer / pengesahan</legend><div class="formgrid pdf-inputs">
<label class="span2">Blok tanda tangan<select name="pdf_sign"><option value="1" <?=$settings['pdf_sign']==='1'?'selected':''?>>Tampilkan di halaman terakhir</option><option value="0" <?=$settings['pdf_sign']==='0'?'selected':''?>>Tanpa tanda tangan</option></select></label>
<?php foreach(['pdf_city','pdf_sign_date','pdf_checker_title','pdf_checker','pdf_checker_id','pdf_head_title','pdf_head','pdf_head_id','pdf_footer'] as $key)pdf_input($key,$fields,$settings);?>
</div></fieldset><div class="actions"><button class="btn primary" type="submit">Perbarui preview</button><button class="btn" type="button" id="pdf-reset">Reset format</button></div><p class="hint">Reset format mengembalikan pengaturan bawaan dan menghapus kedua logo sesi. Tombol identitas instansi bawaan hanya mengganti tiga baris kop. Tanda tangan manual, bukan tanda tangan digital.</p></form></section>
<section class="panel pdf-viewer"><div class="panelhead pdf-viewer-head"><h2>Pratinjau dokumen</h2><div class="actions"><a class="btn pdf-disabled" id="pdf-open" aria-disabled="true" target="_blank" rel="noopener">Buka / Cetak PDF</a><a class="btn primary pdf-disabled" id="pdf-download" aria-disabled="true">↓ Unduh PDF</a></div></div>
<p class="hint" id="pdf-preview-status" role="status" aria-live="polite">Menyiapkan preview PDF…</p><div class="pdf-preview-placeholder" id="pdf-placeholder">Menyiapkan dokumen terbaru…</div><iframe class="pdf-frame" id="pdf-frame" title="Preview PDF <?=e($label)?>" hidden></iframe>
<p class="hint">Gunakan ikon printer pada penampil PDF atau buka PDF di tab baru. Unduhan dan cetak memakai file PDF yang sama dengan preview.</p><noscript><p class="alert danger">Aktifkan JavaScript agar logo dan preview otomatis dapat berfungsi.</p></noscript></section></div></main></div>
<script type="application/json" id="pdf-defaults"><?=json_encode($defaults,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE)?></script><script src="assets/report_pdf.js?v=kop-3-baris-1" defer></script></body></html>
