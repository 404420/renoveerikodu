# RK SEO ja AI-valmiduse seire

Veebimajutuse PHP-versioon ja staatiline GitHub Pagesi eelvaade on erinevad. Seire kuulub olemasolevasse sisselogimist nõudvasse SEO/GEO vaatesse. Staatilisse eelvaatesse ei kopeerita PHP-faile ega seire tulemusi.

## Seos agendiga

- Olemasoleva agendi ajastatud CLI-käivituse lõpul kutsutakse üks kord välja `rkSeoDaily()`. Funktsioon kontrollib aruande vanust ja võtab faililuku. Uut cron-tööd ega AI-päringut pole vaja.
- Sisselogitud vaate sisu lõpus kutsub paneel välja `rkSeoPanel()`. Mõlemad funktsioonid asuvad failis `admin/_seo_health.php`. Olemasolevad serveripoolsed vaate ja agendi failid ei ole selle repositooriumi levitatavad osad. Taastamisel ühenda järgmised lõigud vastavate failidega. Ära asenda töötavat agendikoodi staatilise saidi koopiaga.
- Loo funktsiooni `rkSeoDirectory()` osutatud privaatne kaust väljaspool veebijuurt ainult käituskonto õigustes. PHP vajab DOM-i, SimpleXML-i ja cURL-i.

Ajastatud käivituse sees, pärast CLI-kontrolli

```php
register_shutdown_function(static function (): void {
    try {
        require_once __DIR__.'/_seo_health.php';
        rkSeoDaily();
    } catch (Throwable $ignored) {
        error_log('RK SEO: scheduled check unavailable');
    }
});
```

Agendi vaates pärast kasutaja õiguste kontrolli, enne põhisisu lõppu

```php
<?php require_once __DIR__.'/_seo_health.php'; rkSeoPanel(); ?>
```

## Avaliku sisu muudatused

Aluseks on avalik hinnakiri. Hoia tööühikud, alghind, materjaliga variandid ja näidispaketid lahus. Uuenda mõlemad tekstijuhendid, hinnalehtede OfferCatalog ning teenustelehtede näited koos. Veendu, et avalik tekst vastab aktiivsele brändijuhendile. Muuda saidikaardil ainult sisuliselt uuendatud lehtede kuupäevi. Käivita `npm test` ja `npm run check:seo`.

Seire kontrollib kohalikke saidikaardi lehti, failide kooskõla ja kümmet avalikku aadressi. See ei mõõda Google’i indeksi olekut, tegelikke robotikülastusi ega kasutajate jõudlusandmeid. Vaata neid vastavatest välisaruannetest. Aegunud tulemus kuvatakse paneelis 25 tunni järel.

## Robotid

Ühine avaliku sisu reegel säilitab ühesugused piirangud. OAI-SearchBot, Claude-SearchBot ja PerplexityBot on otsingurobotid. GPTBot ja ClaudeBot on eraldi mudeliarenduse robotid. Juhendite avaldamine ei anna neile ligipääsu sisemistele andmetele. Eraldi robots.txt rühmade loomisel tuleb arvestada, et need ei päri üldrühma keelde. Tegeliku ligipääsu määrab serveri autentimine.
