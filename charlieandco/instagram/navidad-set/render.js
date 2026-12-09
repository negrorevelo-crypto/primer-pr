const {chromium}=require('playwright');const path=require('path');
(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:1080,height:1350},deviceScaleFactor:1});
await p.goto('file://'+path.join(__dirname,'fuente.html'));await p.waitForTimeout(500);await p.evaluate(()=>document.fonts.ready);
await p.screenshot({path:path.join(__dirname,'publicacion.jpg'),type:'jpeg',quality:92});await b.close();})();
