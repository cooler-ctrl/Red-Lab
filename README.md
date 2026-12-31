# RedLab

Platformë edukative PHP/MySQL për topologji virtuale, misione dhe Academy.

## Instalimi në XAMPP

Vendose dosjen në `htdocs/redlab`. Për një instalim të ri importo `database/redlab.sql`, pastaj `database/upgrade_workspace.sql`, `database/upgrade_network_models.sql` dhe `database/upgrade_account_support.sql`. Për një instalim ekzistues bëj backup të databazës dhe importo vetëm migrimet që mungojnë, përfshirë `database/upgrade_mission_academy.sql`, `database/upgrade_workspace.sql`, `database/upgrade_network_models.sql` dhe `database/upgrade_account_support.sql`. Migrimet krijojnë tabela nëse mungojnë.

Hap `http://localhost/redlab/`. Konfigurimi lokal përdor databazën `redlab`. Variablat `REDLAB_DB_HOST`, `REDLAB_DB_NAME`, `REDLAB_DB_USER` dhe `REDLAB_DB_PASS` mund të vendosen në mjedisin e PHP-së. Për publikim përdor një përdorues të kufizuar të databazës, HTTPS dhe kredenciale të veçanta.

Për administrator të ri, cakto në mjedisin e terminalit `REDLAB_ADMIN_USERNAME`, `REDLAB_ADMIN_EMAIL` dhe `REDLAB_ADMIN_PASSWORD` (minimumi 10 karaktere), pastaj ekzekuto `php scripts/create-admin.php`. Hiqi variablat e fjalëkalimit pas përdorimit.

## Laboratori

Ruaj projektin nga editori dhe hape nga Projektet. Autosave aktivizohet për projektet që janë ruajtur të paktën një herë. Ctrl/Cmd+Z, Shift+Z, C, V dhe S përdoren për historinë, kopjimin dhe ruajtjen. Ctrl/Cmd+klik zgjedh disa pajisje. Portet dhe llojet e lidhjeve menaxhohen nga paneli i laboratorit.

Virtual Ping modelon lidhjet IPv4 brenda të njëjtit subnet dhe VLAN, përmes switch-eve dhe firewall-eve virtuale. Rutimi i modeluar mbështet një router ose firewall ndërmjet dy subnet-eve kur ndërfaqet dhe gateway-t janë konfiguruar. Simulimet janë lokale dhe vizuale. Kontrollet mbrojtëse kanë rregulla të thjeshtuara edukative.

## Mësimi

Academy hapet me programin Beginner, Intermediate, Advanced dhe Senior. Kurset e pavarura, progresi i tyre dhe kuizi hyrës gjenden te Materiale shtesë. Administratori mund të redaktojë kurset e pavarura dhe misionet përmes formatit JSON në panel. Kuizet mund të përfshihen në përmbajtje me fushën `quiz`. Certifikata e printueshme kërkon përfundimin e mësimeve dhe të paktën 70% në kuiz. XP dhe badges llogariten nga progresi. Leaderboard kërkon pjesëmarrje vullnetare.

## Pajisjet dhe lidhjet

Zvarrit PC, Server, një model Switch, Router, Laptop ose Access Point. Pajisjet fundore marrin IP virtuale dhe gateway 192.168.1.1. Router Home nis me 192.168.1.1 kur adresa është e lirë. Për Ethernet përdor veglën Lidh dhe zgjidh dy pajisje. Për Wi-Fi vendos Laptop pranë një AP ose Router Home me të njëjtin SSID dhe VLAN. Vija e gjelbër tregon lidhjen virtuale. Ndrysho rrezen dhe SSID te vetitë.

Virtual Ping kontrollon lidhjen fizike ose Wi-Fi dhe VLAN-in. Brenda të njëjtit subnet gateway nuk nevojitet. Për subnet-e të ndryshme cakto gateway dhe ndërfaqet shtesë të routerit me formatin port,IP,maskë,VLAN, një rresht për ndërfaqe. VLAN-et e porteve të switch-it caktohen me formatin port:VLAN, të ndara me presje. Simulimi mbështet një router ndërmjet dy subnet-eve.

Ruaj nga editori dhe hap Projektet për ta rihapur. Në phpMyAdmin databaza `redlab` përmban tabelat `projects`, `devices`, `connections` dhe `project_documents`. Modelet dhe parametrat Wi-Fi ruhen në dokumentin e projektit.

Testet e modelit virtual ekzekutohen me `node tests/network-model.test.js`.

## Port Scan virtual

Në Attack Mode zgjidh Port Scan, pastaj pajisjen burim dhe objektiv. Rezultatet për TCP dhe UDP mbulojnë portet 0–65535, me filtra, faqe dhe eksport CSV. Porta 0 shënohet e rezervuar. Në vetitë e pajisjes cakto shërbimet virtuale me nga një rresht si `tcp,80,HTTP` ose `udp,53,DNS`. Rregullat përdorin formatin `tcp,22,filter`, `any,*,allow` ose `udp,53,reject`. Rregulli i parë që përputhet në secilën pajisje zbatohet. Pa rrugë në topologji, skanimi raporton mungesën e lidhjes. Rezultatet bazohen te modeli virtual dhe konfigurimi i ruajtur, pa dërguar trafik në rrjete reale.

## Gjuha / Language

