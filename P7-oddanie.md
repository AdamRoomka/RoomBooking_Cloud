# P7 – oddanie projektu i plan rozwoju

## Lista kontrolna

- [x] Repozytorium z kodem, IaC, skryptami i README.
- [x] Pierwsze wdrożenie od zera i walidacja szablonów CloudFormation.
- [x] Testy automatyczne i rzeczywisty test automatycznego wdrożenia GitHub Actions.
- [x] Rejestracja, logowanie, tworzenie rezerwacji, konflikt, anulowanie, dodanie sali przez administratora.
- [x] Potwierdzenie SNS i odebranie e-maila po rezerwacji.
- [x] Dashboard CloudWatch, log, własna metryka i stan alarmu.
- [x] Weryfikacja szyfrowania i prywatnej bazy RDS.
- [x] Kosztorys AWS Pricing Calculator: 46,69 USD/miesiąc.
- [x] Dokumentacja i dowody bez zbędnych danych prywatnych.
- [ ] Dodatkowe testy bezpieczeństwa wymienione w `testy.md`.
- [ ] Powtórne odtworzenie całego środowiska i weryfikacja sprzątania (zaplanować po zabezpieczeniu potrzebnych danych; nie usuwać przed obroną bez uzgodnienia).
- [ ] Budżet/alert kosztowy (do skonfigurowania, jeżeli dostępny w planie Free) i okresowa kontrola kredytów.
- [ ] Obrona: ćwiczenie demonstracji i odpowiedzi na pytania.

## Element indywidualny – AWS Systems Manager

SSM umożliwia zarządzanie EC2 bez publicznego SSH. Specjalny dokument SSM `Command` przyjmuje wyłącznie klucz wydania S3. GitHub Actions po teście wysyła pliki do S3, wywołuje dokument na konkretnej instancji, czeka na zakończenie i sprawdza status. Dodatkowo SSM służył do nadania roli administratora z wynikiem `Success`, bez pokazywania haseł.

## Plan rozwoju (projekt indywidualny)

1. Zaufany certyfikat TLS z domeną, docelowa strefa czasu uczelni, rozdzielenie uprawnień bootstrapu i uruchomienia aplikacji, ograniczenie uprawnień DB.
2. Testy automatyczne izolacji rezerwacji, równoległości oraz CSRF; wdrażanie wersji z kontrolą zdrowia i automatycznym rollbackiem.
3. Migracje schematu i plan kopii/odtwarzania; rozważenie Multi-AZ, Auto Scaling lub architektury serwerless dopiero po analizie kosztów i potrzeb.

Ocena projektu należy do prowadzącego; dokumentacja pokazuje dwa wybrane rozszerzenia (CI/CD i dashboard), a nie gwarantuje oceny.
