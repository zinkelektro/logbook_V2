<?php
// Shared query: the PDF uses exactly the applied inventory search and filter.
function inventory_filter(array $input): array {
    $q=is_string($input['q']??null)?trim($input['q']):'';
    $q=implode('',array_slice(preg_split('//u',$q,-1,PREG_SPLIT_NO_EMPTY)?:[],0,200));
    $filter=$input['filter']??'all';
    return ['q'=>$q,'filter'=>in_array($filter,['all','kalibrasi','rusak','nonaktif'],true)?$filter:'all'];
}
function inventory_filter_label(string $filter): string {
    return ['all'=>'Semua','kalibrasi'=>'Kalibrasi dalam 30 hari / lewat jatuh tempo','rusak'=>'Perlu perhatian','nonaktif'=>'Nonaktif'][$filter]??'Semua';
}
function inventory_rows(PDO $pdo,array $filter): array {
    $q=$filter['q'];$where=[];$p=[];
    if($q!==''){$where[]='(kode_alat LIKE ? OR nama_alat LIKE ? OR lokasi LIKE ?)';$p=["%$q%","%$q%","%$q%"];}
    $sql="SELECT *,DATE_ADD(tanggal_kalibrasi,INTERVAL interval_kalibrasi_bulan MONTH) jatuh_tempo FROM alat";
    if($filter['filter']==='kalibrasi')$where[]="tanggal_kalibrasi IS NOT NULL AND DATE_ADD(tanggal_kalibrasi,INTERVAL interval_kalibrasi_bulan MONTH)<=DATE_ADD(CURDATE(),INTERVAL 30 DAY)";
    if($filter['filter']==='rusak')$where[]="kondisi_alat IN ('Rusak','Perlu pemeriksaan')";
    if($filter['filter']==='nonaktif')$where[]='aktif=0';
    if($where)$sql.=' WHERE '.implode(' AND ',$where);
    $st=$pdo->prepare($sql.' ORDER BY kode_alat');$st->execute($p);return $st->fetchAll();
}
function cbadge($r){if(!$r['tanggal_kalibrasi'])return ['belum','Belum Kalibrasi'];if($r['jatuh_tempo']<date('Y-m-d'))return ['kadaluarsa','Kadaluarsa'];if($r['jatuh_tempo']<=date('Y-m-d',strtotime('+30 days')))return ['belum','Segera'];return ['terkalibrasi','Terkalibrasi'];}
