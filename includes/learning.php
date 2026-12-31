<?php
/**
 * RedLab - Mission and Academy content and progress helpers
 */

function redlabBuiltinMissionCatalog(): array
{
    return [
        'cloud-security-audit' => [
            'title' => 'Cloud Infrastructure Security Audit',
            'category' => 'Cloud Security',
            'category_slug' => 'cloud-security',
            'difficulty' => 'Mesatar',
            'duration' => '25 minuta',
            'icon' => 'fas fa-cloud',
            'summary' => 'Shqyrto një inventar fiktiv cloud-i dhe përcakto cilat kontrolle duhen për të mbrojtur të dhënat dhe identitetet.',
            'scenario' => 'Kompania fiktive Northstar Market përgatitet të publikojë një shërbim të ri. Një përmbledhje statike e konfigurimit tregon disa pika që ekipi i sigurisë duhet t’i shqyrtojë përpara publikimit.',
            'objectives' => [
                'Të dallosh ekspozimin e panevojshëm të të dhënave dhe lejet tepër të gjera.',
                'Të lidhësh çdo gjetje me ndikimin e mundshëm dhe një kontroll mbrojtës.',
                'Të propozosh hapa verifikimi që përdorin vetëm evidencën e dhënë në skenar.',
            ],
            'evidence' => [
                ['asset' => 'storage-archive-01', 'signal' => 'Qasja është konfiguruar si publike.', 'review' => 'Kontrollo klasifikimin e të dhënave dhe kufizo qasjen te rolet e miratuara.'],
                ['asset' => 'role-app-reader', 'signal' => 'Politika lejon veprime për të gjitha burimet (*).', 'review' => 'Vlerëso parimin e privilegjit minimal dhe ndaje rolin sipas detyrës.'],
                ['asset' => 'audit-events', 'signal' => 'Regjistrimi i ngjarjeve nuk është aktiv.', 'review' => 'Përcakto cilat ngjarje duhet të regjistrohen dhe kush i shqyrton ato.'],
            ],
            'steps' => [
                ['id' => 'review-assets', 'title' => 'Shqyrto inventarin e aseteve', 'detail' => 'Gjej asetet që ruajnë të dhëna ose lejojnë qasje administrative.'],
                ['id' => 'classify-findings', 'title' => 'Klasifiko gjetjet', 'detail' => 'Shëno nëse evidenca lidhet me ekspozim të të dhënave, privilegje apo mungesë monitorimi.'],
                ['id' => 'recommend-controls', 'title' => 'Propozo kontrolle mbrojtëse', 'detail' => 'Përdor qasje private, role me privilegj minimal dhe regjistrim të audituar si propozime.'],
                ['id' => 'write-validation', 'title' => 'Shkruaj planin e verifikimit', 'detail' => 'Përcakto si ekipi do të konfirmojë ndryshimet në mjedisin e vet të autorizuar.'],
            ],
        ],
        'network-vulnerability-investigation' => [
            'title' => 'Network Vulnerability Investigation',
            'category' => 'Network Security',
            'category_slug' => 'network-security',
            'difficulty' => 'Mesatar',
            'duration' => '20 minuta',
            'icon' => 'fas fa-network-wired',
            'summary' => 'Analizo evidencë të parapërgatitur nga një rrjet zyre fiktiv dhe rendit masat e rekomanduara të sigurisë.',
            'scenario' => 'Ekipi i IT-së i kompanisë fiktive Contoso ka dorëzuar një inventar statik të rrjetit për shqyrtim. Detyra jote është të interpretosh sinjalet e shënuara dhe të përgatitësh rekomandime për pronarët e sistemit.',
            'objectives' => [
                'Të dallosh dobësitë e konfigurimit nga evidenca e dhënë.',
                'Të vlerësosh ndikimin dhe urgjencën pa kryer skanime.',
                'Të rekomandosh segmentim, përditësim dhe monitorim të përshtatshëm.',
            ],
            'evidence' => [
                ['asset' => 'management-zone', 'signal' => 'Ndërfaqja e administrimit është e arritshme nga zona e përdoruesve.', 'review' => 'Rekomando ndarje të zonës së administrimit dhe qasje vetëm për administratorë.'],
                ['asset' => 'file-server-legacy', 'signal' => 'Inventari e shënon sistemin si jashtë mbështetjes.', 'review' => 'Përgatit plan zëvendësimi ose uljeje rreziku me pronarin e shërbimit.'],
                ['asset' => 'network-events', 'signal' => 'Ngjarjet nga pajisjet nuk mblidhen në një vend të përbashkët.', 'review' => 'Përcakto burimet e log-eve dhe përgjegjësinë për shqyrtimin e tyre.'],
            ],
            'steps' => [
                ['id' => 'map-assets', 'title' => 'Lidh evidencën me asetet', 'detail' => 'Përcakto se cilat pajisje ose shërbime përshkruhen nga secili sinjal.'],
                ['id' => 'rank-risk', 'title' => 'Rendit prioritetet', 'detail' => 'Krahaso ekspozimin, rëndësinë e shërbimit dhe mundësinë e zbutjes.'],
                ['id' => 'plan-remediation', 'title' => 'Përgatit rekomandimet', 'detail' => 'Sugjero segmentim, cikël përditësimi dhe mbledhje të log-eve.'],
                ['id' => 'assign-owners', 'title' => 'Përcakto pronarët e veprimeve', 'detail' => 'Lidhe çdo rekomandim me ekipin që mund ta vlerësojë dhe miratojë.'],
            ],
        ],
        'suspicious-activity-detection' => [
            'title' => 'Suspicious Activity Detection',
            'category' => 'Threat Detection',
            'category_slug' => 'threat-detection',
            'difficulty' => 'I avancuar',
            'duration' => '30 minuta',
            'icon' => 'fas fa-magnifying-glass-chart',
            'summary' => 'Lidh disa ngjarje të regjistruara në një skenar fiktiv dhe përcakto çfarë duhet hetuar më tej.',
            'scenario' => 'Qendra e operacioneve të kompanisë fiktive Redwood po shqyrton disa rreshta log-esh nga një ushtrim trajnimi. Ngjarjet nuk vijnë nga sisteme reale dhe nuk tregojnë aktivitet aktual.',
            'objectives' => [
                'Të krahasosh ngjarjet me sjelljen e zakonshme të llogarisë.',
                'Të ndërtosh një vijë kohore nga burime të ndryshme log-esh.',
                'Të dokumentosh hapat e sigurt të triagimit dhe përshkallëzimit.',
            ],
            'evidence' => [
                ['asset' => 'auth-log · 09:14', 'signal' => 'Disa hyrje të dështuara për një llogari pune.', 'review' => 'Krahaso me historikun e llogarisë dhe orarin e përdoruesit.'],
                ['asset' => 'auth-log · 09:22', 'signal' => 'Hyrje e suksesshme nga një pajisje që nuk është parë më parë.', 'review' => 'Verifiko me pronarin përmes kanalit të miratuar të organizatës.'],
                ['asset' => 'dns-log · 09:27', 'signal' => 'Rritje e kërkesave DNS nga i njëjti segment pune.', 'review' => 'Kërko korrelacion me log-et e proxy-t dhe aktivitetin e planifikuar.'],
            ],
            'steps' => [
                ['id' => 'build-timeline', 'title' => 'Ndërto vijën kohore', 'detail' => 'Rendit ngjarjet sipas kohës dhe shëno burimin e secilës.'],
                ['id' => 'correlate-events', 'title' => 'Lidh sinjalet', 'detail' => 'Përcakto cilat ngjarje ndajnë llogarinë, pajisjen ose segmentin.'],
                ['id' => 'assess-confidence', 'title' => 'Vlerëso besueshmërinë', 'detail' => 'Dallo faktet e regjistruara nga hipotezat që kërkojnë konfirmim.'],
                ['id' => 'document-response', 'title' => 'Dokumento përgjigjen', 'detail' => 'Shkruaj hapat e triagimit dhe personat që duhen njoftuar sipas procedurës.'],
            ],
        ],
    ];
}

