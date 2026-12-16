const {chromium}=require('playwright');const path=require('path');
(async()=>{const b=await chromium.launch();
for(const [f,h] of [['publicacion',1350],['historia',1920]]){
const p=await b.newPage({viewport:{width:1080,height:h},deviceScaleFactor:1});
await p.goto('file://'+path.join(__dirname,f+'.html'));await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(400);
await p.screenshot({path:path.join(__dirname,f+'.jpg'),type:'jpeg',quality:92});await p.close();}
await b.close();})();
