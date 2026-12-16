// Arma qr-celular.png (para guardar en el celular) y ../public/tarjeta/vista-previa.jpg (WhatsApp).
// También toma capturas de la tarjeta en celular y computador. Uso: node render.js
const {chromium}=require('playwright');const path=require('path');
(async()=>{const b=await chromium.launch();
let p=await b.newPage({viewport:{width:1080,height:1920}});
await p.goto('file://'+path.join(__dirname,'celular.html'));await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(300);
await p.screenshot({path:path.join(__dirname,'qr-celular.png')});await p.close();
p=await b.newPage({viewport:{width:1200,height:630}});
await p.goto('file://'+path.join(__dirname,'vista-previa.html'));await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(300);
await p.screenshot({path:path.join(__dirname,'../public/tarjeta/vista-previa.jpg'),type:'jpeg',quality:88});await p.close();
const tarjeta='file://'+path.join(__dirname,'../public/tarjeta/index.html');
for(const [n,o] of [['captura-celular',{viewport:{width:375,height:812},deviceScaleFactor:2,isMobile:true}],['captura-computador',{viewport:{width:1280,height:900},deviceScaleFactor:1}]]){
p=await b.newPage(o);await p.goto(tarjeta);await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(300);
await p.screenshot({path:path.join(__dirname,n+'.png'),fullPage:true});await p.close();}
await b.close();})();
