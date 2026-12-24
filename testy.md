# Wyniki testów RoomBooking Cloud

Data: 24.12.2026. Środowisko ręczne: AWS eu-north-1; automatyczne: GitHub Actions z niezależnym MySQL 8.0. Nie wszystkie scenariusze planu zostały wykonane, dlatego rozróżniono wyniki od zakresu przyszłych testów.

| Test | Wynik | Dowód / opis |
|---|---|---|
| Rejestracja i logowanie | OK | Użytkownik utworzył konto, zalogował się, widoczna lista sal; również CI |
| Wylogowanie | OK | Zmiana konta na administratora; smoke test CI |
| Dostęp do aplikacji HTTPS | OK (demo) | Strona działa z samopodpisanym certyfikatem, nie jest to zaufane TLS produkcyjne |
| Rezerwacja w przyszłości | OK | [Sala 101 – aktywna](dowody/01-rezerwacja.webp) |
| Nakładające się rezerwacje tej samej sali | OK | [Komunikat o kolizji](dowody/02-kolizja.webp) |
| Anulowanie przez właściciela | OK | [Status Anulowana](dowody/03-anulowanie.webp) |
| Różne sale | OK – częściowo | Utworzono rezerwacje sal 101 i 102; osobny test dwóch jednocześnie aktywnych terminów pozostaje do wykonania |
| Administrator: nadanie roli i dodanie sali | OK | SSM: `Success`, `Zmienione konta: 1`; [Sala testowa 301 i edycja](dowody/04-panel-admin.webp) |
| SNS – powiadomienie o nowej rezerwacji | OK | Potwierdzona subskrypcja i e-mail `RoomBooking: nowa rezerwacja` otrzymany po rezerwacji |
| CloudWatch: log, własna metryka, dashboard | OK | Dashboard `roombooking-monitoring`, log `ROOMBOOKING_RESERVATION_CREATED`, metryka zarejestrowała 1 rezerwację w potwierdzonym przedziale |
| CloudWatch alarm | OK – konfiguracja | Stan OK, próg 80%; nie wywoływano przejścia w ALARM |
| CloudFormation – pierwsze wdrożenie | OK | `CREATE_COMPLETE` (oba stosy), działająca aplikacja |
| EC2 EBS i RDS szyfrowane, prywatny RDS | OK | AWS CLI: RDS `Encrypted=True`, `Public=False`; EBS `Encrypted=True`, gp3 10 GB |
| Porty bezpieczeństwa | OK | AWS CLI: WebSG 443, DatabaseSG 3306 z grupy zabezpieczeń, brak 22 |
| GitHub Actions test + deploy | OK | [Udany workflow #4](https://github.com/AdamRoomka/RoomBooking_Cloud/actions/runs/51605589378), [zrzut](dowody/05-cicd.webp) |

## Testy dodatkowe do wykonania

- Nieprawidłowe hasło, termin w przeszłości i odwrócony przedział; stykanie końca i początku terminów; równoległe próby rezerwacji.
- Dwa aktywne terminy w różnych salach w tym samym czasie; filtr dostępności; izolacja cudzych rezerwacji i prób działań administracyjnych.
- Niepoprawny CSRF, utrata połączenia z bazą, wymuszenie alarmu (jeżeli uzasadnione), pełne ponowne odtworzenie i sprzątanie.

Kod zawiera odpowiednie mechanizmy kontroli, ale nie deklarujemy zaliczenia testów bez wykonania. Logi i zrzuty z danymi prywatnymi (adres e-mail, identyfikatory konta i link wypisania z SNS) nie są publikowane w publicznym repozytorium.
