# Infrastruktura AWS

`artifacts.yml` – prywatny szyfrowany bucket S3.
`main.yml` – VPC, EC2, RDS, SNS, Secrets Manager, IAM, SSM, dashboard i alarm.
`github-provider.yml` – opcjonalny dostawca tożsamości GitHub OIDC.
`github-role.yml` – rola tylko dla wydawania aplikacji z main.

Pierwsze wdrożenie: `bash scripts/deploy.sh` (wymaga AWS CLI, uwierzytelnienia, regionu, OWNER i WEB_CIDR).
Aktualizacja kodu: `bash scripts/release.sh`.
Usunięcie środowiska: `bash scripts/delete.sh`.
Nie uruchamiać bez zgody właściciela konta oraz sprawdzenia dostępnych usług i budżetu.
