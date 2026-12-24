# RoomBooking Cloud

Projekt indywidualny z przedmiotu Usługi w chmurze obliczeniowej.
Aplikacja do rezerwowania całych sal uczelnianych na określony termin.
Stan: aplikacja wdrożona w AWS (eu-north-1) dnia 24.12.2026. Testy funkcjonalne i automatyczne wdrożenie CI/CD zakończone sukcesem.

## Uruchomienie lokalne

Wymagania: PHP 8.2+ z rozszerzeniem PDO MySQL, MySQL 8+, przeglądarka.

1. Utwórz bazę `roombooking` i osobnego użytkownika bazy o ograniczonych uprawnieniach.
2. Jako administrator bazy wykonaj `database/schema.sql`, następnie opcjonalnie `database/seed.sql`.
3. Ustaw zmienne środowiskowe DB_HOST, DB_NAME, DB_USER i DB_PASSWORD (nie zapisuj hasła w Git).
4. Uruchom `php -S 127.0.0.1:8080 -t app/public`.
5. Otwórz http://127.0.0.1:8080, zarejestruj konto i sprawdź rezerwacje.
6. Aby nadać administratora, wykonaj w bazie jako uprawniony operator:
   `UPDATE users SET role='admin' WHERE email='twoj-adres@example.com';`
   Następnie wyloguj się i zaloguj ponownie.

## Dokumentacja

- [P2 – karta projektu](docs/P2-karta-projektu.md)
- [P3 – wstępna architektura i bezpieczeństwo](docs/P3-architektura.md)
- [P5 – wdrożenie infrastruktury](docs/P5-wdrozenie.md)
- [P6 – koszty, monitoring i element indywidualny](docs/P6-koszty.md)
- [P7 – oddanie i plan rozwoju](docs/P7-oddanie.md)
- [P8 – scenariusz obrony](docs/P8-obrona.md)
- [Wyniki testów](docs/testy.md)
- [Dowody działania i kosztorys PDF](docs/dowody/README.md)

## Plan wdrożenia AWS

EC2 + RDS MySQL w VPC, CloudFormation, Secrets Manager, SNS, CloudWatch.
Rozszerzenia: dashboard CloudWatch i automatyczne wdrożenie GitHub Actions.
Konfiguracja infrastruktury i integracji zależy od uprawnień dostępnego konta AWS.

## Wdrożenie AWS (po utworzeniu konta)

Wymaga AWS CLI v2, Bash, uprawnień do CloudFormation/IAM/EC2/RDS/S3/SSM/SNS/CloudWatch.
Przed uruchomieniem sprawdź plan AWS, kredyty i kalkulator kosztów oraz ustaw alarm budżetowy.
Wprowadź własne wartości bez publikowania danych uwierzytelniających:

```bash
export AWS_REGION=eu-north-1 # region użyty w projekcie
export OWNER='student'
export WEB_CIDR='TWOJ_PUBLICZNY_IP/32'
export NOTIFICATION_EMAIL='twoj-adres@example.com' # opcjonalne
bash scripts/deploy.sh
```

Skrypt tworzy stos artefaktów, przesyła kod i tworzy stos aplikacji. Wymaga
dostępności usług w wybranym regionie. EC2 pobiera kod, inicjalizuje RDS i konfiguruje monitoring.
Zwrócony WebUrl to adres demonstracyjny z certyfikatem samopodpisanym; przeglądarka zgłosi ostrzeżenie.
Nie korzystaj z prawdziwych danych; docelowo potrzebny jest zaufany certyfikat TLS.
Jeśli podano adres e-mail, potwierdź subskrypcję SNS w otrzymanej wiadomości.

### CI/CD

Po poprawnym wdrożeniu uruchom `bash scripts/enable-cicd.sh`.
W GitHub Settings → Secrets and variables → Actions → Variables ustaw:
- AWS_DEPLOY_ROLE_ARN (wynik skryptu)
- AWS_REGION
- AWS_STACK_NAME (opcjonalnie, domyślnie roombooking)

Workflow po udanym teście wdraża kod z main przez S3 i Systems Manager.
Nie ma potrzeby zapisywania stałych kluczy AWS w GitHub. Zmiany infrastruktury
i migracje schematu wymagają oddzielnej kontroli. Jeśli wymienisz instancję EC2,
zaktualizuj rolę wdrożeniową skryptem enable-cicd.

### Sprzątanie

`bash scripts/delete.sh` usuwa bazę i dane oraz artefakty po wpisaniu DELETE.
Wspólny dostawca GitHub OIDC pozostaje w koncie. Sprawdź Billing i zasoby po usunięciu.

## Stan weryfikacji

24.12.2026 potwierdzono pierwsze wdrożenie CloudFormation, rejestrację, logowanie, rezerwacje, odrzucenie kolizji, anulowanie, panel administratora, SNS, CloudWatch oraz CI/CD. [Udany workflow](https://github.com/AdamRoomka/RoomBooking_Cloud/actions/runs/51605589378). Kosztorys: 46,69 USD/miesiąc. Powtórne odtworzenie całego środowiska i dodatkowe testy bezpieczeństwa pozostają do wykonania; szczegóły w dokumentacji.
