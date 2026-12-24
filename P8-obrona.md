# P8 – scenariusz obrony, 10 minut

1. (1 min) Cel biznesowy i funkcje.
2. (2 min) Diagram: VPC, publiczne EC2, prywatne RDS.
3. (2 min) CloudFormation, odtworzenie i bezpieczeństwo.
4. (2 min) Demo: użytkownik rezerwuje salę i system odrzuca konflikt.
5. (2 min) CloudWatch: logi, metryki, dashboard, alarm; CI/CD.
6. (1 min) Kosztorys, ograniczenia i plany rozwoju.

## Przykładowe pytania

- Dlaczego RDS nie ma publicznego adresu? Dostęp tylko z grupy EC2.
- Jak zapobiegamy podwójnej rezerwacji? Transakcja i blokada rekordu sali,
  potem sprawdzenie nakładającego się czasu.
- Gdzie przechowujemy hasła? Secrets Manager; na serwerze konfiguracja
  dostępna tylko dla potrzeb procesu aplikacji. Hasła użytkowników hashujemy.
- Jak GitHub wdraża bez stałego klucza? OIDC i krótkotrwałe uwierzytelnienie.
- Po co CloudFormation? Powtarzalne, wersjonowane deklaracje zasobów.
- Jak ograniczamy koszty? Niewielkie instancje, Single-AZ, brak NAT,
  zasoby usuwane po testach, budżet i monitoring.
