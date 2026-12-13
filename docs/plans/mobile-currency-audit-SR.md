# Audit aktuelnosti mobilne aplikacije i Google Play zahtjeva

Datum: 2026-12-13. Osnova: `origin/main` @ 57076b26, aplikacija u `apps/mobile/current`. Samo čitanje; nijedan kod, build ni OTA nisu mijenjani.

Oznake: **[kod]** pročitano u repozitorijumu, **[web]** provjereno danas na izvoru, **[nije potvrđeno]** nije moglo biti provjereno iz ovog okruženja.

## 1. Sažetak

Aplikacija je na Expo SDK 58 i usklađena je sa Play zahtjevom koji važi od 31.08.2026 (targetSdk 36). Razlike prema najnovijem su samo patch nivoa i sve su JS/OTA ili sitni native. Nema blokera. Glavni otvoreni rizici su procesni: ručna provjera 16 KB i Data safety stavki koje u dokumentu piše kao "PROVJERITI (vlasnik)", te zastarjeli snimak native verzija u testu `batch528`.

## 2. Verzije ključnih paketa (1)

Izvor repoa: `apps/mobile/current/package.json`. Izvor najnovijeg: npm registry (`registry.npmjs.org/<paket>/latest`) i https://expo.dev/changelog, provjereno 2026-12-13.

| Paket | U repou | Najnovije na npm | Ocjena |
|---|---|---|---|
| expo | ~58.1.1 | 58.1.3 | patch iza, ista SDK linija |
| expo-router | ~58.0.34 | 58.1.0 | minor iza, SDK 58 |
| expo-updates | ~58.0.23 | 58.0.23 | aktuelno |
| expo-notifications | ~58.1.11 | 58.1.11 | aktuelno |
| react | 19.3.0 | 19.3.1 | patch iza |
| react-native | 0.88.1 | 0.89.0 | namjerno: SDK 58 je vezan za 0.88; 0.89 traži sljedeći Expo SDK |
| eas-cli (eas.json `cli.version`) | 27.11.0 | 28.3.1 | jedna major verzija iza |
| Expo SDK | 58 | 58 (changelog 15.10.2026, nema novijeg) | aktuelno |

Napomene:
- Važi pravilo vlasnika da je Expo SDK linija mjerilo; `expo install --check` je izvor istine za tačne patch verzije, ne npm `latest`. Stvarni cilj je pokretanje `npx expo install --check` na izolovanoj kopiji (nije rađeno ovdje) [nije potvrđeno].
- `app.config.js` fiksira `expo === '~58.1.1'` i `react-native === '0.88.1'` (`isM17Sdk58Source`). Podizanje `expo` na 58.1.3 traži izmjenu te provjere, inače konfiguracija baca `HOLD_RUNTIME_IDENTITY_NOT_APPROVED`.
- Runtime je `1.0.0-m17-sdk58-play3`. Svaka izmjena native zavisnosti traži novi runtime; JS-only izmjene idu OTA na isti runtime.
- `react-native-nitro-google-signin` 2.3.1, `react-native-nitro-modules` 0.37.1, `react-native-android-liquid-glass` 0.2.1 (native AAR v2.0.11): najnovije verzije **[nije potvrđeno]**.

## 3. Google Play target API (2)

Izvor: https://developer.android.com/google/play/requirements/target-sdk (provjereno danas), detalji politike: https://support.google.com/googleplay/android-developer/answer/11926878.

- Od 31.08.2026: nove aplikacije i ažuriranja moraju ciljati Android 16 (API 36) ili više. Izuzeci Wear OS i Automotive (API 35), TV i XR (API 34).
- Od 31.08.2026: postojeće aplikacije moraju ciljati API 35 ili više da ostanu dostupne novim korisnicima na novijim Androidima. Aplikacije sa nižim targetom ostaju dostupne samo uređajima sa istom ili nižom verzijom Androida.
- Moguće produženje do 01.11.2026 (zahtjev u Play Console). Taj datum je prošao; danas važi API 36 za svako novo izdanje.

