<?php
/** RedLab interface translations. Project names and form values stay unchanged. */
function redlabLanguage(): string
{
    return ($_COOKIE['redlab_lang'] ?? '') === 'en' ? 'en' : 'sq';
}
function redlabMessages(): array
{
    static $messages=null;
    if ($messages===null) {
        $raw=json_decode(file_get_contents(__DIR__.'/../assets/i18n/messages.json'),true) ?: [];
        $messages=$raw;
        foreach ($raw as $key=>$value) {
            $lower=mb_strtolower($key,'UTF-8');
            if (!isset($messages[$lower])) $messages[$lower]=$value;
            $upper=mb_strtoupper($key,'UTF-8');
            if (!isset($messages[$upper])) $messages[$upper]=['sq'=>mb_strtoupper($value['sq'],'UTF-8'),'en'=>mb_strtoupper($value['en'],'UTF-8')];
        }
    }
    return $messages;
}
function redlabTranslate(string $text): string
{
    $lang=redlabLanguage();$map=redlabMessages();
    $normalized=preg_replace('/\s+/u',' ',trim($text));
    if ($normalized==='' || $normalized===null) return $text;
    $entry=$map[$normalized] ?? null;
    if ($entry) {
        $translated=$entry[$lang];
        if ($translated===$normalized) return $text;
        return str_replace($normalized,$translated,$text);
    }
    if ($normalized==='RedLab — Platformë e Sigurisë Kibernetike' && $lang==='en') return str_replace($normalized,'RedLab — Cybersecurity Platform',$text);
    if (preg_match('/^(.+) - RedLab$/u',$normalized,$m)) {
        $title=redlabTranslate($m[1]);
        if ($title!==$m[1]) return str_replace($normalized,$title.' - RedLab',$text);
    }
    // Translate labels embedded beside numbers or names without changing those values.
    if (preg_match('/^(\d+\.\s+|Përparimi:\s*|RedLab —\s*)(.+)$/u',$normalized,$m)) {
        $prefix=$m[1];
        if ($lang==='en' && str_starts_with($prefix,'Përparimi:')) $prefix='Progress: ';
        $tail=redlabTranslate($m[2]);
        if ($prefix!==$m[1] || $tail!==$m[2]) return str_replace($normalized,$prefix.$tail,$text);
    }
    if ($lang==='en') {
        $patterns=[
            '/^(\d+) \/ (\d+) mësime$/u'=>'$1 / $2 lessons',
            '/^\/ (\d+) mësime$/u'=>'/ $1 lessons',
            '/^(\d+) mësime$/u'=>'$1 lessons',
            '/^(\d+) nga (\d+) mësime$/u'=>'$1 of $2 lessons',
            '/^(\d+) misione$/u'=>'$1 missions',
            '/^(\d+) kuize të kaluara$/u'=>'$1 quizzes passed',
            '/^(\d+) projekte$/u'=>'$1 projects',
        ];
        if (str_contains($normalized,' · ')) {
            $segments=explode(' · ',$normalized);
            $translated=array_map('redlabTranslate',$segments);
            if ($segments!==$translated) return str_replace($normalized,implode(' · ',$translated),$text);
        }
        foreach ($patterns as $pattern=>$replacement) if (preg_match($pattern,$normalized))
            return str_replace($normalized,preg_replace($pattern,$replacement,$normalized),$text);
    }
    if (preg_match('/^Cili është hapi i përshtatshëm për (.+)\?$/u',$normalized,$m) && $lang==='en')
        return 'What is the appropriate step for '.$m[1].'?';
    return $text;
}
function redlabLocalizeHtml(string $html): string
{
    if (PHP_SAPI==='cli') return $html;
    if (!preg_match('/^\s*(?:<!doctype\s+html|<html\b)/i',$html) || !str_contains(strtolower($html),'</body>')) {
        return strlen($html)<500 && !str_contains($html,'<') && !str_starts_with(ltrim($html),'{') && !str_starts_with(ltrim($html),'[') ? redlabTranslate($html) : $html;
    }
    $lang=redlabLanguage();
    if (!headers_sent()) {header('Vary: Cookie',false);header('Cache-Control: private, no-store');}
    // Keep user-authored names exactly as entered in both languages.
    $preserved=[];
    $html=preg_replace_callback('~(<([a-z][a-z0-9]*)\b[^>]*\bdata-no-translate\b[^>]*>)(.*?)(</\2\s*>)~is',static function($m) use (&$preserved) {
        $key='<!--redlab-preserved-'.count($preserved).'-->';
        $preserved[$key]=$m[3];return $m[1].$key.$m[4];
    },$html);
    // Explicit values keep translated option labels from changing submitted values.
    $html=preg_replace_callback('~<option\b([^>]*)>([^<]*)</option>~is',static function($m) {
        if (preg_match('/\bvalue\s*=/i',$m[1])) return $m[0];
        $value=htmlspecialchars(html_entity_decode($m[2],ENT_QUOTES|ENT_HTML5,'UTF-8'),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        return '<option'.$m[1].' value="'.$value.'">'.$m[2].'</option>';
    },$html);
    // Keep scripts, styles and editable fields intact.
    $parts=preg_split('~(<script\b[^>]*>.*?</script\s*>|<style\b[^>]*>.*?</style\s*>|<textarea\b[^>]*>.*?</textarea\s*>|<pre\b[^>]*>.*?</pre\s*>|<code\b[^>]*>.*?</code\s*>|<!--.*?-->|<[^>]+>)~is',$html,-1,PREG_SPLIT_DELIM_CAPTURE);
    foreach ($parts as &$part) {
        if ($part==='') continue;
        if ($part[0]==='<') {
            if (preg_match('~^<(?:script|style|textarea|pre|code)\b|^<!--~i',$part)) continue;
            if (preg_match('~^<html\b~i',$part)) $part=preg_replace('/\blang=(["\']).*?\1/i','lang="'.$lang.'"',$part);
            // Preserve implicit option values when translating their labels.
            if (preg_match('~^<option\b~i',$part) && !preg_match('/\bvalue\s*=/i',$part)) {
                // The client also preserves option values when changing dynamic labels.
            }
            $part=preg_replace_callback('~(\b(?:title|placeholder|aria-label|alt)\s*=\s*)(["\'])(.*?)\2~is',static function($m) {
                $original=html_entity_decode($m[3],ENT_QUOTES|ENT_HTML5,'UTF-8');
                $translated=redlabTranslate($original);
                return $m[1].$m[2].htmlspecialchars($translated,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').$m[2];
            },$part);
        } else {
            $decoded=html_entity_decode($part,ENT_QUOTES|ENT_HTML5,'UTF-8');
            $translated=redlabTranslate($decoded);
            if ($translated!==$decoded) $part=htmlspecialchars($translated,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        }
    }
    unset($part);
    $html=implode('',$parts);
    if ($preserved) $html=strtr($html,$preserved);
    $base=defined('BASE_URL')?BASE_URL:'/redlab';
    $version=filemtime(__DIR__.'/../assets/js/i18n.js');
    $dictVersion=filemtime(__DIR__.'/../assets/i18n/messages.json');
    $head='<meta name="redlab-language" content="'.$lang.'" data-base="'.htmlspecialchars($base,ENT_QUOTES,'UTF-8').'" data-version="'.$dictVersion.'">'
        .'<link rel="stylesheet" href="'.$base.'/assets/css/i18n.css?v='.$version.'">'
        .'<script defer src="'.$base.'/assets/js/i18n.js?v='.$version.'"></script>';
    $html=preg_replace('~</head>~i',$head.'</head>',$html,1);
    $return=$_SERVER['REQUEST_URI'] ?? $base.'/';
    $form='<form class="language-switch" method="get" action="'.$base.'/language.php">'
        .'<label><span class="language-icon" aria-hidden="true">🌐</span><span class="language-label">'.($lang==='en'?'Language':'Gjuha').'</span>'
        .'<select name="lang" aria-label="'.($lang==='en'?'Language':'Gjuha').'">'
        .'<option value="sq"'.($lang==='sq'?' selected':'').'>Shqip</option>'
        .'<option value="en"'.($lang==='en'?' selected':'').'>English</option></select></label>'
        .'<input type="hidden" name="return" value="'.htmlspecialchars($return,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'">'
        .'<button type="submit" class="language-submit">'.($lang==='en'?'Apply':'Zbato').'</button></form>';
    return preg_replace_callback('~<body\b[^>]*>~i',static fn($m)=>$m[0].$form,$html,1);
}
