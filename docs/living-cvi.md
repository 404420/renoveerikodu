# RK Meistrid Living CVI / Brand Intelligence

## Paigaldus
PHP 8.x + MySQL/MariaDB, olemasolev RK admini autentimine. Vii **admin/_brand.php**, **admin/brand.php**, **admin/brand-api.php** ja kontrollitud muudatused failis **admin/index.php** PHP-hostingu vastavasse kataloogi. Ära asenda privaatset config.php, kontaktide andmebaasi, kampaaniaid ega muud serveris olevat agentide koodi. GitHub Pages ei käivita PHP-d; seal ei kuvata seda moodulit. Kui serveri admin/index.php erineb GitHubist, ühenda ainult selle muudatuse asjakohased read.

1. Ava sisselogitud adminis Brand Intelligence. Esimesel avamisel luuakse kolm eraldiseisvat rk_brand_* tabelit ning algprofiil. Olemasolevat hinnakirja, pakkumisi ega kampaaniaid ei kirjutata üle.
2. Vaata üle algne profiil ja avalda vajaduse korral uus versioon. Varem salvestatud versioonid jäävad alles.
3. Veendu, et päring ilma võtmeta aadressile `https://www.renoveerikodu.ee/admin/brand-api` tagastab 401 ning anonüümne `/admin/brand` nõuab autentimist. Kui veebiserver ei edasta Authorization-päist PHP-le, kontrolli hostingu FastCGI seadistust. Ära luba autentimata API-d.
4. Loo iga tegeliku RK agendi jaoks oma rolli võti. Kopeeri see **agendi salajasse keskkonnamuutujasse RK_BRAND_TOKEN**. Võtmed kehtivad 180 päeva, asendamine tühistab eelmise, server talletab vaid räsi.

## Agendi ühendamine
Kasutusvoog: iga uue töö või avaldamiseelse kontrolli alustamisel pärib agent hetkel aktiivset konteksti. Ta kasutab profiili ja rollijuhist oma sisuloome juhisena. Enne ülevaatusele andmist saadab sama versiooni ja mustandi reeglikontrollile. Vastuolu, aegunud kontekst, võrgutõrge või võõra brändi tuvastus peatab kinnitamise; esmalt uuenda konteksti ja paranda mustandit. Vaja on inimese sisulist ülevaatust.

Kasutus ilma välise Python teegita (salajane keskkonnamuutuja peab olema juba seadistatud):

```sh
umask 077
python3 scripts/rk_brand_client.py --role marketing context > brand-context.json
# Agendi olemasolev sisuloome töövoog kasutab brand-context.json sisu.
python3 scripts/rk_brand_client.py --role marketing check --context brand-context.json --draft mustand.txt
```

Rollid: marketing, email, seo, quotes, social, customer_service. Ära kasuta RK tokenit AI Angelsi töös. Context: GET /admin/brand-api, Authorization: Bearer [RK token]. Vastuse schema_version=1, tenant=rk-meistrid, role, revision, profile, role_guidance. Quotes saab live hinnakirja ja pricing.snapshot. POST samale aadressile, Content-Type: application/json, keha: revision (täisarv), content (UTF-8 tekst/HTML). Quotes lisab pricing_snapshot (GET vastuse pricing.snapshot väärtus). HTTP 409 nõuab uut konteksti. Väljund no_flags/review/blocked, findings ja must_review. Kliendiprogramm tagastab 0 no_flags, 3 review/blocked, 2 vea korral. See ei tähenda luba avaldada ega saata.

Agentide kaardid näitavad viimast tegelikku konteksti lugemist ja kontrolli versiooni/aega. Pelgalt võtme loomine ei tõenda, et väline agent on ühendatud. Välise käituskeskkonna konfiguratsiooni ei saa GitHubis oletada.

## Olemasolevad töövood ja piirangud
- Admini menüüs on Brand Intelligence; hinnapakkumise ja e-posti koostamise vaated näitavad aktiivse brändi põhist reeglikontrolli salvestatud sisule. Muutmata aktiivsed kampaaniad ja saatmisjärjekord.
- Uue pakkumise vaikimisi garantiitekst pärineb aktiivsest juhendist (enne mooduli esimest avamist kodulehel kinnitatud 3-aastane algväärtus). Vanad pakkumised jäävad muutmata. Hindade automaatset ümberkirjutamist ei toimu; quote-agent loeb tegelikke admini hinnakirjaridu.
- Teenindusroboti avalik staatiline loogika ei ole väline LLM-agent ega saa privaatset võtit. Sellele ei lisata privaatse admini päringut. Klienditeeninduse roll on serveripoolse agendi jaoks.
- Kontroll on piiratud reeglipõhine, mitte täielik teksti-, disaini-, hinna- või faktikontroll. Sisukontrolli tekst ei ole püsilogisse salvestatud, ainult viimane staatus ja versioon.
- Tagasipööre: taasta adminis varasem versioon; vajadusel tühista agentide võtmed. Koodi tagasipööramisel ei ole vaja tabelitesse sekkuda.
