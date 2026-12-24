# P3 – projekt wstępny architektury i bezpieczeństwa

| Usługa | Uzasadnienie |
|---|---|
| EC2 | Warstwa obliczeniowa, aplikacja PHP |
| RDS MySQL | Trwałość danych, oddzielna warstwa danych |
| VPC | Izolacja sieci, publiczna warstwa aplikacji i prywatna baza |
| Secrets Manager | Uwierzytelnienie aplikacji do bazy poza repozytorium |
| SNS | Powiadomienia e-mail do subskrybenta administracyjnego |
| CloudWatch | Logi, metryki, alarm oraz dashboard |
| CloudFormation | Powtarzalna infrastruktura |
| GitHub Actions | Testy i automatyczne wdrożenie |

## Plan bezpieczeństwa

- RDS bez publicznego dostępu; port 3306 tylko z grupy zabezpieczeń EC2.
- Szyfrowanie EBS, RDS i sekretów; HTTPS przed udostępnieniem prawdziwych danych.
- Dostęp administracyjny EC2 przez Systems Manager, jeśli dostępny na koncie.
- Minimalne uprawnienia IAM, osobna rola aplikacji i wdrożenia.
- Hasła użytkowników haszowane, sesje, kontrola ról, tokeny CSRF, parametryzowane zapytania.
- Brak danych logowania w kodzie i logach. Dane demonstracyjne fikcyjne.
- Przed wdrożeniem potwierdzić reguły IAM oraz budżet z właścicielem konta.

## Plan realizacji

P4: sieć i RDS w CloudFormation; P5: EC2 i wdrożenie aplikacji; P6: SNS,
CloudWatch, dashboard, CI/CD oraz kosztorys; P7: testy, odtworzenie i dokumentacja;
P8: prezentacja i demonstracja. Dokładne parametry zależą od konta.

## Ograniczenia wersji demonstracyjnej

- Bez własnej domeny użyto certyfikatu samopodpisanego i ograniczenia publicznego
  HTTPS do parametru CIDR. W środowisku produkcyjnym wymagany jest zaufany certyfikat.
- Jedna instancja EC2 i Single-AZ RDS nie zapewniają wysokiej dostępności.
- Rola EC2 czyta sekret administracyjny wyłącznie w celu inicjalizacji, ale
  uprawnienie pozostaje przy instancji; docelowo należy oddzielić rolę bootstrapu.
- GitHub Actions aktualizuje kod, nie wykonuje automatycznych migracji schematu.
- Szablony i funkcjonalność wymagają sprawdzenia w prawdziwym środowisku.
