<?php

/**
 * Scenario questions used only in the practice tests.
 */
function redlabAcademyPracticeQuestion(string $slug, int $block): array
{
    $cases = [
        'academy-beginner' => [
            ['Dy PC në të njëjtin subnet ndajnë të njëjtën IP. Çfarë ndryshon para se ta përsëritësh ping-un? | Two PCs on the same subnet share an IP address. What do you change before trying ping again?',
                'Cakto një IP unike për secilin PC | Assign a unique IP to each PC', 'Cakto të njëjtin emër për të dy PC-të | Give both PCs the same name', 'Ndrysho vetëm adresën e gateway-t | Change only the gateway address'],
            ['Një email i papritur kërkon një pagesë dhe lidhja çon në një emër të panjohur. Çfarë bën së pari? | An unexpected email requests a payment and links to an unfamiliar name. What do you do first?',
                'Verifiko nga një kontakt i njohur | Verify through a known contact', 'Plotëso formularin nga emaili | Fill in the linked form', 'Konfirmo duke iu përgjigjur emailit | Confirm by replying to the email'],
        ],
        'academy-intermediate' => [
            ['Vizitorët duhet të hapin vetëm një portal, pa qasje te rrjeti i stafit. Çfarë teston? | Guests should reach only one portal, with no access to the staff network. What do you test?',
                'Portalin e lejuar dhe një rrjedhë drejt stafit që duhet të refuzohet | The allowed portal and a staff flow that should be denied', 'Vetëm portalin | Only the portal', 'Vetëm shpejtësinë e lidhjes | Only the connection speed'],
            ['Pas një ndryshimi të firewall-it, shërbimi kritik dështon dhe kushti i rikthimit është plotësuar. Çfarë bën? | A critical service fails after a firewall change and rollback criteria are met. What do you do?',
                'Rikthe konfigurimin e ruajtur dhe verifiko shërbimin | Restore the saved configuration and verify service', 'Blloko të gjitha shërbimet pa plan | Block all services without a plan', 'Prit derisa të mbarojë dita e punës | Wait until the end of the day'],
        ],
        'academy-advanced' => [
            ['Shërbimi përgjigjet pas izolimit, por kontrolli i lejeve ende dështon. Cili është hapi i duhur? | The service responds after isolation, but permission checks still fail. What should happen next?',
                'Vazhdo verifikimin para se të rihapësh shërbimin | Continue verification before reopening the service', 'Rihape sepse serveri përgjigjet | Reopen it because the server responds', 'Hiq kontrollet e lejeve nga plani | Remove permission checks from the plan'],
            ['Dy ekipa japin shpjegime të ndryshme për një incident. Si përgatit dorëzimin? | Two teams give different explanations for an incident. How do you prepare the handover?',
                'Ndaj faktet nga hipotezat dhe cakto verifikimin vijues | Separate facts from hypotheses and assign the next verification', 'Zgjidh shpjegimin e raportuar i pari | Choose the explanation reported first', 'Hiq referencat para dorëzimit | Remove references before handing over'],
        ],
        'academy-senior' => [
            ['Rikthimi zgjati 80 minuta. RTO ishte 60 minuta. Të dhënat e humbura ishin 25 minuta, me RPO 30. Cili objektiv u arrit? | Recovery took 80 minutes against a 60-minute RTO. Data loss was 25 minutes against an RPO of 30. Which target was met?',
                'Vetëm RPO | Only RPO', 'Vetëm RTO | Only RTO', 'Të dy objektivat | Both targets'],
            ['Ushtrimi tregoi se ofruesi kritik nuk po arrin afatin e rikthimit. Çfarë regjistron? | An exercise shows a critical supplier misses its recovery target. What do you record?',
                'Ndikimin, pronarin, afatin dhe planin e ritestimit | Impact, owner, deadline and retest plan', 'Vetëm numrin total të ushtrimeve | Only the total exercise count', 'Një rezultat pozitiv pa kontekst | An unqualified passing result'],
        ],
    ];
    [$prompt, $first, $second, $third] = $cases[$slug][$block - 1];
    $pick = static fn (string $text): string => explode(' | ', $text, 2)[redlabLanguage() === 'en' ? 1 : 0];
    return [
        'question' => $pick($prompt),
        'options' => array_map($pick, ['a' => $first, 'b' => $second, 'c' => $third]),
        'correct' => 'a',
    ];
}
