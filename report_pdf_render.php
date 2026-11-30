<?php
session_start();
require_once __DIR__.'/config.php';
require_once __DIR__.'/report_pdf_common.php';
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Gunakan halaman preview PDF.');}
$type=$_POST['report_type']??'';
if(!in_array($type,['inventory','logbook'],true)){http_response_code(400);exit('Jenis laporan tidak valid.');}
require_role($type==='inventory'?'petugas':'viewer');
if(!is_string($_POST['csrf']??null)||!hash_equals(report_csrf(),$_POST['csrf'])){http_response_code(403);exit('Sesi preview berakhir. Muat ulang halaman.');}
try{
    $filter=report_filter($type,$_POST);
    $settings=report_settings($type,$_POST);
    $logoData=$_POST['pdf_logo']??'';
    if(!is_string($logoData))throw new InvalidArgumentException('Logo tidak valid.');
    $logo=report_logo($logoData);
    $logoRightData=$_POST['pdf_logo_right']??(report_preferences()['logo_right']??'');
    if(!is_string($logoRightData))throw new InvalidArgumentException('Logo kanan tidak valid.');
    $logoRight=report_logo($logoRightData);
    if($type==='inventory')$pdf=report_inventory_pdf(inventory_rows(db(),$filter),$filter,$settings,$logo,$logoRight);
    else $pdf=make_logbook_pdf(report_logbook_rows(db(),$filter),$filter['from'],$filter['to'],$settings,$logo,$logoRight);
    report_save($type,$settings,$logoData,$logoRightData);
    session_write_close();
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="'.$type.'.pdf"');
    header('Content-Length: '.strlen($pdf));echo $pdf;
}catch(InvalidArgumentException $e){http_response_code(422);header('Content-Type: text/plain; charset=UTF-8');echo $e->getMessage();}
catch(Throwable $e){error_log('PDF preview: '.$e->getMessage());http_response_code(500);header('Content-Type: text/plain; charset=UTF-8');echo 'PDF gagal dibuat. Periksa panjang isian dan coba lagi.';}