function redlabBuiltinAcademyCatalog(): array
{
    return [
        'cybersecurity-fundamentals' => [
            'title' => 'Cybersecurity Fundamentals',
            'category' => 'Bazat e sigurisë',
            'category_slug' => 'foundations',
            'difficulty' => 'Fillestar',
            'duration' => '2 mësime · rreth 20 minuta',
            'description' => 'Konceptet bazë të sigurisë, menaxhimit të rrezikut dhe kontrollit të qasjes.',
            'lessons' => [
                [
                    'slug' => 'security-triad',
                    'title' => 'Konfidencialiteti, integriteti dhe disponueshmëria',
                    'objectives' => [
                        'Të shpjegosh tri objektivat e modelit CIA.',
                        'Të dallosh llojin e ndikimit në një shembull praktik.',
                    ],
                    'sections' => [
                        ['heading' => 'Tri objektiva plotësuese', 'body' => 'Konfidencialiteti kufizon informacionin te personat e autorizuar. Integriteti ndihmon që të dhënat të mbeten të sakta dhe të mos ndryshohen pa leje. Disponueshmëria siguron që sistemet dhe informacioni të jenë gati kur përdoruesit e autorizuar kanë nevojë për to.'],
                        ['heading' => 'Përdorimi në vendimmarrje', 'body' => 'Një kontroll mund të ndihmojë më shumë se një objektiv. Kopjet rezervë mbështesin disponueshmërinë, ndërsa kontrollet e ndryshimeve dhe verifikimi i kopjeve ndihmojnë integritetin. Zgjedhja e kontrolleve nis nga ndikimi që organizata dëshiron të ulë.'],
                    ],
                    'example' => ['title' => 'Shembull: klinikë e vogël', 'body' => 'Të dhënat e pacientëve duhet të shihen vetëm nga stafi i autorizuar (konfidencialitet), të mbeten të sakta pas përditësimit (integritet) dhe të jenë të qasshme gjatë kujdesit ndaj pacientit (disponueshmëri).'],
                ],
                [
                    'slug' => 'identity-and-risk',
                    'title' => 'Identiteti, qasja dhe rreziku',
                    'objectives' => [
                        'Të përkufizosh kërcënimin, cenueshmërinë dhe rrezikun.',
                        'Të zbatosh parimin e privilegjit minimal në një rol pune.',
                    ],
                    'sections' => [
                        ['heading' => 'Nga evidenca te rreziku', 'body' => 'Kërcënimi është një shkak i mundshëm i dëmit; cenueshmëria është një dobësi që mund të shfrytëzohet; rreziku përshkruan mundësinë dhe ndikimin kur këto bashkëveprojnë. Vlerësimi i rrezikut ndihmon ekipet të zgjedhin masa proporcionale.'],
                        ['heading' => 'Privilegji minimal', 'body' => 'Çdo llogari duhet të ketë vetëm lejet e nevojshme për detyrat e saj. Rishikimi periodik i roleve dhe heqja e qasjes së panevojshme ulin gabimet dhe ndikimin e një llogarie të komprometuar. Autentikimi me shumë faktorë shton një pengesë për qasjen në llogari.'],
                    ],
                    'example' => ['title' => 'Shembull: ekip finance', 'body' => 'Një praktikant që përgatit raporte mund të ketë qasje vetëm për lexim te raportet e nevojshme. Lejet për pagesa dhe administrim mbeten te rolet përkatëse dhe rishikohen nga pronari i sistemit.'],
                ],
            ],
        ],
        'network-security-fundamentals' => [
            'title' => 'Network Security Fundamentals',
            'category' => 'Siguria e rrjetit',
            'category_slug' => 'network-security',
            'difficulty' => 'Fillestar',
            'duration' => '2 mësime · rreth 20 minuta',
            'description' => 'Segmentimi, kufijtë e besimit dhe monitorimi i sigurt i rrjeteve organizative.',
            'lessons' => [
                [
                    'slug' => 'network-zones',
                    'title' => 'Zona dhe segmentim i rrjetit',
                    'objectives' => [
                        'Të shpjegosh pse rrjeti ndahet në zona me qëllim të ndryshëm.',
                        'Të përshkruash si rregullat e trafikut kufizojnë lëvizjen mes zonave.',
                    ],
                    'sections' => [
                        ['heading' => 'Kufijtë e besimit', 'body' => 'Segmentimi grupon pajisjet sipas funksionit dhe nivelit të besimit. Rrjeti i mysafirëve, pajisjet e punës dhe sistemet e administrimit zakonisht kanë nevoja të ndryshme. Rregullat mes zonave duhet të lejojnë vetëm komunikimin e kërkuar për shërbimin.'],
                        ['heading' => 'Administrim i ndarë', 'body' => 'Qasja administrative mund të kufizohet në një zonë të dedikuar dhe në pajisje të menaxhuara. Kjo e bën më të qartë kush mund të ndryshojë konfigurimin dhe ul numrin e sistemeve që ekspozohen ndaj gabimeve të zakonshme.'],
                    ],
                    'example' => ['title' => 'Shembull: zyrë me Wi-Fi për vizitorë', 'body' => 'Vizitorët marrin qasje në internet, ndërsa rrjeti i brendshëm i punës dhe zona e administrimit mbeten të ndara. Ekipi dokumenton cilat shërbime duhet të kalojnë mes zonave dhe arsyen e tyre.'],
                ],
                [
                    'slug' => 'monitoring-network-traffic',
                    'title' => 'Monitorimi dhe log-et e rrjetit',
                    'objectives' => [
                        'Të përshkruash si log-et ndihmojnë zbulimin dhe hetimin.',
                        'Të dallosh një devijim që kërkon shqyrtim nga një përfundim i konfirmuar.',
                    ],
                    'sections' => [
                        ['heading' => 'Krijo një bazë krahasimi', 'body' => 'Një bazë e sjelljes së zakonshme ndihmon ekipin të vërejë ndryshime. Log-et e autentikimit, DNS-it, proxy-t dhe pajisjeve të rrjetit japin pamje të ndryshme; koha e sinkronizuar dhe burimi i shënuar e bëjnë korrelacionin më të dobishëm.'],
                        ['heading' => 'Nga sinjali te hetimi', 'body' => 'Një alarm është pikënisje për shqyrtim, jo provë e vetme për një incident. Analisti verifikon kontekstin, ruan evidencën sipas procedurës dhe përshkallëzon kur kriteret e organizatës plotësohen.'],
                    ],
                    'example' => ['title' => 'Shembull: rritje e papritur e trafikut', 'body' => 'Nëse një stacion pune dërgon më shumë kërkesa se zakonisht, ekipi krahason log-et e pajisjes, DNS-it dhe proxy-t, pastaj pyet pronarin për ndryshimet e planifikuara përpara se të marrë masa.'],
                ],
            ],
        ],
        'cloud-security-fundamentals' => [
            'title' => 'Cloud Security Fundamentals',
            'category' => 'Siguria cloud',
            'category_slug' => 'cloud-security',
            'difficulty' => 'Fillestar',
            'duration' => '2 mësime · rreth 20 minuta',
            'description' => 'Përgjegjësitë e përbashkëta, identitetet dhe dukshmëria në mjedise cloud.',
            'lessons' => [
                [
                    'slug' => 'shared-responsibility',
                    'title' => 'Modeli i përgjegjësisë së përbashkët',
                    'objectives' => [
                        'Të shpjegosh pse përgjegjësitë ndahen mes ofruesit dhe klientit.',
                        'Të identifikosh kontrollet që organizata duhet t’i konfigurojë vetë.',
                    ],
                    'sections' => [
                        ['heading' => 'Ndarja varet nga shërbimi', 'body' => 'Ofruesi cloud mbron infrastrukturën bazë të shërbimit. Organizata zakonisht mbetet përgjegjëse për llogaritë, lejet, të dhënat dhe konfigurimet që zgjedh. Kufiri i saktë ndryshon sipas llojit të shërbimit dhe duhet kontrolluar në dokumentacionin e ofruesit.'],
                        ['heading' => 'Konfigurimi është pjesë e sigurisë', 'body' => 'Rishikimi i identiteteve, ruajtja e sigurt e çelësave dhe zgjedhja e ekspozimit të rrjetit janë përgjegjësi që organizata duhet t’i planifikojë. Pronari i shërbimit dhe ekipi i sigurisë duhet të bien dakord për kontrollet dhe evidencën.'],
                    ],
                    'example' => ['title' => 'Shembull: shërbim aplikacioni', 'body' => 'Ofruesi mirëmban qendrën e të dhënave dhe pajisjet bazë; ekipi i aplikacionit menaxhon përdoruesit, të dhënat dhe konfigurimin e qasjes së aplikacionit.'],
                ],
                [
                    'slug' => 'cloud-identity-and-logging',
                    'title' => 'Identitetet dhe auditimi cloud',
                    'objectives' => [
                        'Të dallosh rolet e përdoruesve nga identitetet e shërbimeve.',
                        'Të përshkruash si log-et e auditimit mbështesin shqyrtimin e ndryshimeve.',
                    ],
                    'sections' => [
                        ['heading' => 'Role me kufij të qartë', 'body' => 'Qasja caktohet sipas përgjegjësisë dhe kufizohet te burimet e nevojshme. Identitetet e shërbimeve duhet të kenë pronar, përdorim të dokumentuar dhe kredenciale të menaxhuara sipas praktikave të organizatës.'],
                        ['heading' => 'Log-et e auditimit', 'body' => 'Regjistrat e hyrjeve dhe ndryshimeve ndihmojnë t’i përgjigjemi pyetjes kush ndryshoi çfarë dhe kur. Ruajtja e tyre në një vend të menaxhuar, me kufij të përshtatshëm qasjeje, ndihmon hetimin dhe shqyrtimin periodik.'],
                    ],
                    'example' => ['title' => 'Shembull: rishikim para publikimit', 'body' => 'Ekipi shqyrton listën e roleve dhe një raport fiktiv auditimi për të konfirmuar që shërbimi ka vetëm qasje të nevojshme dhe që ndryshimet e rëndësishme regjistrohen.'],
                ],
            ],
        ],
    ];
}

