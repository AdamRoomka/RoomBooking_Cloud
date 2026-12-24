# P8 – scenariusz obrony (10 minut)

## Plan prezentacji

| Czas | Co powiedzieć i pokazać |
|---|---|
| 0:00–1:00 | Cel: rezerwowanie całych sal uczelnianych, brak kolizji, użytkownik i administrator. |
| 1:00–3:00 | Diagram P3. Front/backend PHP na EC2, prywatne RDS w VPC, HTTPS i security groups. |
| 3:00–4:30 | CloudFormation: `artifacts.yml`, `main.yml`, skrypt `deploy.sh` i parametry. Pokazać status stosu oraz sposób uruchomienia od zera; RDS może nie zdążyć utworzyć się podczas 10 minut. |
| 4:30–6:30 | Demo: zaloguj się testowym kontem, utwórz przyszłą rezerwację, spróbuj konfliktu, anuluj. Pokaż e-mail SNS bez danych prywatnych, następnie panel administratora. |
| 6:30–8:15 | CloudWatch: CPU EC2/RDS, metryka ReservationsCreated, log i alarm. Pokazać GitHub Actions – zielone test i deploy; omówić OIDC, S3 i SSM. |
| 8:15–9:15 | Koszt kalkulatora 46,69 USD/miesiąc; główna pozycja RDS. Plan Free: monitorowanie kredytów, brak przejścia na Paid. |
| 9:15–10:00 | Podsumowanie, ograniczenia i plan rozwoju. |

Jeżeli prowadzący wymaga odtworzenia na żywo, uzgodnić przed obroną sposób demonstracji; nie usuwać działającego środowiska w trakcie wystąpienia. Przygotować zrzuty i istniejące wyniki na wypadek problemów z Internetem lub kredytami.

## Pytania, które mogą się pojawić

- **Dlaczego RDS jest prywatny?** Ma brak publicznego dostępu i regułę 3306 tylko z grupy serwera, a prywatne podsieci nie mają trasy do Internet Gateway.
- **Jak blokujemy podwójną rezerwację?** W transakcji blokujemy rekord sali (`FOR UPDATE`), szukamy aktywnych rezerwacji spełniających `starts_at < koniec AND ends_at > początek`, a dopiero potem zapisujemy. Stykające się terminy nie spełniają tego warunku.
- **Gdzie są hasła?** Secrets Manager dla DB; hasła użytkowników jako hasze. Aplikacja pobiera konfigurację do pliku na EC2 z ograniczonym dostępem; nigdy nie zapisujemy haseł w Git.
- **Po co CloudFormation?** Deklaratywny szablon pozwala powtarzalnie tworzyć i usuwać infrastrukturę oraz kontrolować zmiany za pomocą change set.
- **Jak działa CI/CD?** Push do main → test PHP/Bash + integracyjny MySQL → OIDC → plik w S3 → SSM na EC2. GitHub nie potrzebuje stałego klucza AWS.
- **Jak działa dashboard?** EC2 i RDS emitują podstawowe metryki; filtr logów tworzy ReservationsCreated. Alarm CPU 80% powiązany z SNS.
- **Jak działa administrator?** Kontrola roli na serwerze i oddzielny panel możliwy po nadaniu roli przez SSM. Zwykły użytkownik zarządza własnymi rezerwacjami.
- **Dlaczego brak Multi-AZ?** Jest to projekt demonstracyjny z naciskiem na niski koszt, nie produkcyjne HA. Dwie prywatne podsieci zapewniają grupę podsieci RDS.
- **Co z HTTPS?** Certyfikat samopodpisany, dostęp ograniczony do CIDR. W produkcji konieczny zaufany certyfikat i domena.
- **Ile kosztuje utrzymanie?** Kalkulator: 46,69 USD/mies., 560,28 USD/rok przy założonym ruchu. Dane rozliczeniowe mogą się zmieniać.

## Przed obroną

Sprawdź aktualny adres WebUrl, CIDR i saldo kredytów, upewnij się, że strona oraz workflow działają. Przygotuj fikcyjne konto i terminy w przyszłości. Nie udostępniaj haseł, adresu e-mail subskrypcji ani linków wypisania się z SNS. Po obronie uzgodnij sprzątanie i wykonaj je dopiero po zabezpieczeniu dowodów i danych.
