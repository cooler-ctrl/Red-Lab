/* Virtual Ethernet, Wi-Fi association and one-hop routing. No network I/O. */
(function(root,factory){const api=factory();if(typeof module==='object'&&module.exports)module.exports=api;else root.RedLabNetwork=api;})(globalThis,()=>{
 'use strict';
 const ip=s=>{if(typeof s!=='string'||!/^\d{1,3}(\.\d{1,3}){3}$/.test(s))return null;
  const a=s.split('.').map(Number);return a.some(n=>n>255)?null:a.reduce((n,v)=>(n*256+v)>>>0,0);};
 const mask=s=>{const n=ip(s);return n!==null&&/^1*0*$/.test(n.toString(2).padStart(32,'0'))?n:null;};
 const same=(a,b,m)=>((a&m)>>>0)===((b&m)>>>0);
 const vlan=d=>Number(d.vlan)||1;
 function portVlans(d){const map={};for(const part of String(d.portVlans||'').split(',')){
  const [p,v]=part.trim().split(':').map(Number);if(Number.isInteger(p)&&p>=1&&p<=d.ports&&Number.isInteger(v)&&v>=1&&v<=4094)map[p]=v;
 }return map;}
 function interfaces(d){
  const list=[{ip:d.ip||'',subnet:d.subnet||'',vlan:vlan(d),port:0}];
  const used=new Set();
  for(const line of String(d.interfaces||'').split(/\n/)){
   const [p,address,sub,v]=line.split(',').map(s=>s.trim());const port=Number(p),tag=Number(v);
   if(port>=1&&port<=d.ports&&!used.has(port)&&ip(address)!==null&&mask(sub)!==null&&tag>=1&&tag<=4094){
    used.add(port);list.push({ip:address,subnet:sub,vlan:tag,port});
   }
  }return list;
 }
 function portVlan(d,p){
  if(['router','firewall'].includes(d.type)){const i=interfaces(d).find(x=>x.port===Number(p));if(i)return i.vlan;}
  if(d.type==='switch')return portVlans(d)[p]||vlan(d);
  return vlan(d);
 }
 function radio(d){return d.powered!==false&&!!d.wifiEnabled;}
 function wirelessLinks(devices){
  const aps=devices.filter(d=>radio(d)&&(d.type==='accesspoint'||d.type==='router'&&d.model==='router_home'));
  const clients=devices.filter(d=>radio(d)&&['laptop','pc'].includes(d.type));
  const links=[];
  for(const c of clients){
   const choices=aps.filter(a=>a.ssid&&a.ssid===c.ssid&&vlan(a)===vlan(c)&&Math.hypot(a.x-c.x,a.y-c.y)<=Number(a.range||200))
    .sort((a,b)=>Math.hypot(a.x-c.x,a.y-c.y)-Math.hypot(b.x-c.x,b.y-c.y));
   if(choices.length)links.push({from:c.id,to:choices[0].id,type:'wifi'});
  }return links;
 }
 function layer2(devices,connections,from,to,tag,routerPort=null){
  if(from===to)return [from];
  const by=new Map(devices.map(d=>[d.id,d])); const links=[...connections.filter(c=>c.type!=='wifi'),...wirelessLinks(devices)];
  const q=[[from]],seen=new Set([from]);
  while(q.length){
   const path=q.shift(),id=path[path.length-1],d=by.get(id);if(!d)continue;
   if(id!==from&&!['switch','accesspoint','firewall'].includes(d.type)&&!(d.type==='router'&&d.model==='router_home'))continue;
   for(const c of links){
    let next,port,other;
    if(c.from===id){next=c.to;port=c.portFrom;other=c.portTo;}
    else if(c.to===id){next=c.from;port=c.portTo;other=c.portFrom;}else continue;
    const n=by.get(next);if(!n||seen.has(next))continue;
    if(c.type!=='wifi'&&(portVlan(d,port)!==tag||portVlan(n,other)!==tag))continue;
    if(c.type==='wifi'&&(vlan(d)!==tag||vlan(n)!==tag))continue;
    if(routerPort&&((id===from&&['router','firewall'].includes(d.type)&&Number(port)!==routerPort.from&&routerPort.from)||
       (next===to&&['router','firewall'].includes(n.type)&&Number(other)!==routerPort.to&&routerPort.to)))continue;
    const p=[...path,next];if(next===to)return p;seen.add(next);q.push(p);
   }
  }return null;
 }
 function routeBetween(devices,connections,from,to){
  devices=devices.filter(d=>d.powered!==false);
  const a=devices.find(d=>d.id===from),b=devices.find(d=>d.id===to);
  const fail=reason=>({ok:false,reason});
  if(!a||!b||a===b)return fail('Zgjidh dy pajisje të ndryshme.');
  if(a.type==='switch'||b.type==='switch')return fail('Zgjidh pajisje fundore ose router.');
  const ai=ip(a.ip),bi=ip(b.ip),am=mask(a.subnet),bm=mask(b.subnet);
  if([ai,bi,am,bm].some(v=>v===null))return fail('Kontrollo IP dhe subnet mask.');
  if(ai===bi)return fail('Adresat IP janë të njëjta.');
  if(vlan(a)===vlan(b)&&same(ai,bi,am)&&same(ai,bi,bm)){
   const path=layer2(devices,connections,from,to,vlan(a));return path?{ok:true,path}:fail('Mungon lidhja Ethernet/Wi-Fi në VLAN-in e pajisjeve.');
  }
  const gatewayA=ip(a.gateway),gatewayB=ip(b.gateway);
  if(gatewayA===null||!same(ai,gatewayA,am))return fail('Gateway i burimit mungon ose është jashtë subnet-it.');
  for(const r of devices.filter(d=>d.type==='router'||d.type==='firewall')){
   const ins=interfaces(r),src=ins.find(i=>ip(i.ip)===gatewayA&&i.vlan===vlan(a));
   const dst=ins.find(i=>i.vlan===vlan(b)&&ip(i.ip)!==null&&mask(i.subnet)!==null&&same(ip(i.ip),bi,mask(i.subnet)));
   if(!src||!dst)continue;
   if(b.id!==r.id&&(gatewayB!==ip(dst.ip)||!same(bi,gatewayB,bm)))continue;
   const p1=layer2(devices,connections,from,r.id,src.vlan,{to:src.port});
   const p2=layer2(devices,connections,r.id,to,dst.vlan,{from:dst.port});
   if(p1&&p2)return {ok:true,path:[...p1,...p2.slice(1)]};
  }
  return fail('Nuk ka rrugë përmes gateway. Kontrollo lidhjet, VLAN dhe ndërfaqet e routerit.');
 }
 // Ordered policies are evaluated only on firewalls actually traversed.
 function addressMatch(pattern,address){
  if(pattern==='*')return true;
  const [network,bits='32']=pattern.split('/');
  const prefix=Number(bits)===0?0:0xffffffff<<(32-Number(bits));
  return same(ip(network),ip(address),prefix);
 }
 function validPolicy(rows){
  const address=v=>typeof v==='string'&&(v==='*'||(!/(^|\.)0[0-9]/.test(v)&&/^[0-9.]+(?:\/(?:[0-9]|[12][0-9]|3[0-2]))?$/.test(v)&&ip(v.split('/')[0])!==null));
  return Array.isArray(rows)&&rows.length<=64&&rows.every(r=>r&&typeof r.enabled==='boolean'&&
   address(r.src)&&address(r.dst)&&['any','tcp','udp','icmp'].includes(r.proto)&&
   ['allow','deny','reject'].includes(r.action)&&Number.isInteger(r.port)&&r.port>=0&&r.port<=65535&&
   (!r.port||['tcp','udp'].includes(r.proto)));
 }
 function evaluate(devices,path,proto,port=0){
  const source=devices.find(d=>d.id===path[0]),target=devices.find(d=>d.id===path[path.length-1]);
  const decisions=[];
  for(const id of path.slice(1)){
   const fw=devices.find(d=>d.id===id);
   if(fw.type!=='firewall')continue;
   const rules=fw.policy||[];
   const index=rules.findIndex(r=>r.enabled&&(r.proto==='any'||r.proto===proto)&&(!r.port||r.port===port)
       &&addressMatch(r.src,source.ip)&&addressMatch(r.dst,target.ip));
   const action=index<0?(fw.defaultAction||'allow'):rules[index].action;
   decisions.push({id,name:fw.name,rule:index+1,action});
   if(action!=='allow')return {ok:false,action,decisions,reason:'Firewall · '+fw.name+' · '+(index<0?'Default':'#'+(index+1))+' · '+action.toUpperCase()};
  }
  return {ok:true,decisions};
 }
 function ping(devices,connections,from,to){
  const route=routeBetween(devices,connections,from,to);
  return route.ok?{...route,...evaluate(devices,route.path,'icmp')}:route;
 }
 // Services and packet-filter rules describe only the virtual devices.
 function services(text){
  const map=new Map();
  for(const line of String(text||'').split(/\n/)){
   const [proto,number,...label]=line.trim().split(',').map(s=>s.trim());
   const p=Number(number), protocol=String(proto||'').toLowerCase();
   if(['tcp','udp'].includes(protocol)&&/^\d+$/.test(number||'')&&p>=1&&p<=65535)
    map.set(protocol+':'+p,label.join(',').slice(0,60)||'Service');
  }return map;
 }
 function rules(text){
  const list=[];
  for(const line of String(text||'').split(/\n/)){
   const [proto,number,action]=line.trim().toLowerCase().split(',').map(s=>s.trim());
   if(!['tcp','udp','any'].includes(proto)||!['allow','filter','reject'].includes(action))continue;
   const p=number==='*'?0:Number(number);
   if(number==='*'||(/^\d+$/.test(number||'')&&p>=1&&p<=65535))list.push({proto,port:p,action});
  }return list;
 }
 function portScan(devices,connections,from,to){
  const route=routeBetween(devices,connections,from,to);
  if(!route.ok)return {reachable:false,reason:route.reason};
  const target=devices.find(d=>d.id===to), listeners=services(target.services);
  const filters=route.path.slice(1).map(id=>devices.find(d=>d.id===id))
   .filter(d=>d&&(d.id===to||['router','firewall'].includes(d.type)))
   .map(d=>({name:d.name,rules:rules(d.portRules)}));
  const source=devices.find(d=>d.id===from);
  const policies=route.path.slice(1).map(id=>devices.find(d=>d.id===id)).filter(d=>d.type==='firewall').map(fw=>({
   name:fw.name,fallback:fw.defaultAction||'allow',
   rows:(fw.policy||[]).map((r,i)=>({...r,index:i+1})).filter(r=>r.enabled&&addressMatch(r.src,source.ip)&&addressMatch(r.dst,target.ip))
  }));
  function get(protocol,port){
   if(!['tcp','udp'].includes(protocol)||!Number.isInteger(port)||port<0||port>65535)return null;
   if(port===0)return {protocol,port,state:'CLOSED',service:'Reserved',reason:'Port i rezervuar'};
   for(const fw of policies){
    const match=fw.rows.find(r=>(r.proto==='any'||r.proto===protocol)&&(!r.port||r.port===port));
    const action=match?.action||fw.fallback;
    if(action!=='allow')return {protocol,port,state:action==='reject'?'CLOSED':'FILTERED',service:'',reason:'Firewall · '+fw.name+' · '+(match?'#'+match.index:'Default')+' · '+action.toUpperCase()};
   }
   for(const f of filters){
    const rule=f.rules.find(r=>(r.proto==='any'||r.proto===protocol)&&(!r.port||r.port===port));
    if(rule&&rule.action!=='allow')return {protocol,port,state:rule.action==='filter'?'FILTERED':'CLOSED',service:'',reason:'Rregull te '+f.name};
   }
   const service=listeners.get(protocol+':'+port);
   return {protocol,port,state:service?'OPEN':'CLOSED',service:service||'',reason:service?'Shërbim virtual aktiv':'Pa shërbim virtual aktiv'};
  }
  return {reachable:true,path:route.path,get};
 }
 return {validPolicy,evaluate,routeBetween,ip,mask,same,interfaces,portVlans,wirelessLinks,layer2,ping,services,rules,portScan};
});