function redlabIntroQuiz(): array
{
    return [
        [
            'question' => 'Cili objektiv i modelit CIA lidhet drejtpërdrejt me qasjen në shërbim kur nevojitet?',
            'options' => ['a' => 'Konfidencialiteti', 'b' => 'Integriteti', 'c' => 'Disponueshmëria', 'd' => 'Anonimiteti'],
            'correct' => 'c',
            'explanation' => 'Disponueshmëria synon që përdoruesit e autorizuar të kenë qasje te shërbimi kur u duhet.',
        ],
        [
            'question' => 'Çfarë kërkon parimi i privilegjit minimal?',
            'options' => ['a' => 'Të gjithë përdoruesit të kenë qasje administratori', 'b' => 'Çdo llogari të ketë vetëm lejet e nevojshme për detyrën', 'c' => 'Lejet të mos rishikohen pas krijimit', 'd' => 'Të përdoret një llogari e përbashkët për ekipin'],
            'correct' => 'b',
            'explanation' => 'Privilegji minimal kufizon lejet te ato që kërkohen për punën e caktuar.',
        ],
        [
            'question' => 'Pse organizatat i ndajnë rrjetet në zona?',
            'options' => ['a' => 'Për të hequr nevojën për identitete', 'b' => 'Për ta bërë çdo pajisje publike', 'c' => 'Për të kufizuar komunikimin te rrjedhat e nevojshme', 'd' => 'Për të ndaluar mbledhjen e log-eve'],
            'correct' => 'c',
            'explanation' => 'Segmentimi krijon kufij dhe lejon kontroll më të qartë të komunikimit mes grupeve të pajisjeve.',
        ],
        [
            'question' => 'Cila deklaratë për përgjegjësinë e përbashkët cloud është më e saktë?',
            'options' => ['a' => 'Ofruesi dhe klienti ndajnë kontrolle sipas shërbimit', 'b' => 'Ofruesi menaxhon çdo llogari dhe leje të klientit', 'c' => 'Klienti menaxhon qendrën fizike të të dhënave', 'd' => 'Nuk nevojitet rishikim i konfigurimeve'],
            'correct' => 'a',
            'explanation' => 'Përgjegjësitë ndahen dhe kufiri i saktë varet nga lloji i shërbimit cloud.',
        ],
        [
            'question' => 'Çfarë roli kanë log-et e auditimit gjatë një shqyrtimi?',
            'options' => ['a' => 'Zëvendësojnë të gjitha kontrollet e qasjes', 'b' => 'Ndihmojnë të shihet kush bëri ndryshime dhe kur', 'c' => 'Garantojnë se nuk ka pasur incident', 'd' => 'Fshijnë automatikisht llogaritë e panevojshme'],
            'correct' => 'b',
            'explanation' => 'Log-et japin evidencë për hyrje dhe ndryshime; ato ndihmojnë shqyrtimin, por nuk provojnë vetë se çdo sistem është i sigurt.',
        ],
    ];
}