Stanje aplikacije: `docs/SDK58-UPGRADE-READINESS.md` navodi za SDK 58 `targetSdk 36`, `compileSdk 37`, minimalni Android 7 (minSdk 24) [kod]. Time je usklađena sa zahtjevom API 36. Stvarna vrijednost u manifestu poslednjeg AAB-a (versionCode 29 ili Build 32) **[nije potvrđeno]**; potvrditi iz Play Console (App bundle explorer) ili iz `aapt dump badging` na AAB-u.

Upozorenje: `scripts/batch528-native-contract.mjs` i `batch528-native-snapshot.gradle` provjeravaju `compileSdk 36`, AGP 8.12.0, Gradle 9.3.1, Kotlin 2.1.20, NDK 27.1.12297006. To je snimak iz SDK 57 vremena i ne odgovara tabeli SDK 58 (compileSdk 37). Ako se ta provjera pokreće, može dati lažan pad ili lažan prolaz [nije potvrđeno koji se workflow stvarno poziva].

## 4. Play politike relevantne za aplikaciju (3)

| Tema | Stanje | Izvor/oznaka |
|---|---|---|
| Brisanje naloga u aplikaciji | Postoji: ekran Nalog, Bezbednost, Brisanje naloga; `POST /api/v1/account/deletion` (`src/lib/api/endpoints.ts:190`), javni URL `https://cms.ald1n.com/brisanje-naloga`, rok 14 dana | [kod], `docs/google-play-data-safety.md` |
| Data safety | Radni materijal postoji (`docs/google-play-data-safety.md`) sa stavkama "PROVJERITI (vlasnik)": kontekst u `security_events`, da li je Expo OTA dijeljenje, da nema SDK-a za analitiku | [kod], obrazac u Play Console [nije potvrđeno] |
| 16 KB page size | Vlasnik: urađeno. U repou postoje verifikatori ELF/AAB/APK (`scripts/release25/verify-android16kb-*.mjs`, `signed-16kb-aab-release-gate.mjs`), liquid glass AAR pinovan na v2.0.11. Svi gateovi sami označavaju `physical16kbUat: NOT_CHECKED` i `googlePlayEligibility: NOT_CHECKED` | [kod]; fizički uređaj i Play pre-launch izvještaj [nije potvrđeno] |
| Edge-to-edge | Sa targetSdk 36 Android 16 više ne dozvoljava isključivanje; `screen.tsx:53` već ima zaobilazak za Android edge-to-edge. Vizuelna provjera tastature, navigacije i splash ekrana na API 36 uređaju nije potvrđena | [kod]; ponašanje [nije potvrđeno] |
| Foreground service | Nijedna foreground service dozvola ni servis nisu pronađeni u `src`, `plugins`, `app.config.js`. Stvarni manifest AAB-a nije provjeren | [kod]; manifest [nije potvrđeno] |
| POST_NOTIFICATIONS | `expo-notifications` plugin; kod traži dozvolu (`push-service.ts:164-166`) tek kad korisnik uključi obavještenja. Dozvolu u manifestu dodaje plugin; stavka u data-safety dokumentu je još "PROVJERITI" | [kod]; manifest [nije potvrđeno] |
| Pristup fotografijama | Nema `READ_MEDIA_*`. Preuzimanje slika proizvoda ide kroz izbor foldera (SAF), bez MediaStore (`product-image-download.ts:187`). Kamera i skener su parkirani | [kod] |
| Reklame, analitika, crash SDK | Nema u `package.json` | [kod] |

Politike Play Console koje se ne vide iz koda (deklaracija o sadržaju, sigurnost naloga za testiranje, zahtjev za testiranje novih ličnih naloga developera, deklaracija o finansijskim funkcijama): **[nije potvrđeno]**, provjerava vlasnik u Play Console.

## 5. EAS i CI (4)

