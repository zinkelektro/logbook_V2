<?php
// Shared PDF settings and renderer. No Composer, database migration or mbstring required.
function logbook_pdf_fields(): array {
    $v = static function(string $key, string $fallback=''): string {return defined($key) ? (string)constant($key) : $fallback;};
    return [
        'pdf_institution'=>['Instansi — baris 1 (Dinas / Provinsi)', $v('LAB_PDF_INSTITUTION','DINAS PEKERJAAN UMUM PENATAAN RUANG PERUMAHAN DAN KAWASAN PERMUKIMAN PROVINSI NUSA TENGGARA BARAT'), 250],
        'pdf_lab'=>['Instansi — baris 2 (UPTD / Unit kerja)', $v('LAB_PDF_UNIT','UPTD BINA JASA KONSTRUKSI DAN PENGUJIAN MATERIAL'), 250],
        'pdf_address'=>['Instansi — baris 3 (Alamat)', $v('LAB_PDF_ADDRESS','JL.MAJAPAHIT NO.8'), 250],
        'pdf_contact'=>['Kontak / email', $v('LAB_CONTACT'), 100],
        'pdf_title'=>['Judul laporan', 'LAPORAN LOGBOOK PENGGUNAAN ALAT LABORATORIUM', 110],
        'pdf_doc'=>['Nomor dokumen', '', 48],
        'pdf_revision'=>['Revisi', '', 30],
        'pdf_effective'=>['Tanggal berlaku', '', 30],
        'pdf_city'=>['Kota', $v('LAB_CITY'), 50],
        'pdf_sign_date'=>['Tanggal pengesahan', date('d/m/Y'), 30],
        'pdf_checker_title'=>['Jabatan pemeriksa', 'Diperiksa oleh', 70],
        'pdf_checker'=>['Nama pemeriksa', $v('LAB_CHECKER'), 90],
        'pdf_checker_id'=>['NIP / ID pemeriksa', '', 60],
        'pdf_head_title'=>['Jabatan pengesah', $v('LAB_HEAD_TITLE','Kepala Laboratorium'), 70],
        'pdf_head'=>['Nama pengesah', $v('LAB_HEAD'), 90],
        'pdf_head_id'=>['NIP / ID pengesah', '', 60],
        'pdf_footer'=>['Catatan footer', '', 180],
    ];
}
function logbook_pdf_settings(array $input): array {
    $out=[];
    foreach(logbook_pdf_fields() as $key=>[$label,$default,$limit]) {
        $s = is_string($input[$key]??null) ? $input[$key] : $default;
        $s = trim(preg_replace('/[\x00-\x1F\x7F]+/u',' ', $s) ?? '');
        $chars=preg_split('//u',$s,-1,PREG_SPLIT_NO_EMPTY);
        $out[$key]=implode('',array_slice($chars?:[],0,$limit));
    }
    $out['pdf_sign']=($input['pdf_sign']??'1')==='0'?'0':'1';
    return $out;
}
function logbook_pdf_date($value, string $fallback): string {
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value)) return $fallback;
    $parts=explode('-',$value);
    return checkdate((int)$parts[1],(int)$parts[2],(int)$parts[0])?$value:$fallback;
}
// Standard PDF fonts use Windows-1252; transliterate unsupported characters.
function lb_pdf_encode($s): string {
    $s=(string)$s;
    $s=str_replace(["\r\n","\r","\t"],["\n","\n"," "],$s);
    $s=preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/',' ',$s)??'';
    if(function_exists('iconv')) {
        $v=@iconv('UTF-8','Windows-1252//TRANSLIT',$s);
        if($v!==false)return $v;
    }
    return preg_replace('/[^\x20-\x7E\n]/','?',$s)??'';
}
function lb_pdf_escape(string $s): string {return str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$s);}
function lb_pdf_width(string $s, float $size, bool $bold=false): float {
    static $regular=[556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584,350,556,350,222,556,333,1000,556,556,333,1000,667,333,1000,350,611,350,350,222,222,333,333,350,556,1000,333,1000,500,333,944,350,500,667,278,333,556,556,556,556,260,556,333,737,370,556,584,333,737,333,400,584,333,333,333,556,537,278,333,333,365,556,834,834,834,611,667,667,667,667,667,667,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,500,556,556,556,556,278,278,278,278,556,556,556,556,556,556,556,584,611,556,556,556,556,500,556,500];
    static $heavy=[556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,556,278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584,350,556,350,278,556,500,1000,556,556,333,1000,667,333,1000,350,611,350,350,278,278,500,500,350,556,1000,333,1000,556,333,944,350,500,667,278,333,556,556,556,556,280,556,333,737,370,556,584,333,737,333,400,584,333,333,333,611,556,278,333,333,365,556,834,834,834,611,722,722,722,722,722,722,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,556,556,556,556,556,278,278,278,278,611,611,611,611,611,611,611,584,611,611,611,611,611,556,611,556];
    $map=$bold?$heavy:$regular; $w=0; for($i=0,$n=strlen($s);$i<$n;$i++) $w+=$map[ord($s[$i])]; return $w*$size/1000;
}
function lb_pdf_wrap(string $s, float $width, float $size, bool $bold=false): array {
    $lines=[];
    foreach(explode("\n",$s) as $paragraph) {
        $line='';
        foreach(preg_split('/ +/',trim($paragraph))?:[] as $word) {
            if($word==='')continue;
            $candidate=$line===''?$word:$line.' '.$word;
            if(lb_pdf_width($candidate,$size,$bold)<=$width){$line=$candidate;continue;}
            if($line!==''){$lines[]=$line;$line='';}
            // Split even unbroken identifiers/URLs, preserving all characters.
            for($i=0,$n=strlen($word);$i<$n;$i++) {
                if($line!=='' && lb_pdf_width($line.$word[$i],$size,$bold)>$width){$lines[]=$line;$line='';}
                $line.=$word[$i];
            }
        }
        $lines[]=$line;
    }
    return $lines?:[''];
}
function lb_pdf_text(float $x,float $y,string $s,float $size=8,bool $bold=false,string $align='left',float $width=0): string {
    $tw=lb_pdf_width($s,$size,$bold);
    if($align==='center')$x+=($width-$tw)/2;
    elseif($align==='right')$x+=$width-$tw;
    return sprintf("BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n",$bold?'F2':'F1',$size,$x,595.28-$y,lb_pdf_escape($s));
}
function lb_pdf_line(float $x1,float $y1,float $x2,float $y2): string {return sprintf("%.2F %.2F m %.2F %.2F l S\n",$x1,595.28-$y1,$x2,595.28-$y2);}
function lb_pdf_rect(float $x,float $y,float $w,float $h,string $op='S'): string {return sprintf("%.2F %.2F %.2F %.2F re %s\n",$x,595.28-$y-$h,$w,$h,$op);}
function make_logbook_pdf(array $rows,string $from,string $to,array $settings,?array $logo=null,?array $logoRight=null): string {
    // Paraf is handwritten on the printed logbook only; never read from stored data.
    $rows=array_map(static function(array $row): array { $row[11]=$row[10]??''; $row[10]=''; return $row; },$rows);
    return make_lab_report_pdf($rows,$settings,
        [24,72,72,49,90,76,42,70,58,88,55,96],
        ['No','Mulai','Selesai','Kode alat','Nama alat','Operator','Durasi','Kondisi','No. sampel','Tujuan / kegiatan','Paraf','Catatan'],
        'Periode: '.date('d/m/Y',strtotime($from)).' s/d '.date('d/m/Y',strtotime($to)), $logo,$logoRight,3);
}
function make_lab_report_pdf(array $rows,array $settings,array $cols,array $headers,string $summary,?array $logo=null,?array $logoRight=null,int $minRowLines=1): string {
    $s=array_map('lb_pdf_encode',$settings); $left=24; $width=793.89;

    // Header: institutional letterhead and document control, repeated on every page.
    $header="0.10 0.16 0.22 rg 0.40 w 0.68 0.73 0.77 RG\n";
    $y=29; $inset=($logo||$logoRight)?76:0; $textLeft=$left+$inset; $textWidth=$width-2*$inset;
    foreach(['LogoLeft'=>[$logo,$left],'LogoRight'=>[$logoRight,$left+$width-64]] as $name=>[$image,$x]){
        if(!$image)continue;
        $scale=min(64/$image['width'],64/$image['height']);
        $lw=$image['width']*$scale;$lh=$image['height']*$scale;
        $header.=sprintf("q %.3F 0 0 %.3F %.3F %.3F cm /%s Do Q\n",$lw,$lh,$x+(64-$lw)/2,595.28-20-(64-$lh)/2-$lh,$name);
    }
    foreach([['pdf_institution',13,true],['pdf_lab',14,true],['pdf_address',9,false],['pdf_contact',8,false]] as [$key,$size,$bold]) {
        if($s[$key]==='')continue;
        // Fit the three letterhead fields onto separate lines whenever readable.
        // Longer custom text wraps instead of being clipped or made too small.
        if($key!=='pdf_contact'){
            $natural=lb_pdf_width($s[$key],$size,$bold);
            $minimum=$key==='pdf_address'?8:9;
            if($natural>$textWidth-4)$size=max($minimum,floor($size*($textWidth-4)/$natural*10)/10);
        }
        foreach(lb_pdf_wrap($s[$key],$textWidth-4,$size,$bold) as $l){$header.=lb_pdf_text($textLeft,$y,$l,$size,$bold,'center',$textWidth);$y+=$size+4;}
    }
    // Draw the separator immediately below the entire letterhead (including both logos).
    // The line must clear wrapped letterhead text and the 64 pt logo slots.
    $y=max($y-3,($logo||$logoRight)?88:24);
    $header.="0.10 0.20 0.29 RG 1 w\n".lb_pdf_line($left,$y,$left+$width,$y);
    // Optional document control: no empty table or reserved space when all fields are blank.
    $docFields=['No. dokumen'=>'pdf_doc','Revisi'=>'pdf_revision','Tgl. berlaku'=>'pdf_effective'];
    $hasDocument=false;
    foreach($docFields as $key){if(trim($s[$key])!==''){$hasDocument=true;break;}}
    if($hasDocument){
        $header.="0.40 w 0.68 0.73 0.77 RG\n";
        $my=$y+6;$mx=$left;$mw=$width/3;$mh=20;$cells=[];
        foreach($docFields as $label=>$key){
            $ll=lb_pdf_wrap($s[$key]!==''?$s[$key]:'-',$mw-91,8);$mh=max($mh,count($ll)*10+8);$cells[]=[$label,$ll];
        }
        foreach($cells as [$label,$ll]){
            $header.=lb_pdf_rect($mx,$my,$mw,$mh).lb_pdf_line($mx+80,$my,$mx+80,$my+$mh);
            $header.=lb_pdf_text($mx+6,$my+12,$label,8,true);
            foreach($ll as $i=>$l)$header.=lb_pdf_text($mx+86,$my+12+$i*10,$l,8);
            $mx+=$mw;
        }
        $y=$my+$mh;
    }
    $y+=17;
    foreach(lb_pdf_wrap($s['pdf_title']?:'LAPORAN LOGBOOK', $width,13,true) as $l){$header.=lb_pdf_text($left,$y,$l,13,true,'center',$width);$y+=16;}
    $summaryLines=lb_pdf_wrap(lb_pdf_encode($summary),$width-125,9);
    $header.=lb_pdf_text($left,$y+1,'Total data: '.count($rows),9,true,'right',$width);
    foreach($summaryLines as $line){$header.=lb_pdf_text($left,$y+1,$line,9);$y+=11;}$y+=1;
    $tableY=$y; $tableH=23;
    foreach($headers as $i=>$label)$tableH=max($tableH,count(lb_pdf_wrap(lb_pdf_encode($label),$cols[$i]-6,8,true))*9+8);
    $header.="0.90 0.94 0.96 rg 0.45 w 0.65 0.70 0.74 RG\n".lb_pdf_rect($left,$tableY,array_sum($cols),$tableH,'B')."0.10 0.16 0.22 rg\n";
    $x=$left;
    foreach($headers as $i=>$label){$header.=lb_pdf_rect($x,$tableY,$cols[$i],$tableH);$ls=lb_pdf_wrap(lb_pdf_encode($label),$cols[$i]-6,8,true);foreach($ls as $j=>$l)$header.=lb_pdf_text($x+3,$tableY+($tableH-count($ls)*9)/2+7+$j*9,$l,8,true,'center',$cols[$i]-6);$x+=$cols[$i];}
    $start=$tableY+$tableH;
    // Footer space is fixed after measuring optional notes/signature fields.
    $note=lb_pdf_wrap($s['pdf_footer'], $width-140,8);
    $footerTop=570-max(0,count($note)-1)*10;
    $sigBlocks=[]; $sigHeight=0;
    if($settings['pdf_sign']==='1'){
        foreach([['pdf_checker_title','pdf_checker','pdf_checker_id'],['pdf_head_title','pdf_head','pdf_head_id']] as [$role,$name,$id]){
            $block=[lb_pdf_wrap($s[$role],360,9,true),lb_pdf_wrap($s[$name],360,9,true),$s[$id]===''?[]:lb_pdf_wrap($s[$id],360,8)];
            $sigBlocks[]=$block;
            $sigHeight=max($sigHeight, count($block[0])*11+34+count($block[1])*11+count($block[2])*10);
        }
        $sigDate=lb_pdf_wrap(implode(', ',array_filter([$s['pdf_city'],$s['pdf_sign_date']],static fn($v)=>$v!=='')),360,9);
        $sigHeight+=count($sigDate)*11+12;
    }
    $bottom=$footerTop-9-$sigHeight;
    if($bottom-$start<24)throw new RuntimeException('Header/footer terlalu panjang. Persingkat isian laporan.');
    $pages=[]; $content=$header; $cursor=$start; $font=8; $lineH=10; $pad=4;
    $newPage=static function() use (&$pages,&$content,&$cursor,$header,$start){$pages[]=$content;$content=$header;$cursor=$start;};
    $draw=static function(array $cells,int $offset,int $count,int $index)use(&$content,&$cursor,$cols,$left,$font,$lineH,$pad){
        $h=$count*$lineH+2*$pad;$x=$left;
        if($index%2===0)$content.="0.97 0.98 0.99 rg\n".lb_pdf_rect($left,$cursor,array_sum($cols),$h,'f');
        $content.="0.65 0.70 0.74 RG 0.35 w 0.10 0.16 0.22 rg\n";
        foreach($cols as $i=>$w){$content.=lb_pdf_rect($x,$cursor,$w,$h);for($j=0;$j<$count;$j++){if(isset($cells[$i][$offset+$j]))$content.=lb_pdf_text($x+3,$cursor+$pad+8+$j*$lineH,$cells[$i][$offset+$j],$font,false,$i===0?'center':'left',$w-6);}$x+=$w;}
        $cursor+=$h;
    };
    if(!$rows){$content.=lb_pdf_rect($left,$cursor,array_sum($cols),24).lb_pdf_text($left,$cursor+15,'Tidak ada data pada filter tersebut.',9,false,'center',array_sum($cols));$cursor+=24;}
    foreach($rows as $index=>$row){
        $cells=[];foreach($cols as $i=>$w)$cells[]=lb_pdf_wrap(lb_pdf_encode($row[$i]??''),$w-6,$font);
        $total=max($minRowLines,max(array_map('count',$cells)));$offset=0;
        // Keep a normal row whole whenever it fits on an empty page.
        if($total*$lineH+2*$pad<=$bottom-$start && $cursor+$total*$lineH+2*$pad>$bottom)$newPage();
        while($offset<$total){$fit=(int)floor(($bottom-$cursor-2*$pad)/$lineH);if($fit<1){$newPage();$fit=(int)floor(($bottom-$cursor-2*$pad)/$lineH);if($fit<1)throw new RuntimeException('Header/footer terlalu panjang.');}
            $take=min($fit,$total-$offset);$draw($cells,$offset,$take,$index);$offset+=$take;if($offset<$total)$newPage();
        }
    }
    $pages[]=$content; $n=count($pages);
    foreach($pages as $i=>&$p){
        $p.="0.10 0.16 0.22 rg 0.55 0.60 0.65 RG 0.5 w\n";
        if($i===$n-1 && $sigBlocks){
            $sy=$bottom+13; foreach($sigDate as $j=>$l)$p.=lb_pdf_text(430,$sy+$j*11,$l,9,false,'center',360);
            $sy+=count($sigDate)*11;
            foreach($sigBlocks as $k=>[$roles,$names,$ids]){
                $sx=$k===0?50:430; $yy=$sy;
                foreach($roles as $l){$p.=lb_pdf_text($sx,$yy,$l,9,true,'center',360);$yy+=11;}
                // Blank space for handwritten signature; not a digital signature.
                $yy+=28;$p.=lb_pdf_line($sx+80,$yy-5,$sx+280,$yy-5);
                foreach($names as $l){$p.=lb_pdf_text($sx,$yy+6,$l,9,true,'center',360);$yy+=11;}
                foreach($ids as $l){$p.=lb_pdf_text($sx,$yy+6,$l,8,false,'center',360);$yy+=10;}
            }
        }
        $p.=lb_pdf_line($left,$footerTop,817,$footerTop);
        foreach($note as $j=>$l)$p.=lb_pdf_text($left,$footerTop+11+$j*10,$l,8);
        $p.=lb_pdf_text(665,$footerTop+11,'Halaman '.($i+1).' / '.$n,8,true,'right',152);
    }unset($p);
    // Valid object tree, with a real /Parent for every Page and exact xref offsets.
    $objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',2=>'',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',4=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];
    $imageRefs=[];
    foreach(['LogoLeft'=>$logo,'LogoRight'=>$logoRight] as $name=>$image){
        if(!$image)continue;
        $iid=count($objects)+1;$bytes=$image['bytes'];$color=$image['channels']===1?'DeviceGray':'DeviceRGB';
        $objects[$iid]='<< /Type /XObject /Subtype /Image /Width '.$image['width'].' /Height '.$image['height'].' /ColorSpace /'.$color.' /BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($bytes)." >>\nstream\n".$bytes."\nendstream";
        $imageRefs[]='/'.$name.' '.$iid.' 0 R';
    }
    $imageResource=$imageRefs?' /XObject << '.implode(' ',$imageRefs).' >>':'';
    $kids=[];foreach($pages as $p){$cid=count($objects)+1;$objects[$cid]='<< /Length '.strlen($p)." >>\nstream\n".$p.'endstream';$pid=count($objects)+1;$kids[]=$pid.' 0 R';$objects[$pid]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 841.89 595.28] /Resources << /Font << /F1 3 0 R /F2 4 0 R >>'.$imageResource.' >> /Contents '.$cid.' 0 R >>';}
    $objects[2]='<< /Type /Pages /Kids ['.implode(' ',$kids).'] /Count '.$n.' >>';
    $pdf="%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";$offsets=[];
    foreach($objects as $id=>$obj){$offsets[$id]=strlen($pdf);$pdf.="$id 0 obj\n$obj\nendobj\n";}
    $xref=strlen($pdf);$pdf.="xref\n0 ".(count($objects)+1)."\n0000000000 65535 f \n";
    foreach($offsets as $off)$pdf.=sprintf("%010d 00000 n \n",$off);
    return $pdf."trailer\n<< /Size ".(count($objects)+1)." /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
}
