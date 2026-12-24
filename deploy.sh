#!/bin/bash
set -euo pipefail
cd "$(dirname "$0")/.."
: "${AWS_REGION:?Set AWS_REGION, e.g. eu-central-1}"
: "${OWNER:?Set OWNER}"
: "${WEB_CIDR:?Set WEB_CIDR to allowed IPv4 CIDR, e.g. your IP/32}"
export AWS_DEFAULT_REGION="$AWS_REGION"
stack="${STACK_NAME:-roombooking}"
aws sts get-caller-identity
aws cloudformation deploy --stack-name "$stack-artifacts" --template-file infrastructure/artifacts.yml --parameter-overrides "Owner=$OWNER" --tags Project=RoomBooking "Owner=$OWNER" --no-fail-on-empty-changeset
bucket=$(aws cloudformation describe-stacks --stack-name "$stack-artifacts" --query 'Stacks[0].Outputs[?OutputKey==`Bucket`].OutputValue|[0]' --output text)
tmp=$(mktemp)
trap 'rm -f "$tmp"' EXIT
key="releases/$(date -u +%Y%m%d%H%M%S)-$(git rev-parse --short HEAD 2>/dev/null || echo local).tar.gz"
tar -czf "$tmp" app database scripts
aws s3 cp "$tmp" "s3://$bucket/$key"
aws cloudformation deploy --stack-name "$stack" --template-file infrastructure/main.yml --capabilities CAPABILITY_IAM --parameter-overrides "Owner=$OWNER" "WebCidr=$WEB_CIDR" "ArtifactsBucket=$bucket" "ReleaseKey=$key" "NotificationEmail=${NOTIFICATION_EMAIL:-}" --tags Project=RoomBooking "Owner=$OWNER" --no-fail-on-empty-changeset
aws cloudformation describe-stacks --stack-name "$stack" --query 'Stacks[0].Outputs' --output table
echo 'Wait for EC2 bootstrap and verify via Systems Manager before testing.'
