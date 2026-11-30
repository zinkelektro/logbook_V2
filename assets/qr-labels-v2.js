(() => {
  const ns='http://www.w3.org/2000/svg';
  let failures=0;
  const labels=document.querySelectorAll('.qr-symbol');
  for (const node of labels) {
    try {
      const matrix=window.LabQrMatrix(node.dataset.code);
      const dim=matrix.length+8;
      const svg=document.createElementNS(ns,'svg');
      svg.setAttribute('viewBox',`0 0 ${dim} ${dim}`); svg.setAttribute('role','img'); svg.setAttribute('aria-label','QR '+node.dataset.code);
      svg.setAttribute('shape-rendering','crispEdges');
      const bg=document.createElementNS(ns,'rect'); bg.setAttribute('width',dim); bg.setAttribute('height',dim); bg.setAttribute('fill','white'); svg.appendChild(bg);
      const path=document.createElementNS(ns,'path'); let d='';
      matrix.forEach((row,y)=>row.forEach((dark,x)=>{if(dark)d+=`M${x+4} ${y+4}h1v1h-1z`;}));
      path.setAttribute('d',d); path.setAttribute('fill','black'); svg.appendChild(path); node.appendChild(svg);
    } catch(e) { failures++; node.textContent='QR gagal dibuat'; }
  }
  const btn=document.getElementById('print-labels');
  btn.hidden=labels.length===0 || failures>0;
  document.getElementById('label-status').textContent=failures ? `${failures} QR gagal dibuat. Periksa kode sebelum mencetak.` : `${labels.length} label siap dicetak.`;
  btn.addEventListener('click',e=>{
    if(!navigator.userAgent.includes('LabLogbookNativeQR/2')) { e.preventDefault(); window.print(); }
  });
})();
