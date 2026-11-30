<?php
session_start(); require_once __DIR__.'/config.php'; require_role('viewer');
require_once __DIR__.'/logbook_pdf.php';
require_once __DIR__.'/pdf_logos.php';
$pdo=db(); $format=$_GET['format']??'xlsx'; $from=logbook_pdf_date($_GET['from']??null,date('Y-m-01')); $to=logbook_pdf_date($_GET['to']??null,date('Y-m-d')); $alat_id=(int)($_GET['alat_id']??0); $operator=is_string($_GET['operator']??null)?trim($_GET['operator']):'';
if(!in_array($format,['xlsx','pdf'],true)){http_response_code(400);exit('Format tidak didukung.');}
$where="DATE(l.waktu_mulai) BETWEEN ? AND ?"; $params=[$from,$to];
if($alat_id){$where.=" AND l.alat_id=?";$params[]=$alat_id;} if($operator){$where.=" AND l.nama_operator LIKE ?";$params[]="%$operator%";}
$st=$pdo->prepare("SELECT l.*,a.kode_alat,a.nama_alat,a.lokasi FROM logbook l JOIN alat a ON a.id=l.alat_id WHERE $where ORDER BY l.waktu_mulai ASC");$st->execute($params);$rows=$st->fetchAll();
function rows_for($rows){$out=[];$no=1;foreach($rows as $r){$sec=max(0,strtotime($r['waktu_selesai'])-strtotime($r['waktu_mulai']));$out[]=[ $no++, date('d/m/Y H:i',strtotime($r['waktu_mulai'])), date('d/m/Y H:i',strtotime($r['waktu_selesai'])), $r['kode_alat'], $r['nama_alat'], $r['nama_operator'], floor($sec/3600).'j '.floor(($sec%3600)/60).'m', $r['kondisi'], $r['nomor_sampel'], $r['tujuan'], $r['catatan'] ];}return $out;}
$data=rows_for($rows);

if($format==='xlsx'){
  // Minimal XLSX generator tanpa Composer/external library.
  $tmp=sys_get_temp_dir().'/lab_logbook_'.bin2hex(random_bytes(4)); mkdir($tmp.'/xl/worksheets',0777,true); mkdir($tmp.'/xl/_rels',0777,true); mkdir($tmp.'/_rels',0777,true);
  $headers=['No','Mulai','Selesai','Kode Alat','Nama Alat','Operator','Durasi','Kondisi','Nomor Sampel','Tujuan/Kegiatan','Catatan'];
  $all=[$headers,...$data]; $cell=function($v,$r,$c){$col='';$n=$c;while($n){$n--; $col=chr(65+$n%26).$col;$n=intdiv($n,26);}return '<c r="'.$col.$r.'" t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars((string)$v,ENT_XML1).'</t></is></c>';};
  $sheet='<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
  foreach($all as $ri=>$row){$rr=$ri+1;$sheet.='<row r="'.$rr.'">';foreach($row as $ci=>$v)$sheet.=$cell($v,$rr,$ci+1);$sheet.='</row>';} $sheet.='</sheetData></worksheet>';
  file_put_contents($tmp.'/xl/worksheets/sheet1.xml',$sheet);
  file_put_contents($tmp.'/[Content_Types].xml','<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
  file_put_contents($tmp.'/_rels/.rels','<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
  file_put_contents($tmp.'/xl/workbook.xml','<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Logbook" sheetId="1" r:id="rId1"/></sheets></workbook>');
  file_put_contents($tmp.'/xl/_rels/workbook.xml.rels','<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
  $zip=new ZipArchive();$out=$tmp.'.xlsx';$zip->open($out,ZipArchive::CREATE|ZipArchive::OVERWRITE);$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmp,FilesystemIterator::SKIP_DOTS));foreach($it as $f)$zip->addFile($f->getPathname(),substr($f->getPathname(),strlen($tmp)+1));$zip->close();
  header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');header('Content-Disposition: attachment; filename="logbook_'.$from.'_sd_'.$to.'.xlsx"');readfile($out);exit;
}

// Preview and download use the exact same renderer and filter/settings parameters.
$settings=logbook_pdf_settings($_GET);
$token=lb_logo_token($_GET['pdf_logo_token']??null);
$logos=lb_logo_get($token);
if ((isset($_GET['pdf_logo_token']) && $token==='') || $logos===null) {http_response_code(410);exit('Logo preview sudah kedaluwarsa. Kembali ke Preview PDF dan unggah ulang logo.');}
session_write_close();
$pdf=make_logbook_pdf($data,$from,$to,$settings,$logos);
$disposition=($_GET['preview']??'')==='1'?'inline':'attachment';
header('Content-Type: application/pdf');
header('Content-Disposition: '.$disposition.'; filename="logbook_'.$from.'_sd_'.$to.'.pdf"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Content-Length: '.strlen($pdf));
echo $pdf;exit;
