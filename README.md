# 3Dekoration Japandi

Et WordPress-child-tema til [3dekoration.dk](https://3dekoration.dk/) og butikkens eksisterende Twenty Twenty-Four- og WooCommerce-blokke. Forsiden bruger de fire oprindelige billedlinks, de fem kategorier og det dynamiske produktudvalg.

![Forsiden med Japandi-temaet](screenshot.png)

## Installation

1. Behold **Twenty Twenty-Four** installeret. Temaet kræver WordPress 6.6 eller nyere og PHP 7.4 eller nyere. Brug butikkens eksisterende WooCommerce-installation.
2. Hent **3dekoration-japandi.zip** under *Assets* i [seneste release](https://github.com/kw-aficionado/3dekoration-japandi/releases/latest).
3. Åbn **Udseende → Temaer → Tilføj nyt tema → Upload tema**. Vælg ZIP-filen, installér og aktivér **3Dekoration Japandi**.
4. Til den første gennemgang kan du aktivere temaet på en stagingkopi af butikken. Så vises også de gemte sidehoveder, sidefødder og butiksskabeloner. WordPress’ forhåndsvisning før første aktivering kan vise grundtemaets standarddele.

### Hvad der følger med

Ved første aktivering kopierer temaet de publicerede skabeloner og skabelondele fra Twenty Twenty-Four, brugerens globale typografi- og layoutindstillinger, ekstra CSS samt relevante temaindstillinger til sin egen plads i WordPress. Et tidligere redigeret Japandi-layout har forrang. Efterfølgende redigering foretages som normalt i webstedseditoren.

Sider, produktkategorier, produkter, medier og menuer beholder deres eksisterende ID’er. Produktpriser, lager, variationer, kurv og betaling håndteres fortsat af WooCommerce og butikkens plugins. På en tom WordPress-installation arver temaet Twenty Twenty-Fours standardindhold.

Du kan skifte tilbage ved at aktivere **Twenty Twenty-Four** under **Udseende → Temaer**. Begge temaer husker deres egne skabelontilpasninger.

## Kundekatalog på iPad

Med **3Dekoration Japandi 1.1.0** eller nyere som aktivt tema kan du åbne [butikkens katalog](https://3dekoration.dk/katalog/) direkte. Kataloget har store produktfotos, butikspriser, farver og en fast kategorimenu. Fra version 1.1.2 kan kunden scrolle gennem hele udvalget under **Alle** eller i en enkelt kategori. Vareoplysningerne kommer fra WooCommerce. Genåbn den aktuelle kategori for at hente de seneste priser. Kataloget bruger butikkens internetforbindelse. Med simple permanente links bruges `/?tredekoration_katalog=1`.

### iPad mini med iOS 12.5.8

1. Åbn kataloget i Safari på iPad’en. Vælg **Del → Føj til hjemmeskærm**, kald det **3Dekoration**, og åbn det fra det nye symbol. Så fylder kataloget skærmen.
2. Åbn **Indstillinger → Generelt → Tilgængelighed → Forenklet adgang**. Slå funktionen til, og vælg en kode til personalet under kodeindstillingerne.
3. Åbn kataloget fra hjemmeskærmen igen. Hold iPad’en i højformat, og tryk hurtigt tre gange på **Hjem**. Vælg **Forenklet adgang**, hvis der vises en liste. Under **Indstillinger** skal **Berøring** være slået til og **Bevægelse** være slået fra. Tryk **Start**.
4. Afprøv som kunde. Et enkelt tryk på Hjem skal holde dig i kataloget. Du skal kunne scrolle, skifte kategori og vælge en variant. For at afslutte på iOS 12 med kode skal du trykke tre gange på Hjem, indtaste personalets kode og vælge **Afslut**. [Apples iPad-vejledning](https://support.apple.com/en-ca/guide/ipad/ipada16d1374/ipados)

Skal skærmen lyse hele åbningsdagen, så tilslut strøm og vælg **Indstillinger → Skærm & lysstyrke → Automatisk lås → Aldrig**. Hvis menuen for Forenklet adgang viser **Mirror Display Auto-Lock**, skal den følge skærmens almindelige låseindstilling. [Vejledning til automatisk lås på iOS 12](https://support.kioskgroup.com/article/899-ios-12-with-guided-access-causing-kiosk-pro-to-sleep)

### Fast kiosk efter genstart

Apples **Single App Mode** genåbner den valgte app efter genstart. Brug en Mac med Apple Configurator, hvis iPad’en skal stå fast i butikken med den funktion.

1. Tag backup af iPad’en først. Første manuelle klargøring til overvågning af en allerede konfigureret iPad kræver sletning. Tilslut iPad’en med USB, vælg den i Apple Configurator og brug **Actions → Prepare → Manual Configuration → Supervise devices**. Hvis den allerede er overvåget af din organisation, kan du fortsætte med dens eksisterende administration. [Apples vejledning til klargøring](https://support.apple.com/guide/apple-configurator-mac/prepare-an-iphone-ipad-or-apple-tv-manually-cad99bc2a859/mac)
2. Sæt en kioskbrowser, der understøtter din iOS-version, til at starte på katalogets adresse og begrænse navigationen til kataloget. Alternativt kan du bruge Safari med en administreret liste over tilladte websteder. En applås alene giver stadig adgang til de webadresser, browseren tillader.
3. Vælg iPad’en i Apple Configurator. Vælg **Actions → Advanced → Start Single App Mode**, vælg den installerede browser, og behold berøring aktiveret. Test både Hjem-knappen og en genstart, inklusive at kategorier og billeder indlæses. Låsen kan fjernes fra Mac’en med **Stop Single App Mode** i samme menu. [Apples vejledning til Single App Mode](https://support.apple.com/en-gb/guide/apple-configurator-mac/cadbf9c172/mac)

## Automatiske opdateringer fra GitHub

Fra version 1.0.0 kan det aktive tema hente stabile udgivelser anonymt fra det offentlige GitHub-repository.

1. Hvis du tidligere har sat `TREDEKORATION_GITHUB_TOKEN` i `wp-config.php` eller som miljøvariabel på webhotellet, kan du fjerne den for at bruge anonym adgang. Et udløbet token kan få GitHub til at afvise forespørgslen.
2. Åbn **Kontrolpanel → Opdateringer** og vælg **Kontrollér igen**. Et vellykket tjek rydder en eventuel tidligere advarsel.
3. Gå til **Udseende → Temaer → 3Dekoration Japandi** og vælg **Aktivér automatiske opdateringer**. WordPress installerer nye releases ved sit almindelige opdateringstjek, når baggrundsopdateringer er tilladt på hosten.

Temaet kontrollerer ZIP-filens SHA-256 mod GitHubs releaseoplysninger inden installation.

## Udgiv en ny version

1. Opdatér `Version` i `style.css`, og læg de færdige ændringer på `main`.
2. Opret et annoteret Git-tag med samme versionsnummer. Ved eksempelvis version 1.0.1 bruges `git tag -a v1.0.1 -m "Beskriv ændringen"` og `git push origin v1.0.1`.
3. GitHub Actions kontrollerer PHP, tester opdateringsfunktionen og skabelonarven i WordPress, sammenholder version og tag og udgiver den installerbare ZIP under **Releases**. Kun udgivne versioner tilbydes butikkerne.

En lokal pakke bygges med `python3 scripts/package.py` og ligger i `dist/3dekoration-japandi.zip`. ZIP-filen har den faste WordPress-mappe `3dekoration-japandi/`.
