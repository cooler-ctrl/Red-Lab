/* Educational, deterministic scenarios. No sockets, payloads or network traffic. */
(function(root,factory){const api=factory();if(typeof module==='object'&&module.exports)module.exports=api;else root.RedLabScenarios=api;})(globalThis,()=>{
 'use strict';
 const categories=[
  {id:'availability',icon:'fas fa-gauge-high',sq:'Disponueshmëria',en:'Availability'},
  {id:'identity',icon:'fas fa-id-card',sq:'Identiteti dhe sesionet',en:'Identity and sessions'},
  {id:'network',icon:'fas fa-network-wired',sq:'Rrjeti dhe Wi-Fi',en:'Network and Wi-Fi'},
  {id:'application',icon:'fas fa-window-maximize',sq:'Aplikacionet web',en:'Web applications'},
  {id:'discovery',icon:'fas fa-magnifying-glass',sq:'Zbulimi',en:'Discovery'}
 ];
 // id, category, English label, Albanian label, condition, blocking controls, expected impact
 const rows=[
  ['ping_flood','availability','ICMP Flood','ICMP Flood','any',['firewall','ips'],'icmp_load'],
  ['syn_flood','availability','SYN Flood','SYN Flood','tcp',['firewall','ips'],'connection_load'],
  ['udp_flood','availability','UDP Flood','UDP Flood','udp',['firewall','ips'],'udp_load'],
  ['http_flood','availability','HTTP Flood','HTTP Flood','web',['ips'],'web_load'],
  ['dns_flood','availability','DNS Query Flood','DNS Query Flood','dns',['ips'],'dns_load'],
  ['connection_exhaustion','availability','Connection Exhaustion','Shterimi i lidhjeve','tcp',['ips'],'connection_load'],
  ['bandwidth_saturation','availability','Bandwidth Saturation','Ngopja e lidhjes','any',[],'link_load'],
  ['brute_force','identity','Brute Force','Brute Force','auth',['ips'],'auth_failures'],
  ['password_spray','identity','Password Spraying','Password Spraying','auth',['ips'],'auth_failures'],
  ['credential_stuffing','identity','Credential Stuffing','Credential Stuffing','auth',['ips'],'auth_failures'],
  ['session_hijack','identity','Session Hijacking','Marrja e sesionit','web',['encryption','ips'],'session_risk'],
  ['token_misuse','identity','Token Misuse','Keqpërdorimi i tokenit','web',['session_protection'],'session_risk'],
  ['account_lockout','identity','Account Lockout','Bllokimi i llogarisë','auth',[],'lockout'],
  ['dns_spoof','network','DNS Spoofing','DNS Spoofing','dns',['ips'],'dns_integrity'],
  ['arp_spoof','network','ARP Spoofing','ARP Spoofing','local',['ips'],'local_integrity'],
  ['mitm','network','Man-in-the-Middle','Ndërmjetësimi i trafikut','local',['encryption','ips'],'traffic_integrity'],
  ['dhcp_spoof','network','DHCP Spoofing','DHCP Spoofing','local',['ips'],'address_integrity'],
  ['vlan_misconfig','network','VLAN Misconfiguration','Konfigurim i gabuar VLAN','local',['acl'],'address_integrity'],
  ['route_instability','network','Route Instability','Paqëndrueshmëri e rutës','router',[],'link_load'],
  ['dns_cache','network','DNS Cache Poisoning','Helmimi i DNS cache','dns',['ips'],'dns_integrity'],
  ['rogue_ap','network','Rogue Access Point','Pikë aksesi e paautorizuar','wifi',['wifi_security'],'wifi_risk'],
  ['sql_injection','application','SQL Injection','SQL Injection','web',['ips'],'data_risk'],
  ['xss','application','Cross-Site Scripting','Cross-Site Scripting','web',['ips'],'browser_risk'],
  ['csrf','application','Cross-Site Request Forgery','Cross-Site Request Forgery','web',['ips'],'session_risk'],
  ['path_traversal','application','Path Traversal','Path Traversal','web',['ips'],'file_risk'],
  ['file_upload','application','Insecure File Upload','Ngarkim i pasigurt i skedarëve','web',['ips'],'file_risk'],
  ['port_scan','discovery','Port Scan','Port Scan','any',['firewall','ips'],'service_discovery']
 ];
 const impacts={
  icmp_load:['Ngarkesë virtuale në përgjigjet ICMP.','Virtual load on ICMP responses.'],
  connection_load:['Presion virtual mbi kapacitetin e lidhjeve.','Virtual pressure on connection capacity.'],
  udp_load:['Ngarkesë virtuale mbi shërbimin UDP.','Virtual load on the UDP service.'],
  web_load:['Ngarkesë virtuale mbi shërbimin web.','Virtual load on the web service.'],
  dns_load:['Ngarkesë virtuale mbi shërbimin DNS.','Virtual load on the DNS service.'],
  link_load:['Ngopje e simuluar e kapacitetit të lidhjes.','Simulated saturation of link capacity.'],
  auth_failures:['Ngjarje virtuale të përsëritura të autentikimit.','Repeated virtual authentication events.'],
  session_risk:['Rrezik i simuluar për integritetin e sesionit.','Simulated risk to session integrity.'],
  lockout:['Bllokim i simuluar i llogarisë.','Simulated account lockout.'],
  dns_integrity:['Rrezik i simuluar për përgjigjet DNS.','Simulated risk to DNS responses.'],
  local_integrity:['Rrezik i simuluar për trafikun lokal.','Simulated risk to local traffic.'],
  traffic_integrity:['Rrezik i simuluar për konfidencialitetin e trafikut.','Simulated risk to traffic confidentiality.'],
  address_integrity:['Rrezik i simuluar për caktimin e adresave.','Simulated risk to address assignment.'],
  wifi_risk:['Rrezik i simuluar për lidhjen pa tela.','Simulated risk to wireless association.'],
  data_risk:['Rrezik i simuluar për të dhënat e aplikacionit.','Simulated risk to application data.'],
  browser_risk:['Rrezik i simuluar në shfletues.','Simulated browser-side risk.'],
  file_risk:['Rrezik i simuluar për skedarët.','Simulated risk to files.'],
  service_discovery:['Inventar virtual i porteve.','Virtual port inventory.']
 };
 const scenarios=rows.map(([id,category,en,sq,condition,blocks,impact])=>({id,category,en,sq,condition,blocks,impact}));
 const byId=new Map(scenarios.map(s=>[s.id,s]));
 const requirements={
  any:['Kërkon rrugë virtuale mes pajisjeve.','Requires a virtual route between devices.'],
  tcp:['Kërkon shërbim TCP aktiv në objektiv.','Requires an active TCP service on the target.'],
  udp:['Kërkon shërbim UDP aktiv në objektiv.','Requires an active UDP service on the target.'],
  web:['Kërkon shërbim HTTP ose HTTPS në objektiv.','Requires HTTP or HTTPS on the target.'],
  dns:['Kërkon shërbim DNS në objektiv.','Requires DNS on the target.'],
  auth:['Kërkon shërbim autentikimi në objektiv.','Requires an authentication service on the target.'],
  local:['Kërkon lidhje lokale në të njëjtin VLAN.','Requires local connectivity in the same VLAN.'],
  router:['Kërkon një router virtual si objektiv.','Requires a virtual router as the target.'],
  wifi:['Kërkon pikë aksesi virtuale dhe klient Wi-Fi brenda rrezes.','Requires a virtual access point and a Wi-Fi client within range.']
 };
 function matches(condition,target,net,scan){
  const services=net.services(target.services);
  const has=(proto,ports)=>[...services.keys()].some(k=>{const [p,n]=k.split(':');return p===proto&&(!ports||ports.includes(Number(n)))&&scan.get(p,Number(n))?.state==='OPEN';});
  switch(condition){
   case 'tcp':return has('tcp');
   case 'udp':return has('udp');
   case 'web':return has('tcp',[80,443,8080,8443]);
   case 'dns':return has('udp',[53])||has('tcp',[53]);
   case 'auth':return has('tcp',[22,443,3389]);
   default:return true;
  }
 }
 function run(id,devices,connections,from,to,controls,net,severity='medium',catalog=[]){
  const scenario=byId.get(id), source=devices.find(d=>d.id===from),target=devices.find(d=>d.id===to);
  const fail=reason=>({status:'unavailable',reason,path:[]});
  if(!scenario||!source||!target||from===to)return fail('selection');
  const route=net.routeBetween(devices,connections,from,to);
  if(route.ok&&id==='ping_flood'&&!net.evaluate(devices,route.path,'icmp').ok)
   return {status:'blocked',blockedBy:['firewall'],detected:false,path:route.path};
  if(!route.ok)return fail('route');
  if(scenario.condition==='local'){
   if((Number(source.vlan)||1)!==(Number(target.vlan)||1)||!net.layer2(devices.filter(d=>d.powered!==false),connections,from,to,Number(source.vlan)||1))return fail('local');
  }
  if(scenario.condition==='router'&&target.type!=='router')return fail('router');
  if(scenario.condition==='wifi'){
   const ap=source.type==='accesspoint'||source.type==='router'&&source.model==='router_home';
   if(!ap||!source.wifiEnabled||!target.wifiEnabled||!['pc','laptop'].includes(target.type)||
      Math.hypot(source.x-target.x,source.y-target.y)>Number(source.range||200))return fail('wifi');
  }
  const scan=net.portScan(devices,connections,from,to);
  if(!matches(scenario.condition,target,net,scan))return fail('service');
  const active=new Set(controls||[]),blockedBy=scenario.blocks.filter(c=>active.has(c));
  // A simplified training threshold for observable events, not a real IDS prediction.
  const level=['low','medium','high','critical'].includes(severity)?severity:'medium';
  const quiet=['session_hijack','token_misuse','sql_injection','xss','csrf','path_traversal','file_upload','dns_cache'];
  const matchesTarget=t=>t==='*'||t===id||t==='category:'+scenario.category;
  const extras=catalog.filter(c=>c.mode!=='legacy'&&active.has(c.id)&&c.targets.some(matchesTarget));
  const mitigatedBy=[],detectedBy=[];
  for(const c of extras){
   if(c.mode==='block'&&!blockedBy.includes(c.id))blockedBy.push(c.id);
   if(c.mode==='mitigate')mitigatedBy.push(c.id);
   if(c.mode==='detect' && (c.id!=='alert_correlation'||['high','critical'].includes(level)) &&
      (c.id!=='anomaly_detection'||level!=='low'))detectedBy.push(c.id);
  }
  if(active.has('ids')&&(!quiet.includes(id)||['high','critical'].includes(level)))detectedBy.push('ids');
  const detected=blockedBy.length>0||detectedBy.length>0;
  return {status:blockedBy.length?'blocked':mitigatedBy.length?'mitigated':detected?'detected':'simulated',
   path:route.path,blockedBy,mitigatedBy,detectedBy,detected,impact:scenario.impact,severity:level};
 }
 return {categories,scenarios,requirements,impacts,run};
});
