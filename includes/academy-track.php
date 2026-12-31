<?php

/**
 * Curriculum entries contain a lecture, an example and a bank of three questions.
 * Each bilingual entry is written as Albanian | English.
 */
function redlabAcademyTrack(): array
{
    $levels = [
        'academy-beginner' => ['Beginner', 'Themelet e sigurisë | Security foundations',
            'Mëso konceptet bazë dhe ndërto rrjetin tënd të parë virtual. | Learn the fundamentals and build your first virtual network.', [
            ['cia', 'Konfidencialiteti, integriteti dhe disponueshmëria | Confidentiality, integrity and availability',
                'Dallo tri qëllimet e sigurisë. | Distinguish the three security goals.',
                'Konfidencialiteti kufizon kush mund t’i lexojë të dhënat. Integriteti mbron saktësinë e tyre. Disponueshmëria siguron që përdoruesit e autorizuar t’i kenë kur u duhen. | Confidentiality limits who can read data. Integrity preserves its accuracy. Availability keeps it accessible to authorized users when needed.',
                'Në një regjistër shkolle, lejet mbrojnë privatësinë, historiku tregon ndryshimet e notave dhe kopjet rezervë ndihmojnë rikthimin pas një ndërprerjeje. | In a school register, permissions protect privacy, history records grade changes and backups help restore service after an outage.', [
                ['Cili qëllim mbron notat nga ndryshimi i paautorizuar? | Which goal protects grades from unauthorized changes?', 'Integriteti | Integrity', 'Disponueshmëria | Availability', 'Konfidencialiteti | Confidentiality', 'Integriteti mbron saktësinë e të dhënave. | Integrity preserves the accuracy of data.'],
                ['Cili qëllim rrezikohet kur serveri del jashtë shërbimit? | Which goal is threatened when the server goes offline?', 'Disponueshmëria | Availability', 'Konfidencialiteti | Confidentiality', 'Integriteti | Integrity', 'Gjatë ndërprerjes përdoruesit nuk mund ta hapin shërbimin. | During the outage, users cannot access the service.'],
                ['Cili qëllim mbrohet duke kufizuar leximin e regjistrit? | Which goal is protected by restricting access to read the register?', 'Konfidencialiteti | Confidentiality', 'Disponueshmëria | Availability', 'Integriteti | Integrity', 'Kufizimi i leximit mbron të dhënat nga zbulimi. | Restricting reads protects data from disclosure.'],
            ]],
            ['topology', 'Pajisjet e rrjetit | Network devices',
                'Shpjego rolin e switch-it dhe router-it. | Explain the roles of switches and routers.',
                'Një switch lidh pajisjet brenda rrjetit lokal dhe përcjell frame sipas adresave MAC. Router-i përcjell paketa IP ndërmjet rrjeteve. Access point-i u jep pajisjeve Wi-Fi hyrje në rrjetin lokal. | A switch connects devices on a local network and forwards frames by MAC address. A router forwards IP packets between networks. An access point gives Wi-Fi devices access to the local network.',
                'Në RedLab vendos dy PC dhe një switch. Lidhi të dy PC-të te switch-i dhe përdor Virtual Ping. Pastaj krahasoje me topologjinë ku një PC është i palidhur. | In RedLab place two PCs and a switch. Attach both PCs to the switch and use Virtual Ping. Compare it with a topology where one PC is disconnected.', [
                ['Cila pajisje përcjell paketa ndërmjet rrjeteve IP? | Which device forwards packets between IP networks?', 'Router-i | Router', 'Switch-i i shtresës 2 | Layer 2 switch', 'Access point-i | Access point', 'Router-i merr vendime në bazë të adresave IP. | A router makes forwarding decisions based on IP addresses.'],
                ['Cila adresë përdoret nga një switch i shtresës 2? | Which address does a Layer 2 switch use?', 'MAC | MAC', 'Gateway | Gateway', 'URL | URL', 'Switch-i mëson në cilin port shfaqet një adresë MAC. | The switch learns which port a MAC address appears on.'],
                ['Çfarë pajisjeje i duhet një laptopi për hyrje Wi-Fi në LAN? | Which device provides a laptop Wi-Fi access to the LAN?', 'Access point | Access point', 'Switch pa radio | Switch without a radio', 'Server DNS | DNS server', 'Access point-i lidh klientët pa kabllo me LAN-in. | The access point connects wireless clients to the LAN.'],
            ]],
            ['ipv4', 'IPv4, maska dhe gateway | IPv4, subnet masks and gateways',
                'Dallo një destinacion lokal nga një destinacion në rrjet tjetër. | Distinguish local destinations from destinations on another network.',
                'Maska përcakton pjesën e adresës IPv4 që përfaqëson rrjetin. Me maskën 255.255.255.0, 192.168.1.10 dhe 192.168.1.20 janë në të njëjtin subnet. Për një rrjet tjetër, pajisja përdor gateway-n e vet. | The mask defines the network part of an IPv4 address. With mask 255.255.255.0, 192.168.1.10 and 192.168.1.20 are in the same subnet. For another network, the device uses its gateway.',
                'Përdor këto dy adresa te PC-të në RedLab dhe provo ping-un përmes switch-it. Ndrysho PC-në e dytë në 192.168.2.20 dhe provo përsëri pa router. | Use those two addresses on the RedLab PCs and ping through the switch. Change the second PC to 192.168.2.20 and try again without a router.', [
                ['Cili destinacion është lokal për 192.168.1.10/24? | Which destination is local to 192.168.1.10/24?', '192.168.1.20', '192.168.2.20', '192.168.10.20', 'Në /24, tri pjesët e para identifikojnë rrjetin. | In a /24, the first three octets identify the network.'],
                ['Çfarë përdor pajisja për të arritur një subnet tjetër? | What does a device use to reach another subnet?', 'Gateway-n e parazgjedhur | Default gateway', 'Një adresë identike me destinacionin | The same address as the destination', 'Emrin e PC-së | The PC name', 'Gateway përcjell trafikun jashtë subnet-it lokal. | The gateway forwards traffic outside the local subnet.'],
                ['Çfarë kontrollon së pari kur dy PC lokale kanë të njëjtën IP? | What should you fix first when two local PCs have the same IP?', 'Cakto një IP unike për secilin PC | Give each PC a unique IP', 'Ndrysho emrat e PC-ve | Rename the PCs', 'Shto një DNS tjetër | Add another DNS server', 'Adresat e dyfishta shkaktojnë konflikt në rrjetin lokal. | Duplicate addresses cause conflicts on the local network.'],
            ]],
            ['identity', 'Llogaritë, MFA dhe privilegji minimal | Accounts, MFA and least privilege',
                'Dallo verifikimin e identitetit nga dhënia e lejeve. | Distinguish verifying identity from granting permissions.',
                'Autentikimi verifikon identitetin, ndërsa autorizimi cakton çfarë lejohet pas hyrjes. MFA përdor faktorë të ndryshëm, si një fjalëkalim dhe një çelës sigurie. Privilegji minimal i jep secilit rol vetëm qasjen që i duhet. | Authentication verifies identity, while authorization determines what is allowed after sign-in. MFA uses distinct factors, such as a password and a security key. Least privilege gives each role only the access it needs.',
                'Një punonjës që vetëm lexon raportet mund të përdorë një llogari me leje leximi dhe MFA. Ndryshimi i raporteve i takon një roli tjetër. | A staff member who only reads reports can use an account with read access and MFA. Editing reports belongs to a different role.', [
                ['Çfarë cakton nëse një përdorues mund të ndryshojë raportin? | What determines whether a user may edit a report?', 'Autorizimi | Authorization', 'Autentikimi | Authentication', 'Disponueshmëria | Availability', 'Autorizimi kontrollon veprimet e lejuara. | Authorization controls permitted actions.'],
                ['Cili kombinim përdor dy faktorë të ndryshëm? | Which combination uses two distinct factors?', 'Fjalëkalim dhe çelës sigurie | Password and security key', 'Dy fjalëkalime | Two passwords', 'Fjalëkalim dhe pyetje sekrete | Password and security question', 'Çelësi është diçka që zotëron, fjalëkalimi diçka që di. | The key is something you have and the password is something you know.'],
                ['Çfarë i jep një përdoruesi që vetëm lexon raporte? | What access should someone who only reads reports receive?', 'Leje vetëm leximi | Read-only access', 'Leje administratori | Administrator access', 'Qasje për të fshirë raporte | Permission to delete reports', 'Lejet duhet të përputhen me detyrën. | Access should match the task.'],
            ]],
            ['recovery', 'Përditësimet dhe kopjet rezervë | Updates and backups',
                'Përgatit një rikthim të verifikueshëm të të dhënave. | Prepare a verifiable data recovery.',
                'Përditësimet korrigjojnë probleme në sistem, ndërsa kopjet rezervë mundësojnë rikthimin e të dhënave. Një kopje e veçuar nga sistemi burim mbetet e dobishme nëse burimi humbet. Testi i rikthimit kontrollon që kopja mund të përdoret. | Updates fix system problems, while backups enable data recovery. A copy separated from the source can remain useful after the source is lost. A restore test verifies that the backup is usable.',
                'Rikthe një kopje të një dosjeje prove në një vend tjetër. Hape dhe kontrollo që dokumentet e nevojshme përputhen me burimin. | Restore a sample folder to a separate location. Open it and verify that the required documents match their originals.', [
                ['Cili veprim jep provën më të mirë që kopja funksionon? | What best demonstrates that a backup works?', 'Kryej një rikthim prove | Perform a test restore', 'Ndrysho emrin e kopjes | Rename the backup', 'Kontrollo vetëm datën e kopjes | Check only the backup date', 'Rikthimi teston përdorshmërinë e të dhënave. | A restore tests whether the data is usable.'],
                ['Çfarë përfiton nga një kopje në një vend tjetër? | What does a backup in a separate location provide?', 'Mbrojtje kur burimi humbet | Protection when the source is lost', 'Përditësime automatike të sistemit | Automatic system updates', 'Qasje administrative | Administrator access', 'Ndarja zvogëlon rrezikun që burimi dhe kopja të humbin bashkë. | Separation reduces the chance that source and backup are lost together.'],
                ['Cili është roli kryesor i përditësimeve? | What is the primary role of updates?', 'Të korrigjojnë probleme në sistem | Fix issues in the system', 'Të zëvendësojnë testet e rikthimit | Replace restore tests', 'Të ruajnë automatikisht kopje të dokumenteve | Automatically back up documents', 'Përditësimet dhe kopjet rezervë adresojnë rreziqe të ndryshme. | Updates and backups address different risks.'],
            ]],
        ]],
        'academy-intermediate' => ['Intermediate', 'Mbrojtja e rrjetit | Network defense',
            'Puno me VLAN, rregulla firewall-i dhe log-e. | Work with VLANs, firewall rules and logs.', [
            ['segmentation', 'Segmentimi dhe VLAN | Segmentation and VLANs',
                'Ndaj pajisjet sipas rolit të tyre. | Separate devices by their role.',
                'VLAN-et ndajnë rrjetin logjikisht. Pajisjet e vizitorëve dhe sistemet e stafit mund të përdorin të njëjtën infrastrukturë fizike në segmente të ndryshme. Trafiku ndërmjet segmenteve kontrollohet në pikën e rutimit. | VLANs divide a network logically. Guest devices and staff systems can share physical infrastructure in separate segments. Traffic between segments is controlled at the routing boundary.',
                'Vendos vizitorët në VLAN 20 dhe stafin në VLAN 10. Lejo nga zona e vizitorëve vetëm trafikun e nevojshëm drejt shërbimit të caktuar. | Put guests in VLAN 20 and staff in VLAN 10. Allow only the required guest traffic to the designated service.', [
                ['Pse ndahen vizitorët dhe stafi në VLAN të ndryshme? | Why put guests and staff in separate VLANs?', 'Për të zbatuar kufij komunikimi | To enforce communication boundaries', 'Për të ndarë fjalëkalimin e stafit | To share the staff password', 'Për të shmangur politikat mes rrjeteve | To avoid policies between networks', 'Ndarja mundëson politika sipas zonës. | Separation enables policies by zone.'],
                ['Ku kontrollohet trafiku IP mes dy VLAN-eve? | Where is IP traffic between VLANs controlled?', 'Te pika e rutimit | At the routing boundary', 'Në emrin e pajisjes | In the device name', 'Te etiketa e kabllos | On the cable label', 'Trafiku ndërmjet segmenteve kalon te pajisja që i ruton. | Traffic between segments passes through the device that routes them.'],
                ['Cili kriter i ndan më mirë pajisjet? | Which criterion best separates devices?', 'Roli dhe nevoja për qasje | Role and access needs', 'Ngjyra e pajisjes | Device color', 'Rendi i blerjes | Purchase order', 'Grupimi sipas rolit e bën politikën më të kuptueshme. | Grouping by role makes policies easier to understand.'],
            ]],
            ['firewall', 'Politikat e firewall-it | Firewall policies',
                'Kontrollo nëse një rrjedhë e lejuar përputhet me rregullin. | Check whether an allowed flow matches a rule.',
                'Rregulli mund të përcaktojë burimin, destinacionin, protokollin dhe portin. Në RedLab zbatohet rregulli i parë që përputhet. Veprimi i parazgjedhur përdoret kur asnjë rregull nuk përputhet. | A rule can specify source, destination, protocol and port. RedLab applies the first matching rule. The default action applies when no rule matches.',
                'Në një LAN virtual lejo TCP 443 nga PC-ja te serveri dhe vendos refuzimin si parazgjedhje. Provo rrjedhën HTTPS dhe pastaj Virtual Ping për të parë dallimin me ICMP. | In a virtual LAN allow TCP 443 from the PC to the server and set the default action to deny. Test HTTPS traffic and then Virtual Ping to see how ICMP differs.', [
                ['Cili rregull zbatohet kur dy rregulla përputhen në RedLab? | Which rule applies when two rules match in RedLab?', 'Rregulli i parë që përputhet | First matching rule', 'Rregulli më i ri | Newest rule', 'Rregulli me portin më të lartë | Rule with the highest port', 'Renditja përcakton vendimin. | Rule order determines the decision.'],
                ['A e lejon një rregull vetëm për TCP 443 ping-un ICMP? | Does a rule for TCP 443 alone allow ICMP ping?', 'Jo, ICMP është protokoll tjetër | No, ICMP is a different protocol', 'Po, numri i portit është i njëjtë | Yes, the port number is the same', 'Po, nëse serveri ka DNS | Yes, if the server has DNS', 'Përputhja kontrollon protokollin e trafikut. | The match checks the traffic protocol.'],
                ['Çfarë vendos kur asnjë rregull nuk përputhet? | What determines the outcome when no rule matches?', 'Veprimi i parazgjedhur | Default action', 'Emri i serverit | Server name', 'Mosha e rregullit | Age of the rule', 'Firewall-i përdor politikën e parazgjedhur. | The firewall applies the default policy.'],
            ]],
            ['logs', 'Log-et dhe kronologjia | Logs and timelines',
                'Lidh ngjarje nga disa burime pa humbur kontekstin. | Correlate events from multiple sources without losing context.',
                'Log-et japin kohën, burimin dhe rezultatin e veprimeve. Për t’i krahasuar, mbaj orët të sinkronizuara, përdor të njëjtën zonë kohore dhe dallo faktin e regjistruar nga interpretimi. | Logs provide event times, sources and outcomes. To compare them, synchronize the clocks, use one time zone and distinguish recorded facts from interpretation.',
                'Një ndërprerje shfaqet në monitorim pas një ndryshimi. Vendosi të dyja ngjarjet në kronologji dhe verifiko lidhjen me log-et e shërbimit. | Monitoring shows an outage after a change. Put both events on a timeline and verify the connection with service logs.', [
                ['Çfarë ndihmon në krahasimin e orareve nga sisteme të ndryshme? | What helps compare timestamps from different systems?', 'Ora e sinkronizuar dhe zona e përbashkët kohore | Synchronized clocks and a common time zone', 'Emri i njëjtë i skedarit | Same filename', 'Renditja alfabetike | Alphabetical sorting', 'Kohët e krahasueshme ndihmojnë renditjen e ngjarjeve. | Comparable timestamps help order the events.'],
                ['A provon shkakun rendi kohor i dy ngjarjeve? | Does the timing of two events prove causation?', 'Jo, duhet verifikim me evidencë tjetër | No, you need corroborating evidence', 'Po, gjithmonë | Yes, always', 'Po, nëse të dyja janë në të njëjtën minutë | Yes, if both occur within one minute', 'Kronologjia tregon rendin dhe ndihmon verifikimin e hipotezave. | A timeline establishes order and helps verify hypotheses.'],
                ['Cila është një e dhënë konkrete në log? | Which is a concrete field in a log?', 'Koha e regjistruar | Recorded timestamp', 'Motivi i supozuar | Assumed motive', 'Përfundimi i hetimit | Investigation conclusion', 'Timestamp-i është evidencë e regjistruar. | A timestamp is recorded evidence.'],
            ]],
        ]],
        'academy-advanced' => ['Advanced', 'Operacionet e sigurisë | Security operations',
            'Vlerëso sinjalet e monitorimit dhe planifiko reagimin. | Assess monitoring signals and plan a response.', [
            ['triage', 'Klasifikimi i alarmeve | Alert triage',
                'Përcakto prioritetin dhe besueshmërinë e një alarmi. | Determine an alert’s priority and confidence.',
                'Fillimisht identifiko sistemin e prekur, rëndësinë për biznesin dhe cilësinë e evidencës. Një sinjal nga një burim mund të kërkojë verifikim me log-e të tjera. Dokumento supozimet dhe arsyen e prioritetit. | First identify the affected system, its business importance and the quality of the evidence. A signal from one source may need corroboration from other logs. Document assumptions and the reason for the priority.',
                'Pas një alarmi për hyrje të pazakontë, krahaso kohën dhe burimin me hyrjet e zakonshme dhe kërko konfirmim nga ekipi përgjegjës. | After an unusual sign-in alert, compare its time and source with normal sign-ins and seek confirmation from the responsible team.', [
                ['Çfarë përcakton prioritetin e një alarmi? | What determines an alert’s priority?', 'Ndikimi i mundshëm dhe forca e evidencës | Potential impact and strength of evidence', 'Vetëm ora e mbërritjes | Arrival time alone', 'Emri i rregullit | Rule name', 'Ndikimi dhe besueshmëria ndihmojnë në renditjen e punës. | Impact and confidence help prioritize work.'],
                ['Si vlerëson një alarm që vjen nga një burim i vetëm? | How should you assess an alert from a single source?', 'Kontrollo evidencë plotësuese | Check corroborating evidence', 'Shënoje gjithmonë si incident | Always mark it as an incident', 'Fshije menjëherë | Delete it immediately', 'Një burim i pavarur mund të përforcojë ose dobësojë hipotezën. | Another source can strengthen or weaken the hypothesis.'],
                ['Çfarë dokumenton gjatë klasifikimit? | What should you document during triage?', 'Evidencën, supozimet dhe arsyen e prioritetit | Evidence, assumptions and the reason for the priority', 'Vetëm etiketën e alarmit | The alert label alone', 'Vetëm emrin e operatorit | The operator’s name alone', 'Kjo u jep analizuesve kontekst për vendimin. | This gives reviewers the context for the decision.'],
            ]],
            ['containment', 'Kufizimi dhe rikthimi | Containment and recovery',
                'Zgjidh një veprim që kufizon ndikimin dhe mbështet rikthimin. | Choose an action that limits impact and supports recovery.',
                'Kufizimi pengon përhapjen e problemit. Rikthimi sjell shërbimin në një gjendje të verifikuar. Para rikthimit, ekipi duhet të kontrollojë që problemi është trajtuar dhe të identifikojë si do të matet funksionimi normal. | Containment limits the spread of an issue. Recovery returns service to a verified state. Before recovery, the team should verify that the issue is addressed and identify how normal operation will be measured.',
                'Izolo një pajisje të dyshimtë sipas planit të ekipit, ruaj log-et për shqyrtim dhe ktheje në përdorim pasi të kalojë kontrollet e miratuara. | Isolate a suspect device using the team’s plan, preserve its logs for review and return it to service after approved checks pass.', [
                ['Cili veprim është shembull kufizimi? | Which action is an example of containment?', 'Izolimi i pajisjes së prekur | Isolating the affected device', 'Rihapja e qasjes së plotë | Restoring full access immediately', 'Fshirja e kronologjisë | Deleting the timeline', 'Izolimi mund ta kufizojë përhapjen. | Isolation can limit spread.'],
                ['Çfarë duhet para rikthimit në përdorim? | What should happen before returning to service?', 'Verifiko korrigjimin dhe kalimin e kontrolleve | Verify remediation and passing checks', 'Anashkalo vlerësimin e shërbimit | Skip the service assessment', 'Ndalo dokumentimin | Stop documenting', 'Kontrollet e rikthimit mbështesin vendimin për rihapje. | Recovery checks support the decision to reopen service.'],
                ['Pse duhen ruajtur log-et gjatë reagimit? | Why preserve logs during response?', 'Për hetim dhe verifikim të vendimeve | For investigation and verification of decisions', 'Për të zëvendësuar rikthimin | To replace recovery', 'Për të ndryshuar orët e pajisjeve | To change device clocks', 'Log-et ndihmojnë të rindërtohet se çfarë ndodhi. | Logs help reconstruct what happened.'],
            ]],
            ['cloud', 'Lejet dhe auditimi në cloud | Cloud permissions and auditing',
                'Vlerëso qasjen e një shërbimi në burimet cloud. | Assess a service’s access to cloud resources.',
                'Modeli i përgjegjësisë së përbashkët varet nga lloji i shërbimit. Klienti zakonisht administron identitetet, të dhënat dhe konfigurimin e vet. Lejet specifike dhe log-et e auditimit ndihmojnë kontrollin e ndryshimeve. | The shared responsibility model depends on the service. The customer typically manages identities, data and their own configuration. Scoped permissions and audit logs help control changes.',
                'Një proces që ruan raporte në një dosje merr leje shkrimi për atë dosje. Ekipi kontrollon në auditim ndryshimet e politikave dhe përdorimin e identitetit të procesit. | A process that stores reports in a folder receives write permission for that folder. The team reviews policy changes and use of the process identity in audit logs.', [
                ['Çfarë i duhet një procesi që shkruan vetëm në një dosje? | What does a process that writes to one folder need?', 'Leje shkrimi të kufizuar te dosja | Write permission scoped to the folder', 'Administrim të të gjithë llogarisë | Account-wide administration', 'Qasje publike te të dhënat | Public access to the data', 'Lejet sipas burimit kufizojnë ndikimin e qasjes. | Resource-scoped access limits the impact of that access.'],
                ['Ku kërkon të dhëna për ndryshimet në politikën e qasjes? | Where do you look for access policy changes?', 'Te log-et e auditimit | Audit logs', 'Te cache-i i shfletuesit | Browser cache', 'Te lista e emrave të dosjeve | List of folder names', 'Auditimi lidh ndryshimet me kohën dhe identitetin. | Auditing connects changes to time and identity.'],
                ['Nga çfarë varet ndarja e përgjegjësive? | What determines how responsibilities are divided?', 'Lloji i shërbimit dhe marrëveshja me ofruesin | The service type and provider agreement', 'Vetëm numri i përdoruesve | User count alone', 'Vetëm emri i rajonit | Region name alone', 'Kontrollet e ofruesit dhe të klientit varen nga shërbimi. | Provider and customer controls depend on the service.'],
            ]],
        ]],
        'academy-senior' => ['Senior', 'Planifikimi dhe drejtimi i sigurisë | Security planning and leadership',
            'Merr vendime mbi rrezikun, vazhdimësinë dhe efektin e kontrolleve. | Make decisions about risk, continuity and control effectiveness.', [
            ['risk', 'Prioritetet e rrezikut | Risk prioritization',
                'Vlerëso rrezikun duke lidhur gjasën me ndikimin. | Assess risk by considering likelihood and impact together.',
                'Një regjistër rreziku shënon skenarin, asetet, ndikimin, gjasën, përgjegjësin dhe afatin e vendimit. Rreziku i mbetur është ai që mbetet pasi zbatohen kontrollet. Pranimi i tij dokumentohet nga përgjegjësi i autorizuar. | A risk register records the scenario, assets, impact, likelihood, owner and decision deadline. Residual risk remains after controls are applied. Acceptance is documented by the authorized owner.',
                'Një shërbim kritik ka kopje rezervë, por rikthimi zgjat më shumë se afati i biznesit. Shëno rrezikun e mbetur dhe cakto përgjegjës për planin e përmirësimit. | A critical service has backups but recovery takes longer than the business target. Record the remaining risk and assign an owner for the improvement plan.', [
                ['Çfarë është rreziku i mbetur? | What is residual risk?', 'Rreziku pas zbatimit të kontrolleve | Risk remaining after controls are applied', 'Numri i kontrolleve aktive | The number of active controls', 'Rreziku para çdo kontrolli | Risk before any control', 'Kontrollet zvogëlojnë rrezikun dhe mund të lënë një pjesë të tij. | Controls reduce risk and may leave some risk behind.'],
                ['Çfarë i duhet një rreziku për t’u ndjekur deri në vendim? | What helps track a risk through to a decision?', 'Një përgjegjës dhe afat | An owner and a deadline', 'Një emër tjetër për të njëjtin problem | Another name for the same issue', 'Vetëm një ngjyrë në raport | Only a color in a report', 'Përgjegjësia dhe afati e bëjnë ndjekjen konkrete. | Ownership and deadlines make follow-through concrete.'],
                ['Cilët faktorë ndihmojnë në krahasimin e rreziqeve? | Which factors help compare risks?', 'Gjasat dhe ndikimi | Likelihood and impact', 'Madhësia e dokumentit | Document size', 'Numri i takimeve | Meeting count', 'Prioriteti merr parasysh gjasën dhe pasojat. | Prioritization accounts for probability and consequences.'],
            ]],
            ['continuity', 'Vazhdimësia, RTO dhe RPO | Continuity, RTO and RPO',
                'Përdor objektiva të matshëm për rikthimin e shërbimit. | Use measurable objectives for service recovery.',
                'RTO përshkruan kohën e synuar për rikthimin pas ndërprerjes. RPO përshkruan humbjen e tolerueshme të të dhënave, të shprehur në kohë. Ushtrimet e rikthimit tregojnë nëse objektivat arrihen. | RTO is the target time to restore service after an outage. RPO is the tolerable amount of data loss expressed as time. Recovery exercises show whether the targets can be met.',
                'Për një RPO 30 minuta, procesi rezervë duhet të mundësojë një pikë rikthimi brenda atij intervali. Mat gjithashtu kohën e plotë nga ndërprerja deri te shërbimi i verifikuar dhe krahasoje me RTO. | For a 30-minute RPO, the backup process needs to provide a recovery point within that window. Measure total time from the outage to verified service and compare it with the RTO.', [
                ['Cili objektiv mat kohën e synuar deri në rikthim? | Which objective describes the target time to restore service?', 'RTO', 'RPO', 'VLAN', 'RTO lidhet me kohën e rikthimit të shërbimit. | RTO concerns the time to restore service.'],
                ['Cili objektiv lidhet me humbjen e tolerueshme të të dhënave? | Which objective concerns tolerable data loss?', 'RPO', 'RTO', 'MFA', 'RPO tregon pikën në kohë në të cilën duhet të mund të rikthehen të dhënat. | RPO describes the point in time to which data must be recoverable.'],
                ['Si verifikohen objektivat e rikthimit? | How can recovery objectives be verified?', 'Me një ushtrim rikthimi të matur | With a measured recovery exercise', 'Vetëm duke kontrolluar datat | Only by checking dates', 'Me numrin e pajisjeve | With a device count', 'Ushtrimi mat kohën dhe kontrollon të dhënat e rikthyera. | The exercise measures time and verifies restored data.'],
            ]],
            ['metrics', 'Matja e kontrolleve dhe përmirësimi | Control measurement and improvement',
                'Zgjidh matje që ndihmojnë vendimet. | Choose measurements that inform decisions.',
                'Një matje e mirë ka qëllim, burim, periudhë dhe kufij të qartë. Përqindja e rikthimeve të testuara me sukses është më e interpretuar kur përfshihet numri total i testeve dhe çfarë mbulojnë. Pas një ushtrimi, cakto veprime me përgjegjës dhe afate. | A good measure has a purpose, source, time window and clear scope. The percentage of successful restore tests is easier to interpret alongside the total tests and their coverage. After an exercise, assign actions with owners and deadlines.',
                'Raporto se 9 nga 10 rikthime të testuara brenda muajit kaluan. Shëno shërbimin që dështoi, ndikimin e tij dhe datën për ta ritestuar. | Report that 9 of 10 recovery tests passed this month. Record the service that failed, its impact and a retest date.', [
                ['Cili raport lejon krahasim më të qartë? | Which report enables a clearer comparison?', '9 nga 10 teste kaluan këtë muaj | 9 of 10 tests passed this month', 'Shumica e testeve dukeshin mirë | Most tests looked fine', 'Testet u kryen | Tests were conducted', 'Numri total dhe periudha i japin kontekst rezultatit. | The total and time window give the result context.'],
                ['Çfarë vazhdon pas zbulimit të një mangësie në ushtrim? | What follows discovery of a gap during an exercise?', 'Cakto një veprim me përgjegjës, afat dhe ritestim | Set an action with an owner, deadline and retest', 'Fshi rezultatin e dështuar | Delete the failed result', 'Ndrysho emrin e matjes | Rename the measure', 'Ritestimi kontrollon nëse masa korrigjuese pati efekt. | Retesting checks whether the corrective action worked.'],
                ['Çfarë duhet të shoqërojë një matje të mbulimit? | What should accompany a coverage measure?', 'Çfarë përfshihet dhe cilat janë kufijtë | What is included and what the limits are', 'Vetëm emri i ekipit | The team name alone', 'Vetëm formati i raportit | The report format alone', 'Kufijtë tregojnë se cilat përfundime mund të nxirren. | Scope indicates which conclusions can be drawn.'],
            ]],
        ]],
    ];

    $english = redlabLanguage() === 'en';
    $translate = static function (string $value) use ($english): string {
        $parts = explode(' | ', $value, 2);
        return $english ? ($parts[1] ?? $parts[0]) : $parts[0];
    };

    $lectureSections = require __DIR__ . '/academy-lectures.php';
    $additionalLessons = require __DIR__ . '/academy-extra-lessons.php';
    $courses = [];
    $previous = null;
    foreach ($levels as $slug => [$level, $title, $description, $entries]) {
        $entries = array_merge($entries, $additionalLessons[$slug]);
        $lessons = [];
        foreach ($entries as [$lessonSlug, $lessonTitle, $objective, $lecture, $example, $bank]) {
            $questions = [];
            foreach ($bank as [$prompt, $correct, $firstDistractor, $secondDistractor, $explanation]) {
                $questions[] = [
                    'question' => $translate($prompt),
                    'options' => array_map($translate, ['a' => $correct, 'b' => $firstDistractor, 'c' => $secondDistractor]),
                    'correct' => 'a',
                    'explanation' => $translate($explanation),
                ];
            }
            $sections = [['heading' => $translate('Hyrje | Introduction'), 'body' => $translate($lecture)]];
            foreach (($lectureSections[$lessonSlug] ?? []) as [$heading, $body]) {
                $sections[] = ['heading' => $translate($heading), 'body' => $translate($body)];
            }
            $lessons[] = [
                'slug' => $lessonSlug,
                'title' => $translate($lessonTitle),
                'objectives' => [$translate($objective)],
                'sections' => $sections,
                'example' => ['title' => $translate('Zbato konceptin | Apply the concept'), 'body' => $translate($example)],
                'questions' => $questions,
            ];
        }

        $courses[$slug] = [
            'title' => $translate($title),
            'description' => $translate($description),
            'category' => $translate('Programi i sigurisë | Security program'),
            'category_slug' => 'academy-program',
            'difficulty' => $level,
            'track' => true,
            'prerequisite' => $previous,
            'lessons' => $lessons,
        ];
        $previous = $slug;
    }
    return $courses;
}
