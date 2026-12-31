<?php
require_once __DIR__ . '/security.php';

function redlabFirewallPolicy($rows): array
{
    $validAddress=static function($value): bool {
        if ($value==='*') return true;
        if (!is_string($value)) return false;
        $parts=explode('/',$value,2);
        return filter_var($parts[0],FILTER_VALIDATE_IP,FILTER_FLAG_IPV4)!==false
            && (!isset($parts[1]) || preg_match('~^(?:[0-9]|[12][0-9]|3[0-2])$~D',$parts[1]));
    };
    if (!is_array($rows) || !array_is_list($rows) || count($rows)>64) throw new InvalidArgumentException('Invalid firewall policy');
    $out=[];
    foreach($rows as $r){
        if (!is_array($r) || !is_bool($r['enabled']??null) || !$validAddress($r['src']??null) || !$validAddress($r['dst']??null)
            || !in_array($r['proto']??null,['icmp','tcp','udp','any'],true)
            || !in_array($r['action']??null,['allow','deny','reject'],true)
            || !is_int($r['port']??null) || $r['port']<0 || $r['port']>65535
            || ($r['port'] && !in_array($r['proto'],['tcp','udp'],true))) throw new InvalidArgumentException('Invalid firewall rule');
        $out[]=array_intersect_key($r,array_flip(['enabled','src','dst','proto','port','action']));
    }
    return $out;
}