require_once __DIR__ . '/security.php';

function redlabLoadMissionProgress(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT mission_slug, status, completed_steps FROM mission_progress WHERE user_id = ?');
    $stmt->execute([$userId]);
    $progress = [];

    foreach ($stmt->fetchAll() as $row) {
        $steps = json_decode($row['completed_steps'], true);
        $progress[$row['mission_slug']] = [
            'status' => $row['status'],
            'completed_steps' => is_array($steps) ? $steps : [],
        ];
    }

    return $progress;
}

function redlabSaveMissionProgress(PDO $pdo, int $userId, string $slug, string $status, array $completedSteps): void
{
    $completedStepsJson = json_encode(array_values($completedSteps));
    $completedStepsJson = $completedStepsJson === false ? '[]' : $completedStepsJson;
    $completedAt = $status === 'completed' ? date('Y-m-d H:i:s') : null;

    $check = $pdo->prepare('SELECT 1 FROM mission_progress WHERE user_id = ? AND mission_slug = ?');
    $check->execute([$userId, $slug]);

    if ($check->fetchColumn()) {
        $stmt = $pdo->prepare('UPDATE mission_progress SET status = ?, completed_steps = ?, completed_at = ? WHERE user_id = ? AND mission_slug = ?');
        $stmt->execute([$status, $completedStepsJson, $completedAt, $userId, $slug]);
        return;
    }

    $stmt = $pdo->prepare('INSERT INTO mission_progress (user_id, mission_slug, status, completed_steps, completed_at) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $slug, $status, $completedStepsJson, $completedAt]);
}

function redlabLoadAcademyProgress(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT course_slug, lesson_slug FROM academy_lesson_progress WHERE user_id = ?');
    $stmt->execute([$userId]);
    $progress = [];

    foreach ($stmt->fetchAll() as $row) {
        $progress[$row['course_slug']][$row['lesson_slug']] = true;
    }

    return $progress;
}

function redlabSetLessonComplete(PDO $pdo, int $userId, string $courseSlug, string $lessonSlug, bool $isComplete): void
{
    if ($isComplete) {
        $stmt = $pdo->prepare('INSERT IGNORE INTO academy_lesson_progress (user_id, course_slug, lesson_slug) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $courseSlug, $lessonSlug]);
        return;
    }

    $stmt = $pdo->prepare('DELETE FROM academy_lesson_progress WHERE user_id = ? AND course_slug = ? AND lesson_slug = ?');
    $stmt->execute([$userId, $courseSlug, $lessonSlug]);
}

function redlabContentCatalog(string $kind, array $builtins, bool $localized=true): array
{
    require_once __DIR__ . '/../config/database.php';
    $stmt=getDBConnection()->prepare('SELECT slug,content_json,published FROM learning_content WHERE kind=?');
    $stmt->execute([$kind]);
    foreach ($stmt as $row) {
        if (!$row['published']) { unset($builtins[$row['slug']]); continue; }
        $data=json_decode($row['content_json'],true);
        if (is_array($data)) {
            if ($localized) {
                $lang=function_exists('redlabLanguage') ? redlabLanguage() : 'sq';
                if ($lang==='en' && isset($data['translations']['en']) && is_array($data['translations']['en'])) $data=$data['translations']['en'];
                else unset($data['translations']);
            }
            $builtins[$row['slug']]=$data;
        }
    }
    return $builtins;
}
function redlabMissionCatalog(bool $localized=true): array { return redlabContentCatalog('mission',redlabBuiltinMissionCatalog(),$localized); }
function redlabAcademyCatalog(bool $localized=true): array { return redlabContentCatalog('course',redlabBuiltinAcademyCatalog(),$localized); }
