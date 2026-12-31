<?php
function redlabValidateContent(string $kind, array $data): array
{
    $text=static function($v,$max=5000) {
        if (!is_string($v) || trim($v)==='' || strlen($v)>$max) throw new InvalidArgumentException('Fushë teksti e munguar ose tepër e gjatë.');
        return trim($v);
    };
    $slug=static function($v) {
        if (!is_string($v) || !preg_match('/^[a-z0-9][a-z0-9-]{0,79}$/D',$v)) throw new InvalidArgumentException('Slug i pavlefshëm.');
        return $v;
    };
    $out=['title'=>$text($data['title'] ?? null,150),'category'=>$text($data['category'] ?? null,100),
        'category_slug'=>$slug($data['category_slug'] ?? null),'difficulty'=>$text($data['difficulty'] ?? null,50),
        'duration'=>$text($data['duration'] ?? null,80)];
    $list=static function($v) {
        if (!is_array($v) || !array_is_list($v) || count($v)<1 || count($v)>50) throw new InvalidArgumentException('Lista duhet të ketë 1–50 elemente.');
        return $v;
    };
    if ($kind==='course') {
        $out['description']=$text($data['description'] ?? null);
        $out['lessons']=[];$seen=[];
        foreach ($list($data['lessons'] ?? null) as $l) {
            if (!is_array($l)) throw new InvalidArgumentException('Mësim i pavlefshëm.');
            $id=$slug($l['slug'] ?? null); if(isset($seen[$id])) throw new InvalidArgumentException('Slug i përsëritur.');$seen[$id]=true;
            $lesson=['slug'=>$id,'title'=>$text($l['title'] ?? null,150),'objectives'=>array_map($text,$list($l['objectives'] ?? null)),'sections'=>[]];
            foreach ($list($l['sections'] ?? null) as $sec) $lesson['sections'][]=['heading'=>$text($sec['heading'] ?? null,150),'body'=>$text($sec['body'] ?? null)];
            $lesson['example']=['title'=>$text($l['example']['title'] ?? null,150),'body'=>$text($l['example']['body'] ?? null)];
            $out['lessons'][]=$lesson;
        }
    } elseif ($kind==='mission') {
        $out['summary']=$text($data['summary'] ?? null);$out['scenario']=$text($data['scenario'] ?? null);
        $out['icon']='fas fa-flask';$out['objectives']=array_map($text,$list($data['objectives'] ?? null));
        $out['evidence']=[];$out['steps']=[];$seen=[];
        foreach ($list($data['evidence'] ?? null) as $e) $out['evidence'][]=['asset'=>$text($e['asset'] ?? null,100),'signal'=>$text($e['signal'] ?? null),'review'=>$text($e['review'] ?? null)];
        foreach ($list($data['steps'] ?? null) as $step) {
            $id=$slug($step['id'] ?? null);if(isset($seen[$id]))throw new InvalidArgumentException('Hap i përsëritur.');$seen[$id]=true;
            $out['steps'][]=['id'=>$id,'title'=>$text($step['title'] ?? null,150),'detail'=>$text($step['detail'] ?? null)];
        }
    } else throw new InvalidArgumentException('Lloj i pavlefshëm.');
    if (isset($data['quiz'])) {
        $out['quiz']=[];
        foreach ($list($data['quiz']) as $q) {
            $options=$q['options'] ?? null;
            if (!is_array($options) || count($options)<2 || count($options)>6 || !isset($options[$q['correct'] ?? ''])) throw new InvalidArgumentException('Alternativa e saktë mungon.');
            $clean=[];foreach($options as $k=>$v) {if(!preg_match('/^[a-z0-9_-]{1,20}$/D',(string)$k))throw new InvalidArgumentException('Çelës i pavlefshëm.');$clean[$k]=$text($v,1000);}
            $out['quiz'][]=['question'=>$text($q['question'] ?? null),'options'=>$clean,'correct'=>(string)$q['correct'],'explanation'=>$text($q['explanation'] ?? null)];
        }
    }
    return $out;
}

function redlabValidateTranslation(string $kind,array $original,array $translation): array
{
    $translated=redlabValidateContent($kind,$translation);
    $ids=static function($data) use ($kind) {
        return [
            'category_slug'=>$data['category_slug'],
            'lessons'=>$kind==='course'?array_column($data['lessons'],'slug'):[],
            'steps'=>$kind==='mission'?array_column($data['steps'],'id'):[],
            'quiz'=>array_map(static fn($q)=>[$q['correct'],array_keys($q['options'])],$data['quiz'] ?? [])
        ];
    };
    if ($ids($original)!==$ids($translated)) throw new InvalidArgumentException('Përkthimi duhet të ruajë slug, hapat dhe çelësat e kuizit.');
    return $translated;
}
