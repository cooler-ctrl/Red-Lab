(function(){
 'use strict';
 const meta=document.querySelector('meta[name="redlab-language"]');if(!meta)return;
 const lang=meta.content, base=meta.dataset.base;
 let messages={},lower=new Map();
 const normalize=s=>String(s).trim().replace(/\s+/g,' ');
 window.redlabLanguage=lang;
 function translate(value){
  if(typeof value!=='string')return value;
  const key=normalize(value),entry=messages[key]||lower.get(key.toLocaleLowerCase('sq'));
  if(entry){
   let result=entry[lang];
   if(key===result)return value;
   const leading=value.match(/^\s*/)[0],trailing=value.match(/\s*$/)[0];
   return leading+result+trailing;
  }
  if(lang==='en'){
   const segments=key.split(' · ');
   if(segments.length>1){
    const translated=segments.map(translate);
    if(translated.some((v,i)=>v!==segments[i]))return value.replace(key,translated.join(' · '));
   }
   let prefix=key.match(/^(\d+\.\s+|Përparimi:\s*)(.+)$/);
   if(prefix){const tail=translate(prefix[2]),label=prefix[1].startsWith('Përparimi:')?'Progress: ':prefix[1];
    if(tail!==prefix[2]||label!==prefix[1])return value.replace(key,label+tail);
   }
   let m=key.match(/^Cili është hapi i përshtatshëm për (.+)\?$/);
   if(m)return 'What is the appropriate step for '+m[1]+'?';
   const patterns=[
    [/^(.+): IP e dyfishtë me (.+)\.$/,'$1: duplicate IP with $2.'],
    [/^(.+): VLAN jo i vlefshëm\.$/,'$1: invalid VLAN.'],
    [/^(.+): VLAN të ndryshme\.$/,'$1: different VLANs.'],
    [/^(.+): gateway jo i vlefshëm\.$/,'$1: invalid gateway.'],
    [/^(.+): IP jo e vlefshme\.$/,'$1: invalid IP address.'],
    [/^(.+): subnet mask jo e vlefshme\.$/,'$1: invalid subnet mask.'],
    [/^(.+): tejkalim i porteve\.$/,'$1: port capacity exceeded.'],
    [/^(\d+) rezultate$/,'$1 results'],
    [/^(\d+) mësime · zgjidh një mësim për të filluar$/,'$1 lessons · choose a lesson to start'],
    [/^(\d+) minuta$/,'$1 minutes'],
    [/^(\d+) mësime$/,'$1 lessons'],
    [/^(\d+) \/ (\d+) mësime$/,'$1 / $2 lessons'],
    [/^\/ (\d+) mësime$/,'/ $1 lessons'],
    [/^(\d+) nga (\d+) mësime$/,'$1 of $2 lessons'],
    [/^(\d+) misione$/,'$1 missions'],
    [/^(\d+) kuize të kaluara$/,'$1 quizzes passed'],
    [/^(\d+) projekte$/,'$1 projects']
   ];
   for(const [pattern,replacement] of patterns)if(pattern.test(key))return key.replace(pattern,replacement);
  }
  return value;
 }
 window.redlabT=translate;
 function place(){
  const form=document.querySelector('.language-switch');if(!form)return;
  const host=document.querySelector('.editor-topbar .topbar-right')||document.querySelector('.topbar-right')||
    document.querySelector('.home-nav')||document.querySelector('.auth-shell');
  if(host){host.prepend(form);form.classList.add('is-placed');}
  form.querySelector('select').addEventListener('change',()=>form.requestSubmit());
  form.classList.add('is-ready');
 }
 function ignored(el){
  return !el||!!el.closest('script,style,textarea,pre,code,input,[contenteditable], [data-no-translate], .topo-node-label, .user-name, #projectName, #builderJson');
 }
 function visit(node){
  if(node.nodeType===Node.TEXT_NODE){
   if(ignored(node.parentElement))return;
   const value=translate(node.nodeValue);if(value!==node.nodeValue){
    const option=node.parentElement?.closest('option');
    if(option&&!option.hasAttribute('value'))option.setAttribute('value',option.value);
    node.nodeValue=value;
   }
  }else if(node.nodeType===Node.ELEMENT_NODE){
   if(ignored(node))return;
   for(const attr of ['title','placeholder','aria-label','alt']){
    if(node.hasAttribute(attr)){const v=node.getAttribute(attr),t=translate(v);if(t!==v)node.setAttribute(attr,t);}
   }
   for(const child of [...node.childNodes])visit(child);
  }
 }
 place();
 fetch(base+'/assets/i18n/messages.json?v='+meta.dataset.version).then(r=>r.json()).then(data=>{
  messages=data;
  for(const [key,value] of Object.entries(data)){
   const k=key.toLocaleLowerCase('sq');if(!lower.has(k))lower.set(k,value);
  }
  visit(document.body);
  const observer=new MutationObserver(records=>{
   for(const r of records){
    if(r.type==='characterData')visit(r.target);
    else if(r.type==='attributes')visit(r.target);
    else for(const n of r.addedNodes)visit(n);
   }
  });
  observer.observe(document.body,{subtree:true,childList:true,characterData:true,attributes:true,attributeFilter:['title','placeholder','aria-label','alt']});
 }).catch(()=>{});
})();