function redlabProjectDocument($raw): array
{
    if (!is_array($raw) || !isset($raw['devices'], $raw['connections']) || !is_array($raw['devices']) || !is_array($raw['connections'])
        || count($raw['devices']) > 250 || count($raw['connections']) > 1000) {
        throw new InvalidArgumentException('Topologji e pavlefshme ose tepër e madhe.');
    }
    $devices = []; $ids = []; $capacities = [];
    foreach ($raw['devices'] as $d) {
        if (!is_array($d)) throw new InvalidArgumentException('Pajisje e pavlefshme.');
        $id = (string) ($d['id'] ?? '');
        $type = (string) ($d['type'] ?? '');
        if (!preg_match('/^dev_[a-zA-Z0-9_-]{1,76}$/D', $id) || isset($ids[$id]) || !isset(DEVICE_TYPES[$type]))
            throw new InvalidArgumentException('Identifikues ose lloj pajisjeje i pavlefshëm.');
        $ids[$id] = true;
        $item = ['id'=>$id, 'type'=>$type, 'name'=>substr(trim((string)($d['name'] ?? $type)), 0, 50),
            'x'=>max(0,min(20000,(int)($d['x'] ?? 0))), 'y'=>max(0,min(20000,(int)($d['y'] ?? 0))),
            'vlan'=>max(1,min(4094,(int)($d['vlan'] ?? 1))), 'ports'=>max(1,min(48,(int)($d['ports'] ?? 8)))];
        foreach (['ip','subnet','mac','gateway'] as $key) $item[$key] = substr(trim((string)($d[$key] ?? '')),0,45);
        $model=(string)($d['model'] ?? '');
        if (!isset(DEVICE_MODELS[$model]) || DEVICE_MODELS[$model]['type'] !== $type) {
            $model='';
            foreach (DEVICE_MODELS as $key=>$spec) if ($spec['type']===$type && ($model==='' || $spec['ports']===$item['ports'])) $model=$key;
        }
        $spec=DEVICE_MODELS[$model] ?? [];
        if (isset($d['model']) && isset($spec['ports'])) $item['ports']=$spec['ports'];
        $item['model']=$model;
        $item['wifiEnabled']=!empty($spec['wifi']) && !empty($d['wifiEnabled']);
        $item['ssid']=substr(trim((string)($d['ssid'] ?? 'RedLab-WiFi')),0,32);
        $item['range']=max(40,min(1000,(int)($d['range'] ?? ($spec['range'] ?? 200))));
        $item['portVlans']=substr((string)($d['portVlans'] ?? ''),0,1000);
        $item['interfaces']=substr((string)($d['interfaces'] ?? ''),0,4000);
        $item['services']=substr((string)($d['services'] ?? ''),0,8000);
        $item['portRules']=substr((string)($d['portRules'] ?? ''),0,8000);
        if ($type === 'switch') foreach (['ip','subnet','mac','gateway'] as $key) $item[$key]='';
        $local=$d['controls']??[];
        if(!is_array($local)||!array_is_list($local)||array_filter($local,static fn($id)=>!is_string($id)||!isset(DEFENSE_TYPES[$id])))
            throw new InvalidArgumentException('Invalid device controls');
        $item['controls']=array_values(array_unique($local));
        $item['powered']=($d['powered']??true)!==false;
        if (in_array($type, ['router', 'firewall'], true) && isset($d['consolePassword'])) {
            if (!is_string($d['consolePassword']) || !preg_match('/^[a-f0-9]{32}:[a-f0-9]{64}$/D', $d['consolePassword'])) {
                throw new InvalidArgumentException('Invalid virtual console password verifier');
            }
            $item['consolePassword'] = $d['consolePassword'];
        }
        if ($type==='firewall') {
            $item['policy']=redlabFirewallPolicy($d['policy']??[]);
            $item['defaultAction']=$d['defaultAction']??'allow';
            if (!in_array($item['defaultAction'],['allow','deny'],true)) throw new InvalidArgumentException('Invalid firewall default');
        }
        $devices[] = $item; $capacities[$id]=$item['ports'];
    }
    $connections = []; $links = []; $linkIds = []; $usedPorts = [];
    foreach ($raw['connections'] as $c) {
        if (!is_array($c)) throw new InvalidArgumentException('Lidhje e pavlefshme.');
        $id = (string)($c['id'] ?? ''); $from = (string)($c['from'] ?? ''); $to = (string)($c['to'] ?? '');
        $pair = [$from,$to]; sort($pair); $key = implode(':',$pair);
        if (!preg_match('/^conn_[a-zA-Z0-9_-]{1,75}$/D',$id) || isset($linkIds[$id]) || !isset($ids[$from],$ids[$to]) || $from === $to || isset($links[$key]))
            throw new InvalidArgumentException('Lidhje e pavlefshme ose e përsëritur.');
        $linkIds[$id] = true; $links[$key] = true;
        $portFrom = max(1,min(48,(int)($c['portFrom'] ?? 1))); $portTo = max(1,min(48,(int)($c['portTo'] ?? 1)));
        if ($portFrom > $capacities[$from] || $portTo > $capacities[$to]) throw new InvalidArgumentException('Porti tejkalon kapacitetin e pajisjes.');
        foreach ([$from.':'.$portFrom,$to.':'.$portTo] as $port) {
            if (isset($usedPorts[$port])) throw new InvalidArgumentException('Një port përdoret më shumë se një herë.');
            $usedPorts[$port] = true;
        }
        $connections[] = ['id'=>$id,'from'=>$from,'to'=>$to,'portFrom'=>$portFrom,'portTo'=>$portTo,
            'type'=>in_array($c['type'] ?? '', ['ethernet','wifi','fiber'], true) ? $c['type'] : 'ethernet'];
    }
    $defenses = array_values(array_intersect(array_keys(DEFENSE_TYPES), is_array($raw['defenses'] ?? null) ? $raw['defenses'] : []));
    return ['version'=>1,'project'=>substr(trim((string)($raw['project'] ?? 'Projekt i ri')),0,100) ?: 'Projekt i ri',
        'devices'=>$devices,'connections'=>$connections,'defenses'=>$defenses];
}
function redlabOwnedProject(PDO $pdo, int $userId, int $id, bool $lock = false): ?array
{
    $stmt = $pdo->prepare('SELECT p.*, d.document_json, d.revision FROM projects p LEFT JOIN project_documents d ON d.project_id=p.id WHERE p.id=? AND p.user_id=?'.($lock ? ' FOR UPDATE' : ''));
    $stmt->execute([$id,$userId]);
    return $stmt->fetch() ?: null;
}
function redlabWriteProject(PDO $pdo, int $userId, array $doc, int $id = 0, ?int $revision = null): array
{
    $pdo->beginTransaction();
    try {
        if ($id) {
            $existing = redlabOwnedProject($pdo,$userId,$id,true);
            if (!$existing) throw new RuntimeException('Projekti nuk u gjet.',404);
            if ((int)($existing['revision'] ?? 0) !== $revision) throw new RuntimeException('Projekti është ndryshuar në një dritare tjetër. Rihape para ruajtjes.',409);
            $next = (int)($existing['revision'] ?? 0)+1;
            $pdo->prepare('UPDATE projects SET name=?,updated_at=CURRENT_TIMESTAMP WHERE id=? AND user_id=?')->execute([$doc['project'],$id,$userId]);
        } else {
            $pdo->prepare('INSERT INTO projects (user_id,name) VALUES (?,?)')->execute([$userId,$doc['project']]);
            $id = (int)$pdo->lastInsertId(); $next = 1;
        }
        $pdo->prepare('INSERT INTO project_documents (project_id,document_json,revision) VALUES (?,?,?) ON DUPLICATE KEY UPDATE document_json=VALUES(document_json), revision=VALUES(revision)')
            ->execute([$id,json_encode($doc,JSON_THROW_ON_ERROR),$next]);
        $pdo->prepare('DELETE FROM connections WHERE project_id=?')->execute([$id]);
        $pdo->prepare('DELETE FROM defense_rules WHERE project_id=?')->execute([$id]);
        $old=[]; $stmt=$pdo->prepare('SELECT id,config_json FROM devices WHERE project_id=?');$stmt->execute([$id]);
        foreach ($stmt as $row) {
            $config=json_decode($row['config_json'] ?? '',true) ?: [];
            $old[$config['id'] ?? ('dev_'.$row['id'])]=(int)$row['id'];
        }
        $map=[];
        $insert=$pdo->prepare('INSERT INTO devices (project_id,type,name,ip_address,mac_address,pos_x,pos_y,config_json) VALUES (?,?,?,?,?,?,?,?)');
        $update=$pdo->prepare('UPDATE devices SET type=?,name=?,ip_address=?,mac_address=?,pos_x=?,pos_y=?,config_json=? WHERE id=? AND project_id=?');
        foreach ($doc['devices'] as $d) {
            $values=[$d['type'],$d['name'],$d['ip'] ?: null,substr($d['mac'],0,17) ?: null,$d['x'],$d['y'],json_encode($d,JSON_THROW_ON_ERROR)];
            if (isset($old[$d['id']])) {
                $map[$d['id']]=$old[$d['id']];$update->execute([...$values,$map[$d['id']],$id]);unset($old[$d['id']]);
            } else {
                $insert->execute([$id,...$values]);$map[$d['id']]=(int)$pdo->lastInsertId();
            }
        }
        $delete=$pdo->prepare('DELETE FROM devices WHERE id=? AND project_id=?');
        foreach ($old as $deviceId) $delete->execute([$deviceId,$id]);
        $insert = $pdo->prepare('INSERT INTO connections (project_id,device_from,device_to,connection_type) VALUES (?,?,?,?)');
        foreach ($doc['connections'] as $c) $insert->execute([$id,$map[$c['from']],$map[$c['to']],$c['type']]);
        $insert = $pdo->prepare('INSERT INTO defense_rules (project_id,rule_type,rule_name,rule_config) VALUES (?,?,?,?)');
        foreach ($doc['defenses'] as $def) $insert->execute([$id,DEFENSE_LEGACY_TYPES[$def],DEFENSE_TYPES[$def],json_encode(['control_id'=>$def],JSON_THROW_ON_ERROR)]);
        $pdo->commit();
        return ['id'=>$id,'revision'=>$next];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function redlabLegacyDocument(PDO $pdo, array $project): array
{
    $id=(int)$project['id']; $devices=[]; $connections=[]; $defenses=[];
    $stmt=$pdo->prepare('SELECT * FROM devices WHERE project_id=? ORDER BY id'); $stmt->execute([$id]);
    foreach ($stmt as $d) {
        $config=json_decode($d['config_json'] ?? '',true) ?: [];
        $devices[]=array_merge(['id'=>'dev_'.$d['id'],'type'=>$d['type'],'name'=>$d['name'],
            'x'=>max(0,(int)$d['pos_x']),'y'=>max(0,(int)$d['pos_y']),'ip'=>$d['ip_address'] ?? '',
            'mac'=>$d['mac_address'] ?? '','subnet'=>'255.255.255.0','gateway'=>'','vlan'=>1,'ports'=>48],
            array_intersect_key($config,array_flip(['subnet','gateway','vlan','ports','model','wifiEnabled','ssid','range','portVlans','interfaces','services','portRules','powered','policy','defaultAction','controls','consolePassword'])));
    }
    $ports=[];
    $stmt=$pdo->prepare('SELECT * FROM connections WHERE project_id=? ORDER BY id'); $stmt->execute([$id]);
    foreach ($stmt as $c) {
        $a='dev_'.$c['device_from']; $b='dev_'.$c['device_to'];
        $connections[]=['id'=>'conn_'.$c['id'],'from'=>$a,'to'=>$b,'portFrom'=>($ports[$a]=($ports[$a] ?? 0)+1),
            'portTo'=>($ports[$b]=($ports[$b] ?? 0)+1),'type'=>$c['connection_type'] ?: 'ethernet'];
    }
    $stmt=$pdo->prepare('SELECT rule_type,rule_config FROM defense_rules WHERE project_id=? AND is_active=1'); $stmt->execute([$id]);
    foreach ($stmt as $r) {
        $config=json_decode($r['rule_config'] ?? '',true);
        $key=$config['control_id'] ?? $r['rule_type'];
        if (isset(DEFENSE_TYPES[$key])) $defenses[]=$key;
    }
    return ['version'=>1,'project'=>$project['name'],'devices'=>$devices,'connections'=>$connections,'defenses'=>array_values(array_unique($defenses))];
}
