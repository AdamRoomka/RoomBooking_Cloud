# P3 – architektura docelowa i bezpieczeństwo

Region wdrożenia: Europe (Stockholm), `eu-north-1`. Aplikacja jest dwuwarstwowa: interfejs WWW i backend PHP na EC2, relacyjna baza MySQL na RDS.

```mermaid
flowchart LR
  U[Przeglądarka / administrator] -->|HTTPS 443, CIDR /32| IGW[Internet Gateway]
  G[GitHub Actions] -->|OIDC: main| IAM[IAM rola wdrożeniowa]
  subgraph AWS[AWS eu-north-1]
    subgraph VPC[VPC 10.42.0.0/16]
      IGW --> W["EC2 t3.micro / Apache + PHP<br/>public subnet 10.42.1.0/24"]
      subgraph PRIV[Prywatne podsieci w dwóch AZ]
        D[("RDS MySQL db.t3.micro<br/>Single-AZ")]
      end
      W -->|TLS MySQL 3306| D
    end
    W --> SM[Secrets Manager]
    W --> SNS[SNS / e-mail]
    W --> CW[CloudWatch logs, metric, alarm]
    S3[S3 / prywatne artefakty] -->|pobranie wydania| W
    SSM[Systems Manager] -->|polecenie aktualizacji| W
    IAM[IAM rola wdrożeniowa] --> S3
    IAM --> SSM
    CF[CloudFormation] -. tworzy .-> VPC
  end
```

Sieć: publiczna `10.42.1.0/24`, prywatne `10.42.2.0/24` i `10.42.3.0/24`; tylko publiczna ma trasę do Internet Gateway. Dwie prywatne podsieci spełniają wymaganie grupy podsieci RDS, ale sama baza działa w trybie Single-AZ.

| Usługa | Uzasadnienie |
|---|---|
| EC2 | PHP/Apache, łatwa demonstracja warstwy aplikacyjnej |
| RDS MySQL | Zarządzana trwałość danych, transakcje, prywatna warstwa danych |
| VPC | Izolacja sieci i kontrola dostępu |
| S3 | Prywatne szyfrowane artefakty wdrożeniowe, retencja 30 dni |
| Secrets Manager | Hasła bazy poza repozytorium |
| SNS | Powiadomienia e-mail o rezerwacjach i docelowo alarmach |
| CloudWatch | Logi, własna metryka, alarm CPU i dashboard |
| Systems Manager | Aktualizacja i administracja bez SSH |
| CloudFormation | Powtarzalna infrastruktura jako kod |
| GitHub Actions + OIDC | Testy i automatyczne wdrożenie z main bez stałych kluczy AWS |

## Zabezpieczenia i weryfikacja (24.12.2026)

- RDS: `PubliclyAccessible=False`, `StorageEncrypted=True`, 20 GB; wejście TCP 3306 z grupy EC2. Potwierdzone poleceniami AWS CLI.
- EBS: `Encrypted=True`, 10 GB gp3, potwierdzone AWS CLI.
- WebSG: port 443, ograniczenie do parametru `WebCidr`; brak portu 22. Grupy zabezpieczeń zweryfikowano w AWS.
- EBS, RDS i S3 szyfrowane w spoczynku (S3 SSE-S3 w szablonie). S3 blokuje publiczny dostęp. Połączenie aplikacji do RDS sprawdza certyfikat serwera.
- Osobne role IAM aplikacji i wdrożenia; rola GitHub dopuszcza wyłącznie repozytorium i gałąź main z identyfikatorami OIDC. Brak trwałych kluczy AWS w repozytorium.
- PHP haszuje hasła użytkowników, używa parametryzowanych zapytań, ochrony CSRF, sesji HttpOnly/SameSite, kontroli dostępu i transakcji z blokadą sali.
- Rola administratora nadana przez SSM; użytkownik demonstracyjny utworzył nową salę. Brak otwartego SSH.
- Tagi stosu: `Project=RoomBooking`, `Owner=AdamRoomka`.

## Ograniczenia wersji demonstracyjnej

- Certyfikat HTTPS jest samopodpisany; rozwiązanie jest przeznaczone do testów i wymaga zaufanego certyfikatu oraz domeny przed produkcyjnym użyciem. Nie używać prawdziwych danych ani haseł z innych serwisów.
- Jedna EC2 i Single-AZ RDS nie gwarantują wysokiej dostępności. Nie zastosowano NAT Gateway ani load balancera.
- Rola EC2 czyta sekret administracyjny dla bootstrapu i zachowuje to uprawnienie; docelowo rozdzielić role inicjalizacji i działania aplikacji. Użytkownik DB aplikacji ma SELECT/INSERT/UPDATE w bazie; dalsze ograniczenie uprawnień jest możliwe.
- CI/CD aktualizuje kod, nie wykonuje migracji schematu ani automatycznego rollbacku.
- Wersja demonstracyjna używa strefy czasu Europe/Vilnius; przed produkcyjnym wdrożeniem na UWB ujednolicić wymaganą strefę czasu z uczelnią.
