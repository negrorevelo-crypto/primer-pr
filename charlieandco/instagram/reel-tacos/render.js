// Reel de tacos: node render.js  -> reel.mp4 (sin música) + fotogramas/01..13.jpg
const {chromium}=require('playwright');const path=require('path');const fs=require('fs');const {execSync}=require('child_process');
const FPS=30, OUT=__dirname, TMP=process.env.REEL_TMP||'/tmp/reel-frames';
(async()=>{
  fs.rmSync(TMP,{recursive:true,force:true});fs.mkdirSync(TMP,{recursive:true});fs.mkdirSync(path.join(OUT,'fotogramas'),{recursive:true});
  const b=await chromium.launch();const p=await b.newPage({viewport:{width:1080,height:1920},deviceScaleFactor:1});
  await p.goto('file://'+path.join(__dirname,'fuente.html'));await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(600);
  const total=await p.evaluate(()=>TOTAL), n=Math.round(total*FPS);
  for(let i=0;i<n;i++){await p.evaluate(t=>setTime(t),i/FPS);
    await p.screenshot({path:path.join(TMP,`f${String(i).padStart(4,'0')}.jpg`),type:'jpeg',quality:92});}
  // fotogramas fijos: cada lámina con el texto ya entrado
  const marcas=await p.evaluate(()=>window.MARCAS);
  for(const [i,t] of marcas.entries()){await p.evaluate(t=>setTime(t),t);
    await p.screenshot({path:path.join(OUT,'fotogramas',`${String(i+1).padStart(2,'0')}.jpg`),type:'jpeg',quality:93});}
  await b.close();
  execSync(`ffmpeg -y -loglevel error -framerate ${FPS} -i ${TMP}/f%04d.jpg -c:v libx264 -preset slow -crf 21 -pix_fmt yuv420p -movflags +faststart "${path.join(OUT,'reel.mp4')}"`);
  console.log('listo',n,'cuadros',total+'s');
})();
