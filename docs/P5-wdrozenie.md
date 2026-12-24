# P5 – wdrożenie infrastruktury jako kod

## Stan rzeczywisty

24.12.2026 wykonano pierwsze wdrożenie z pustego środowiska AWS w `eu-north-1`, na planie Free. Oba szablony przeszły walidację, `roombooking-artifacts` oraz `roombooking` utworzyły się poprawnie (`CREATE_COMPLETE`). Aplikacja została uruchomiona, po czym zrealizowano i udokumentowano testy funkcjonalne. Potem dodano subskrypcję SNS przez CloudFormation, weryfikując change set ograniczony do dodania `EmailSubscription`.

## Uruchomienie z repozytorium

W CloudShell lub terminalu z AWS CLI v2:

```bash
git clone https://github.com/AdamRoomka/RoomBooking_Cloud.git
cd RoomBooking_Cloud
export AWS_REGION=eu-north-1
export OWNER=AdamRoomka
export WEB_CIDR='TWOJ_PUBLICZNY_IPV4/32'
read -r -p 'Adres e-mail SNS (opcjonalny): ' NOTIFICATION_EMAIL
export NOTIFICATION_EMAIL
bash scripts/deploy.sh
```

Wartość `WEB_CIDR` zastąpić własnym adresem IPv4 i maską /32. Przed startem sprawdzić plan oraz saldo kredytów. Skrypt tworzy stos artefaktów, pakuje kod oraz tworzy główny stos. EC2 pobiera paczkę z S3, instaluje Apache/PHP, tworzy bazę i konfigurację, uruchamia CloudWatch Agent oraz sygnalizuje gotowość CloudFormation. Po uruchomieniu potwierdzić subskrypcję SNS w poczcie.

## Szablony

| Plik | Zakres |
|---|---|
| `infrastructure/artifacts.yml` | Prywatny szyfrowany bucket S3, cykl życia artefaktów |
| `infrastructure/main.yml` | VPC, EC2, RDS, subnety, grupy zabezpieczeń, IAM, SNS, Secrets Manager, SSM i CloudWatch |
| `infrastructure/github-provider.yml` | Dostawca tożsamości GitHub OIDC |
| `infrastructure/github-role.yml` | Rola wdrożeniowa z zaufaniem do repozytorium main |

## Weryfikacja i odtworzenie

```bash
aws cloudformation describe-stacks --stack-name roombooking --region eu-north-1 --query 'Stacks[0].StackStatus' --output text
aws cloudformation describe-stacks --stack-name roombooking --region eu-north-1 --query 'Stacks[0].Outputs' --output table
```

Pierwsze wdrożenie od zera potwierdziło działanie skryptu. Powtórne usunięcie i odtworzenie całej infrastruktury nie zostało jeszcze wykonane; wymaga zaplanowania terminu i zabezpieczenia danych/dowodów. Do demonstracji można pokazać uruchomienie skryptu oraz istniejące wyniki; tworzenie RDS może potrwać dłużej niż czas obrony. Jeśli potrzebne jest właściwe ponowne wdrożenie, uruchomić osobny stos z inną wartością `STACK_NAME`, po uprzednim sprawdzeniu kredytów, a po teście usunąć dokładnie ten stos. Nie wykonywać tego w ciemno.

## CI/CD

Po utworzeniu głównego stosu wykonać `bash scripts/enable-cicd.sh` i ustawić GitHub Actions Variables (`AWS_DEPLOY_ROLE_ARN`, `AWS_REGION`, `AWS_STACK_NAME`). Poprawiono format subject OIDC dla nowego repozytorium (identyfikatory właściciela i repozytorium). Workflow na push do main testuje kod, uwierzytelnia się, przesyła artefakt i uruchamia SSM. [Udane wdrożenie](https://github.com/AdamRoomka/RoomBooking_Cloud/actions/runs/51605589378).
