const assert=require('node:assert/strict');
const net=require('../assets/js/network-model.js');
const scenarios=require('../assets/js/scenario-model.js');
const catalog=require('../config/defense-controls.json');
const device=(id,type,ip,extra={})=>({id,type,ip,subnet:'255.255.255.0',vlan:1,ports:8,x:0,y:0,...extra});
const pc=device('pc','pc','192.168.1.2');
const srv=device('srv','server','192.168.1.3',{services:'tcp,22,SSH\ntcp,80,HTTP\ntcp,443,HTTPS\nudp,53,DNS'});
const sw=device('sw','switch','');
const router=device('r','router','192.168.1.1',{model:'router_home',services:srv.services,wifiEnabled:true,range:200,ssid:'Lab'});
const lap=device('lap','laptop','192.168.1.4',{wifiEnabled:true,ssid:'Lab',x:30});
const devices=[pc,srv,sw,router,lap];
const links=[{from:'pc',to:'sw',portFrom:1,portTo:1},{from:'srv',to:'sw',portFrom:1,portTo:2},{from:'r',to:'sw',portFrom:1,portTo:3}];
assert.equal(catalog.controls.length,25);
assert.equal(new Set(catalog.controls.map(c=>c.id)).size,25);
for(const c of catalog.controls){
 const target=s=>c.mode==='legacy'?c.id==='ids'||s.blocks.includes(c.id):
  c.targets.some(t=>t==='*'||t===s.id||t==='category:'+s.category);
 const s=scenarios.scenarios.find(target);assert.ok(s,c.id+' has no matching scenario');
 const from=s.condition==='wifi'?'r':'pc',to=s.condition==='wifi'?'lap':s.condition==='router'?'r':'srv';
 const result=scenarios.run(s.id,devices,links,from,to,[c.id],net,'high',catalog.controls);
 const expected=c.mode==='legacy'?(c.id==='ids'?'detected':'blocked'):
  ({block:'blocked',detect:'detected',mitigate:'mitigated'})[c.mode];
 assert.equal(result.status,expected,c.id);
 const list=expected==='blocked'?result.blockedBy:expected==='detected'?result.detectedBy:result.mitigatedBy;
 assert.ok(list.includes(c.id),c.id);
}
let result=scenarios.run('sql_injection',devices,links,'pc','srv',['waf','audit_logging'],net,'medium',catalog.controls);
assert.equal(result.status,'blocked');assert.ok(result.detectedBy.includes('audit_logging'));
result=scenarios.run('sql_injection',devices,links,'pc','srv',['anomaly_detection','alert_correlation'],net,'low',catalog.controls);
assert.equal(result.status,'simulated');
result=scenarios.run('sql_injection',devices,links,'pc','srv',['anomaly_detection','alert_correlation'],net,'medium',catalog.controls);
assert.deepEqual(result.detectedBy,['anomaly_detection']);
console.log('All 25 virtual defense controls passed');