- Node: `engines.node >=22.13.0`; CI workflowi koriste 22.23.4 (`b1029`, `b1031`, `b1041`, `b1042`, `b1106`, `b1141`), pojedini stariji 22.16.0 i 22.23.3 (`android-v15-nativegauss-16kb-qa.yml`, `android-v15-signed-aab-gate-source-qa.yml`, `android-16kb-elf-verifier-qa.yml`). Nejednako, ali sve na liniji 22.
- npm: `packageManager: npm@12.2.1`.
- Java: Temurin 17 (`android-v15-nativegauss-16kb-qa.yml`, `b1042`, `b1106`). Java verzija na EAS builderu zavisi od image-a i nije postavljena u `eas.json` [nije potvrđeno].
- Gradle, AGP, Kotlin: jedini zapis u repou je snimak iz `batch528` (Gradle 9.3.1, AGP 8.12.0, Kotlin 2.1.20, NDK 27.1.12297006), vjerovatno zastario za SDK 58 [nije potvrđeno]. Pravi izvor je generisani `android/` nakon `expo prebuild`; CI `m17-sdk58-native-prebuild-qa.yml` i `m17-sdk58-android-kotlin-compile-qa.yml` ga pokrivaju.
- EAS CLI je zaključan na 27.11.0, najnovije je 28.3.1. `appVersionSource: remote`, profil `m17-sdk58-play-rc` (`autoIncrement: true`, `app-bundle`, kanal `production`).
- `expo-doctor` je skripta u `package.json` (`npm run doctor`), ali nijedan workflow ga ne poziva; postoji samo `expo install --check` u `catalog-pagination-hotfix-qa.yml` i uporedna provjera Expo tabele u `b1106-mobile-js-security.yml:122`. Rezultat posljednjeg `expo-doctor` pokretanja nije dostupan [nije potvrđeno].
- Aktuelnost verzije izdanja ("Build 32", versionCode 29 live): remote versionCode je u EAS-u i Play Console, ne u repou [nije potvrđeno].

## 6. Rizici i redoslijed (5)

| # | Stavka | Tip | Veličina |
|---|---|---|---|
| 1 | Provjera targetSdk 36 i manifesta (foreground service, POST_NOTIFICATIONS) na stvarnom AAB-u iz Play Console | bez koda, provjera | 1 sat |
| 2 | Zatvoriti stavke "PROVJERITI" u `docs/google-play-data-safety.md` i uskladiti Data safety obrazac | dokument i Play Console | 0,5 dan |
| 3 | Pokrenuti `npx expo install --check` i `npm run doctor` na izolovanoj kopiji; dodati `expo-doctor` u CI | CI/JS | 0,5 dan |
| 4 | Patch podizanje (expo 58.1.3, expo-router 58.1.0, react 19.3.1) | zavisnosti; JS-only samo ako ne mijenja native module, inače novi native build i novi runtime | 0,5 do 1 dan plus UAT |
| 5 | Ažurirati `batch528` ugovor na SDK 58 vrijednosti ili ga ukinuti | JS/skripte | 2 sata |
| 6 | EAS CLI 27.11.0 na 28.x | alat; pinovati i probati na `m17-sdk58-uat` profilu | 0,5 dan |
| 7 | Provjera 16 KB na fizičkom uređaju ili emulatoru sa 16 KB kernelom i Play pre-launch izvještaj | provjera | 0,5 dan |
| 8 | Priprema za sljedeći Expo SDK (59) i React Native 0.89 | native build, novi runtime, regresioni UAT | 3 do 5 dana, tek kad Expo objavi SDK |

Šta ide OTA (isti runtime `1.0.0-m17-sdk58-play3`): sve izmjene u `src/` i JS zavisnosti bez native koda. Šta traži novi native build i novi runtime: izmjena bilo kojeg Expo/RN paketa sa native dijelom (podizanje expo, expo-router, notifications, updates), nitro modula, liquid glass AAR-a, config plugina i `app.config.js`.

## 7. Otvorena pitanja za vlasnika

- Da li se patch podizanje (stavka 4) radi sada ili uz sljedeći planirani native build.
- Da li je Play Console potvrdio target API 36 i prošao pre-launch izvještaj za posljednje izdanje.