Përdor zgjedhësin 🌐 në krye të faqes për të kaluar mes Shqip dhe English. Zgjedhja ruhet në shfletues dhe zbatohet edhe pas hyrjes në llogari. Emrat e projekteve dhe të pajisjeve që vendos përdoruesi ruhen siç janë shkruar.

Për kurse dhe misione të reja, administratori mund të plotësojë edhe fushën English në ndërtuesin e përmbajtjes. Butoni për kopjimin e strukturës ndihmon në përgatitjen e përkthimit. Identifikuesit e mësimeve, hapave dhe alternativave të kuizit duhet të përputhen. Nëse përkthimi mungon, shfaqet përmbajtja origjinale.

## Attack Mode: skenarët virtualë

Në editor ka 27 skenarë në pesë kategori. Zgjidh një skenar në panelin majtas dhe cakto burimin, objektivin dhe nivelin në panelin djathtas. Mund t’i zgjedhësh pajisjet edhe në canvas. Kontrollet te Defend Mode ndikojnë në rezultatin e modelit.

Simulimi përdor lidhjet, VLAN-et, shërbimet dhe rregullat virtuale. Për skenarët që kërkojnë shërbime, shërbimi përkatës duhet të jetë aktiv dhe i arritshëm. Kontrollet dhe pragjet e IDS janë modele të thjeshtuara për mësim. Rezultati nuk verifikon cenueshmëri reale dhe nuk dërgon trafik në rrjet.

Testet ekzekutohen me `node tests/scenario-model.test.js` dhe `node tests/network-model.test.js`.

## Defend Mode

Ka 25 kontrolle virtuale në pesë kategori. Kërkimi gjen kontrolle në shqip dhe anglisht. Aktivizo kontrollet majtas dhe shqyrto listën aktive djathtas. Kontrollet mund të çaktivizohen individualisht ose së bashku.

Skenarët dallojnë parandalimin, zbutjen dhe zbulimin. Rregullat dhe pragjet janë thjeshtime për ushtrime dhe nuk konfigurojnë pajisje reale. Kontrollet ruhen në dokumentin e projektit dhe në tabelën ekzistuese të rregullave me identifikuesin në `rule_config`.

Testet e kontrolleve ekzekutohen me `node tests/defense-model.test.js`.

## Firewall virtual dhe prova të komunikimit

Në projekt bosh hap Laboratori → LAN + Firewall. Ky shembull lidh PC-në me serverin përmes një firewall-i transparent në të njëjtin VLAN. Lejon TCP 443 dhe bllokon trafikun tjetër si parazgjedhje. Firewall-et e projekteve të vjetra lejojnë trafikun pa rregull përputhës për të ruajtur sjelljen ekzistuese.

Zgjidh pajisjen Firewall te Dizajn dhe hap Firewall · Rules. Mund të ndryshosh deri në 64 rregulla për pajisje. Përdor IPv4, CIDR ose * për adresat dhe portë bosh për të gjitha portet. Lëviz një rregull nga numri i tij ose me shigjeta. Rregulli i parë aktiv që përputhet vendos për atë firewall. Zbato ndryshimet dhe ruaj projektin. Filtrat ekzistues të porteve vlejnë edhe pas një vendimi ALLOW. Rregullat zbatohen në drejtimin e provës, pa gjendje sesioni ose NAT.

Laboratori → Firewall teston TCP, UDP ose ICMP. Trafiku virtual te konsola tregon 500 provat e fundit të sesionit me filtrim dhe eksport CSV. Numëruesit pranë rregullave tregojnë përputhjet e provave të politikave dhe Ping në memorien e sesionit. Nuk numërojnë paketa fizike. Një provë TCP e lejuar mund të japë CLOSED kur nuk ka shërbim aktiv.

Te Defend Mode zgjidh gjithë rrjetin ose një objektiv. Kontrollet e objektivit u shtohen kontrolleve të rrjetit. Këto janë kontrolle skenarësh dhe nuk zëvendësojnë politikat e pajisjes Firewall. Butoni i energjisë te vetitë heq pajisjen e fikur nga rrugët virtuale pa fshirë kabllot.

Testet shtesë ekzekutohen me `node tests/firewall.test.js`.

## Ushtrimi i parë

Te Dashboard zgjidh **Provo ushtrimin e parë**. Editori hap një projekt të ri me PC, firewall dhe server. Testo ping-un me zarf, ndrysho rregullin ICMP nga ALLOW në DENY dhe testo sërish. Në fund mund ta ruash projektin. Te Laboratori, ushtrimi mund të niset nga një projekt i ri bosh.

## Kontakt dhe rikthim fjalëkalimi

Formulari Kontakt ruan mesazhet në databazë. Administratorët i lexojnë dhe i shënojnë si të trajtuara te Administrimi → Mesazhet e mbështetjes.

Rikthimi i fjalëkalimit përdor radhën në databazë dhe transportin standard të email-it të PHP-së. Vendos `REDLAB_PUBLIC_ORIGIN` në origjinën e njohur pa shteg dhe `REDLAB_MAIL_FROM` në adresën dërguese. Konfiguro transportin e PHP-së, pastaj ekzekuto `php scripts/send-recovery-mail.php` rregullisht, për shembull çdo minutë, me të njëjtin konfigurim si aplikacioni. Për prova lokale pranohet një origjinë HTTP në localhost ose 127.0.0.1. Email-i real kërkon transport të konfiguruar. Lidhja skadon pas 30 minutash dhe një rikthim i suksesshëm mbyll sesionet e mëparshme të llogarisë.
