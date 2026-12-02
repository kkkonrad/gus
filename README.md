# Kkkonrad_Gus

Pobiera dane firmy (nazwa, adres, REGON) z rejestru GUS/REGON (usługa `wyszukiwarkaregonpubl`, BIR1.1) na podstawie numeru NIP i uzupełnia nimi pola checkoutu — zarówno standardowego checkoutu Magento, jak i Kkkonrad_Fastcheckout. Moduł jest niezależny od Hyvy — cała integracja frontendowa to zwykły, framework-agnostyczny JavaScript.

![Checkout po kliknięciu „Pobierz z GUS”](docs/images/checkout-filled.png)

## Co daje moduł

- Przycisk **„Pobierz z GUS”** przy polu NIP w checkoutcie
- Jedno kliknięcie uzupełnia firmę, ulicę z numerem, miasto, kod pocztowy, kraj i województwo
- Walidacja NIP (suma kontrolna) zanim pójdzie zapytanie do GUS
- Cache odpowiedzi per NIP (domyślnie 24 h)
- Działa w standardowym checkoucie Magento i w Kkkonrad_Fastcheckout; nie wymaga Hyvä
- Tryb testowy z publicznym kluczem sandboksowym GUS — można sprawdzić bez rejestracji

## Wymagania

- Magento 2.4, PHP 8.1–8.4 z rozszerzeniem `soap`
- Biblioteka [`gusapi/gusapi`](https://github.com/johnzuk/GusApi) ^6.3 (Composer)
- Klucz API BIR1.1 z GUS do pracy produkcyjnej (wniosek: https://api.stat.gov.pl/Home/RegonApi)

## Instalacja

Przez Composer (dociąga `gusapi/gusapi`):

```bash
composer config repositories.kkkonrad-gus vcs https://github.com/kkkonrad/gus.git
composer require kkkonrad/gus:dev-master
bin/magento module:enable Kkkonrad_Gus
bin/magento setup:upgrade
bin/magento cache:flush
```

Albo ręcznie do `app/code` (bibliotekę trzeba wtedy dodać osobno):

```bash
composer require gusapi/gusapi:^6.3
git clone https://github.com/kkkonrad/gus.git app/code/Kkkonrad/Gus
bin/magento module:enable Kkkonrad_Gus
bin/magento setup:upgrade
bin/magento cache:flush
```

## Jak używać

1. Włącz pole NIP w checkoutcie: **Sklepy → Konfiguracja → Klienci → Konfiguracja klienta →
   Opcje tworzenia nowego konta → Pokaż numer VAT w Storefront = Tak**. Bez tego pola moduł
   nie ma gdzie dodać przycisku.
2. **Sklepy → Konfiguracja → Kkkonrad → GUS Integration → General:** *Enabled = Tak*,
   środowisko *test* (dane fikcyjne, bez klucza) albo *production*.
3. Dla *production* wpisz klucz z GUS w **API Credentials** i zapisz.
4. Wyczyść cache. W checkoutcie wpisz NIP (np. `5261040828`) i kliknij **Pobierz z GUS** —
   pola adresu uzupełnią się same, a klient może je jeszcze poprawić.

## Konfiguracja

Sklepy > Konfiguracja > Kkkonrad > GUS Integration:

- **General** — włączenie modułu i wybór środowiska (`test` / `production`).
- **API Credentials** — w trybie `test` używany jest publiczny klucz sandboksowy GUS (domyślnie wypełniony, zwraca fikcyjne dane); w trybie `production` należy wpisać klucz API wydany przez GUS (pole jest szyfrowane w bazie, jak standardowe klucze API płatności).
- **Response Cache** — cache'owanie wyników wyszukiwania per NIP (domyślnie 24h), żeby ten sam NIP nie odpytywał GUS przy każdej próbie checkoutu.
- **Checkout Field Mapping** — czy nadpisywać pole "Company" nazwą z GUS i czy wymuszać kraj PL po trafieniu.

## Jak to działa

`Kkkonrad\Gus\Model\GusCompanyService::findByNip()`:
1. normalizuje i waliduje NIP (suma kontrolna),
2. sprawdza cache,
3. loguje się do usługi GUS (`Zaloguj`) kluczem API z konfiguracji, otrzymując `sid`,
4. wywołuje `DaneSzukajPodmioty` z `sid` w nagłówku HTTP,
5. mapuje zwrócony XML na `CompanyDataInterface` (nazwa, ulica, nr budynku/lokalu, miasto, kod pocztowy, województwo),
6. wylogowuje sesję (best-effort) i zapisuje wynik w cache.

Frontendowy endpoint AJAX: `POST /gus/ajax/company` z body `{"nip": "..."}`, zwraca `{"success": true, "data": {...}}` lub `{"success": false, "message": "..."}`. Endpoint jest tylko do odczytu (bez skutków ubocznych na koszyku/kliencie), dlatego jest zwolniony z walidacji CSRF form-key, co pozwala wywoływać go zwykłym `fetch()`.

## Integracja z checkoutem

Obsługiwane są oba checkouty i żaden nie jest wymagany — `view/frontend/layout/kkkonrad_gus_lookup.xml` wnosi `gus-lookup.js` + `gus-lookup.css` oraz blok z konfiguracją, a handle'e `checkout_index_index` i `fastcheckout_index_index` tylko go dociągają. Fastcheckout nie jest zależnością (brak twardego `require`/`sequence`), więc gdy go nie ma, działa sam standardowy checkout.

Wspólne dla obu: skrypt szuka pola VAT, dokleja przy nim przycisk „Fetch from GUS”, a po pobraniu danych ustawia `.value` powiązanych pól przez natywny setter i emituje `input` + `change` + `blur`. `MutationObserver` podpina przycisk ponownie, gdy checkout przerenderuje formularz.

- **Standardowy checkout Magento** (`/checkout`) — każdy adres renderuje własny `<form>` (formularz wysyłki plus po jednym formularzu płatności), a pola mają zwykłe atrybuty `name` (`vat_id`, `company`, `street[0]`, `city`, `postcode`, `country_id`, `region_id`). Formularz danego pola VAT wyznacza zasięg pozostałych pól, więc uzupełnienie adresu wysyłki nie rusza formularza rozliczeniowego. Knockoutowy binding `value` czyta natywne `change`, więc nie trzeba dotykać komponentów UI.
  - Pole VAT pojawia się w checkoucie tylko przy włączonym *Klienci > Konfiguracja klienta > Nazwa i adres > Pokaż numer VAT w Storefront* (`customer/create_account/vat_frontend_visibility`). Bez tego nie ma gdzie wstrzyknąć przycisku.
- **Kkkonrad_Fastcheckout** (`/checkout`) — obecne wersje renderują natywne formularze checkoutu Magento (`#co-shipping-form`, pola `vat_id`, `company`, `street[0]`…), więc działa ta sama ścieżka co w standardowym checkoutcie. Obsługa pól `data-wire-field` (`vatId`/`billingVatId` i warianty `billing*`) została dla starszych wersji Fastcheckout opartych na Magewire.

Województwo z GUS trafia do `region_id`: obie implementacje przeładowują listę regionów asynchronicznie po zmianie kraju, więc opcja jest dopasowywana po etykiecie (bez rozróżniania wielkości liter) i ponawiana do ~2 s. Region ustawiany jest tylko wtedy, gdy adres faktycznie jest polski.

## Ograniczenia / uwagi

- Pełne wywołanie GUS sprawdzone na środowisku demo w checkoutcie Fastcheckout (zrzut wyżej); błąd połączenia kończy się wyjątkiem `GusApiException` i komunikatem dla klienta, a checkout działa dalej.
- Frontend przetestowano na zasymulowanym DOM obu checkoutów (jsdom): wstrzykiwanie przycisku, zasięg pól, uzupełnianie i asynchroniczne dopasowanie regionu.
