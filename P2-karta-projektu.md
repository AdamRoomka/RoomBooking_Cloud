# P2 – Karta projektu

**Temat:** System rezerwacji sal w Filii

**Nazwa:** RoomBooking Cloud

**Wykonawca:** Adam Romaševski – projekt indywidualny

## Cel

Zaprojektowanie, wdrożenie i przetestowanie aplikacji webowej do rezerwowania sal uczelnianych. Cała infrastruktura chmurowa będzie możliwa do odtworzenia z repozytorium, z wykorzystaniem CloudFormation.

## Wymagania funkcjonalne

- Rejestracja i logowanie użytkownika.
- Lista sal z informacją o pojemności i wyposażeniu.
- Rezerwowanie sali na wybrany przedział czasu.
- Uniemożliwienie nakładających się aktywnych rezerwacji.
- Przeglądanie i anulowanie własnych rezerwacji.
- Panel administratora: zarządzanie salami i rezerwacjami.
- Powiadomienie administratora pocztą elektroniczną o nowej rezerwacji (SNS).

## Wymagania niefunkcjonalne

- Prywatna baza danych, własny VPC, podsieć publiczna i prywatne.
- Hasła i dane uwierzytelniające poza kodem, szyfrowanie danych w spoczynku.
- CloudFormation, tagi Project i Owner, monitoring i alarm CloudWatch.
- Git, README, testy i szacowanie miesięcznego kosztu.

## Wstępny diagram

```mermaid
flowchart TD
  U[Użytkownik / administrator] --> W[EC2: Apache + PHP]
  subgraph V[VPC]
    subgraph PUB[Podsieć publiczna]
      W
    end
    subgraph PRIV[Podsieci prywatne]
      D[(RDS MySQL)]
    end
    W --> D
  end
  W --> S[SNS: powiadomienia]
  W --> M[Secrets Manager]
  W --> C[CloudWatch]
  G[GitHub Actions] --> F[CloudFormation]
  F -. tworzy .-> V
```

## Rozszerzenia na ocenę bardzo dobrą

1. Dashboard CloudWatch z metrykami aplikacji i infrastruktury.
2. Potok GitHub Actions z automatycznym wdrożeniem po zmianach w main.

Wdrożenie i testy podstawowych funkcji wykonano 24.12.2026 w eu-north-1. Diagram docelowy znajduje się w P3, a wyniki w dokumentacji P5–P8.
