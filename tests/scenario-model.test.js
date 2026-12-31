const assert=require('node:assert/strict');
const net=require('../assets/js/network-model.js');
const model=require('../assets/js/scenario-model.js');
const device=(id,type,ip,extra={})=>({id,type,ip,subnet:'255.255.255.0',vlan:1,ports:8,x:0,y:0,...extra});
const pc=device('pc','pc','192.168.1.2');
const srv=device('srv','server','192.168.1.3',{services:'tcp,22,SSH\ntcp,80,HTTP\ntcp,443,HTTPS\nudp,53,DNS'});
const sw=device('sw','switch','');
const router=device('r','router','192.168.1.1',{model:'router_home',services:srv.services,wifiEnabled:true,range:200,ssid:'Lab'});
const lap=device('lap','laptop','192.168.1.4',{wifiEnabled:true,ssid:'Lab',x:30});
const links=[{from:'pc',to:'sw',portFrom:1,portTo:1},{from:'srv',to:'sw',portFrom:1,portTo:2},
 {from:'r',to:'sw',portFrom:1,portTo:3}];
const devices=[pc,srv,sw,router,lap];
assert.equal(model.scenarios.length,27);
assert.equal(new Set(model.scenarios.map(s=>s.id)).size,27);
for(const s of model.scenarios){
 assert.ok(model.categories.some(c=>c.id===s.category));
 assert.ok(model.requirements[s.condition]);
 assert.ok(model.impacts[s.impact]);
 const from=s.condition==='wifi'?'r':'pc',to=s.condition==='wifi'?'lap':s.condition==='router'?'r':'srv';
 const run=(controls=[],severity='medium')=>model.run(s.id,devices,links,from,to,controls,net,severity);
 const plain=run();assert.equal(plain.status,'simulated',s.id);assert.ok(plain.path.length>=2,s.id);
 for(const control of s.blocks) assert.equal(run([control]).status,'blocked',s.id);
 if(!s.blocks.includes('ips'))assert.equal(run(['ips']).status,'simulated',s.id);
 assert.equal(run(['ids'],'high').status,'detected',s.id);
 assert.equal(model.run(s.id,devices,[], 'pc','srv',[],net).status,'unavailable');
}
assert.equal(model.run('missing',devices,links,'pc','srv',[],net).reason,'selection');
assert.equal(model.run('sql_injection',devices,links,'pc','srv',['ids'],net,'low').status,'simulated');
assert.equal(model.run('sql_injection',devices,links,'pc','srv',['ids'],net,'high').status,'detected');
const noWeb={...srv,services:'udp,53,DNS'};
assert.equal(model.run('sql_injection',[pc,noWeb,sw,router],links,'pc','srv',[],net).reason,'service');
const filtered={...srv,portRules:'tcp,80,filter\ntcp,443,filter'};
assert.equal(model.run('sql_injection',[pc,filtered,sw,router],links,'pc','srv',[],net).reason,'service');
assert.equal(model.run('route_instability',devices,links,'pc','srv',[],net).reason,'router');
assert.equal(model.run('rogue_ap',devices,links,'pc','srv',[],net).reason,'wifi');
console.log('All 27 virtual scenario tests passed');
