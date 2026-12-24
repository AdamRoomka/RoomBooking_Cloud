# P6 – koszty, monitoring i element indywidualny

## Estymacja (do uzupełnienia w AWS Pricing Calculator po wyborze regionu)

Model: jedna EC2 t3.micro 730 h/miesiąc, 10 GB EBS gp3, jedna RDS MySQL
db.t3.micro Single-AZ 730 h/miesiąc, 20 GB gp3, jeden publiczny IPv4, dwa
sekrety, minimalny ruch S3 i SNS, jedna grupa logów, jeden alarm i dashboard.
Nie stosujemy NAT Gateway ani load balancera. Kredyty nie są obniżką stawek:
najpierw szacujemy koszt brutto, następnie analizujemy dostępne kredyty.
Kalkulator: https://calculator.aws/

| Pozycja | Jednostki do kalkulatora | Miesięcznie |
|---|---|---|
| EC2 | 730 h | do wyceny |
| EBS | 10 GB | do wyceny |
| RDS | 730 h + 20 GB | do wyceny |
| IPv4 | 730 h | do wyceny |
| CloudWatch | logi, metryka, alarm, dashboard | do wyceny |
| Secrets Manager | 2 sekrety, wywołania | do wyceny |
| S3 i SNS | mały ruch demonstracyjny | do wyceny |

## Monitorowanie

CloudWatch zbiera logi rezerwacji i Apache; metryka ReservationsCreated
zlicza wykonane rezerwacje. Dashboard pokazuje CPU EC2 i RDS oraz liczbę
rezerwacji. Alarm CPU EC2 wysyła komunikat do SNS. Potwierdzenie email
i demonstracja wymagają działającego konta AWS.

## Element indywidualny: AWS Systems Manager

Systems Manager umożliwia aktualizację kodu z CI/CD bez otwierania portu SSH.
W projekcie specjalny dokument Command przyjmuje klucz artefaktu S3.
Plany rozwoju: bezpieczne migracje, kontrola stanu aplikacji, automatyczny
rollback oraz test odtworzenia środowiska.
