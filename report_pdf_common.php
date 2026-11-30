<?php
require_once __DIR__.'/logbook_pdf.php';
require_once __DIR__.'/inventory_data.php';
function report_filter(string $type,array $input): array {
    if($type==='inventory')return inventory_filter($input);
    return ['from'=>logbook_pdf_date($input['from']??null,date('Y-m-01')),
        'to'=>logbook_pdf_date($input['to']??null,date('Y-m-d')),
        'alat_id'=>max(0,(int)($input['alat_id']??0)),
        'operator'=>is_string($input['operator']??null)?trim($input['operator']):''];
}
function report_defaults(string $type): array {
    $s=logbook_pdf_settings([]);
    if($type==='inventory')$s['pdf_title']='LAPORAN INVENTARIS ALAT LABORATORIUM';
    return $s;
}
function report_specific_keys(): array {return ['pdf_title','pdf_doc','pdf_revision','pdf_effective'];}
function report_preferences(): array {return $_SESSION['report_pdf'][(int)current_user()['id']]??[];}
function report_settings(string $type,array $input=[]): array {
    $pref=report_preferences();
    return logbook_pdf_settings(array_replace(report_defaults($type),$pref['shared']??[],$pref[$type]??[],$input));
}
function report_save(string $type,array $settings,string $logo,string $logoRight): void {
    $id=(int)current_user()['id'];$keys=array_flip(report_specific_keys());
    $_SESSION['report_pdf'][$id]['shared']=array_diff_key($settings,$keys);
    $_SESSION['report_pdf'][$id][$type]=array_intersect_key($settings,$keys);
    $_SESSION['report_pdf'][$id]['logo']=$logo;
    $_SESSION['report_pdf'][$id]['logo_right']=$logoRight;
}
// JPEG normalized in the browser, no GD or Composer needed on server.
function report_logo(string $data): ?array {
    if($data==='')return null;
    if(strlen($data)>550000 || !str_starts_with($data,'data:image/jpeg;base64,'))throw new InvalidArgumentException('Logo tidak valid atau terlalu besar.');
    $bytes=base64_decode(substr($data,23),true);
    if($bytes===false||strlen($bytes)>400000)throw new InvalidArgumentException('Ukuran logo tidak valid.');
    $info=@getimagesizefromstring($bytes);
    if(!$info||$info[2]!==IMAGETYPE_JPEG||$info[0]<1||$info[1]<1||$info[0]>700||$info[1]>700||($info['bits']??0)!==8||!in_array($info['channels']??0,[1,3],true)||!str_ends_with($bytes,"\xff\xd9"))throw new InvalidArgumentException('Logo JPEG tidak dapat dibaca.');
    return ['bytes'=>$bytes,'width'=>$info[0],'height'=>$info[1],'channels'=>$info['channels']];
}
function report_csrf(): string {return $_SESSION['report_pdf_csrf']??=bin2hex(random_bytes(32));}
function report_inventory_pdf(array $rows,array $filter,array $settings,?array $logo=null,?array $logoRight=null): string {
    $date=static fn($d)=>$d?date('d/m/Y',strtotime($d)):'-';
    $data=[];
    foreach($rows as $i=>$r){
        $data[]=[$i+1,$r['kode_alat'],$r['nama_alat'], $r['merk_tipe'],$r['lokasi'],cbadge($r)[1],$date($r['tanggal_kalibrasi']),$r['interval_kalibrasi_bulan'],$date($r['jatuh_tempo']),$r['nomor_sertifikat'],$r['tahun_perolehan']??'-',$r['kondisi_alat'],$r['aktif']?'Aktif':'Nonaktif',$r['catatan']];
    }
    return make_lab_report_pdf($data,$settings,[23,52,91,76,69,61,56,38,56,65,39,62,45,60],
        ['No','Kode alat','Nama alat','Merk / tipe','Lokasi','Kalibrasi','Tgl. kalibrasi','Interval (bln)','Jatuh tempo','No. sertifikat','Tahun','Kondisi','Status','Catatan'],
        'Data per '.date('d/m/Y').' | Filter: '.inventory_filter_label($filter['filter']).($filter['q']!==''?' | Cari: '.$filter['q']:''),$logo,$logoRight);
}
function report_logbook_rows(PDO $pdo,array $f): array {
    $where='DATE(l.waktu_mulai) BETWEEN ? AND ?';$p=[$f['from'],$f['to']];
    if($f['alat_id']){$where.=' AND l.alat_id=?';$p[]=$f['alat_id'];}
    if($f['operator']!==''){$where.=' AND l.nama_operator LIKE ?';$p[]='%'.$f['operator'].'%';}
    $st=$pdo->prepare('SELECT l.*,a.kode_alat,a.nama_alat FROM logbook l JOIN alat a ON a.id=l.alat_id WHERE '.$where.' ORDER BY l.waktu_mulai ASC');$st->execute($p);
    $data=[];foreach($st as $r){$sec=max(0,strtotime($r['waktu_selesai'])-strtotime($r['waktu_mulai']));$data[]=[count($data)+1,date('d/m/Y H:i',strtotime($r['waktu_mulai'])),date('d/m/Y H:i',strtotime($r['waktu_selesai'])),$r['kode_alat'],$r['nama_alat'],$r['nama_operator'],floor($sec/3600).'j '.floor(($sec%3600)/60).'m',$r['kondisi'],$r['nomor_sampel'],$r['tujuan'],$r['catatan']];}
    return $data;
}
