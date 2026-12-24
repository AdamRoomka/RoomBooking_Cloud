# P6 – koszty, monitoring i element indywidualny

## Estymacja kosztów

Źródło: [eksport AWS Pricing Calculator z 24.12.2026](dowody/kosztorys-aws-2026-12-24.pdf).
Region: Europe (Stockholm), `eu-north-1`. Model On-Demand, 1 instancja EC2 i 1 RDS przez cały miesiąc (730 h), mały ruch demonstracyjny.

| Usługa | Założenia | USD/miesiąc |
|---|---|---:|
| EC2 + EBS | t3.micro, Linux, 10 GB gp3 | 8,72 |
| RDS MySQL | db.t3.micro, Single-AZ, 20 GB gp3 | 33,06 |
| VPC | 1 używany publiczny IPv4, 0 nieużywanych | 3,65 |
| Secrets Manager | 2 sekrety, 100 wywołań miesięcznie | 0,80 |
| CloudWatch | 1 metryka niestandardowa, 1000 odczytów, 0,1 GB logów, 1 dashboard i alarm | 0,46 |
| S3 | 0,1 GB, 100 operacji zapisu i 100 odczytu | 0,00 |
| SNS | 100 żądań i 100 powiadomień e-mail | 0,00 |
| **Razem** | | **46,69** |

Koszt jednorazowy 0,00 USD; koszt 12 miesięcy 560,28 USD. Są to wartości kalkulatora, nie faktura; nie obejmują podatków, zakładają pomijalny transfer danych i zawierają wybrane rabaty Free Tier w kalkulatorze. Pozycje S3/SNS zaokrąglono w eksporcie do 0,00 USD. Rzeczywista retencja logów wynosi 7 dni; kalkulator stosuje założenie miesięczne. Nie korzystamy z NAT Gateway ani load balancera.

## Kontrola kredytów

Na zrzucie Billing z 24.12.2026 plan Free miał 120 USD dostępnych kredytów, 0,00 USD do zapłaty i 183 dni do daty końcowej (24.06.2027). Rozliczenia aktualizują się z opóźnieniem. Przy koszcie kalkulatora 120 / 46,69 ≈ 2,57 miesiąca; rzeczywisty czas zależy od zużycia i limitów. Nie należy przechodzić na plan Paid. Po demonstracji usunąć środowisko zgodnie z README, dopiero po zabezpieczeniu potrzebnych dowodów i danych, oraz sprawdzić Billing.

## Monitoring

24.12.2026 zweryfikowano dashboard `roombooking-monitoring`: CPU EC2 i RDS, własną metrykę ReservationsCreated oraz zdarzenie `ROOMBOOKING_RESERVATION_CREATED` w grupie `/roombooking/roombooking/app`. Alarm CPU EC2 miał stan OK, próg 80%. Potwierdzono subskrypcję SNS przez e-mail i otrzymanie wiadomości „RoomBooking: nowa rezerwacja” po nowej rezerwacji. Nie wywoływano sztucznego obciążenia CPU w celu zmiany stanu alarmu.

## Rozszerzenia i element indywidualny

Dashboard CloudWatch monitoruje infrastrukturę i aplikację. AWS Systems Manager aktualizuje kod z CI/CD bez otwierania portu SSH. GitHub Actions uwierzytelnia się przez OIDC, a po zaliczonych testach przesyła artefakt do S3 i wywołuje dokument SSM. Udany przebieg: https://github.com/AdamRoomka/RoomBooking_Cloud/actions/runs/51605589378.

Plany rozwoju: zaufany certyfikat TLS, bezpieczne migracje, kontrola stanu aplikacji, automatyczny rollback i test odtworzenia środowiska.
