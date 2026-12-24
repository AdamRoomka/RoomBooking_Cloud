# Plan testów (do wykonania)

| Test | Oczekiwany wynik |
|---|---|
| Rejestracja, logowanie i wylogowanie | Użytkownik może używać konta |
| Nieprawidłowe hasło | Odmowa zalogowania |
| Rezerwacja w przyszłości | Powstaje rezerwacja |
| Termin w przeszłości albo koniec przed początkiem | Odmowa |
| Nakładające się rezerwacje tej samej sali | Druga operacja odrzucona |
| Rezerwacje stykające się końcem i początkiem | Obie zaakceptowane |
| Różne sale w tym samym czasie | Obie zaakceptowane |
| Równoczesne próby rezerwacji | Maksymalnie jedna aktywna rezerwacja |
| Anulowanie przez właściciela | Status cancelled |
| Manipulacja identyfikatorem innego użytkownika | Brak modyfikacji cudzej rezerwacji |
| Próba działania administratora przez użytkownika | Odmowa |
| Nieprawidłowy token CSRF | Odmowa |
| Utrata połączenia z bazą | Bezpieczny komunikat, bez ujawniania hasła |
| AWS: SNS | Potwierdzony subskrybent otrzymuje powiadomienie (po implementacji) |
| AWS: wdrożenie od zera | CloudFormation kończy wdrożenie i aplikacja działa |
| AWS: CloudWatch | Logi, alarm i dashboard widoczne |
| GitHub Actions | Testy i automatyczne wdrożenie po zmianach w main |

Wyniki należy uzupełnić po faktycznym przeprowadzeniu testów.
