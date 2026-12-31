<?php
require_once __DIR__ . '/../config/constants.php';
$pageTitle = 'Privatësia';
$widePublicPage = true;
require __DIR__ . '/../includes/public-page-start.php';
?>
<article class="auth-card public-privacy">
    <section>
        <h2>Llogaria dhe përparimi</h2>
        <p>RedLab ruan emrin e përdoruesit, emailin, emrin e plotë kur e jep, projektet, simulimet dhe përparimin në Academy. Fjalëkalimi i llogarisë ruhet në formë të hash-uar. Nëse aktivizon shfaqjen në renditje, emri yt i përdoruesit dhe pikët mund të shihen nga përdorues të tjerë.</p>
    </section>
    <section>
        <h2>Sesioni dhe preferencat</h2>
        <p>Cookie i sesionit të mban të kyçur dhe cookie i gjuhës ruan zgjedhjen tënde. Tema ruhet në shfletues. Regjistrimet e hyrjes dhe kufijtë për formularët përdorin informacion nga lidhja jote për sigurinë dhe mirëmbajtjen e shërbimit.</p>
    </section>
    <section>
        <h2>Kontakti dhe rikthimi i llogarisë</h2>
        <p>Mesazhet e kontaktit ruhen për t’u shqyrtuar nga administratorët e RedLab. Kur kërkon rikthimin e fjalëkalimit në një instalim me email aktiv, adresa përdoret për të dërguar lidhjen. Lidhja skadon pas 30 minutash dhe përdoret një herë.</p>
    </section>
    <section>
        <h2>Pyetje për të dhënat</h2>
        <p>Për të pyetur për të dhënat e tua ose për të kërkuar korrigjim apo fshirje, përdor <a href="<?= BASE_URL ?>/pages/contact.php">formularin e kontaktit</a>.</p>
    </section>
</article>
<?php require __DIR__ . '/../includes/public-page-end.php'; ?>
