#!/bin/bash
set -euo pipefail
cd "$(dirname "$0")/.."
stack="${STACK_NAME:-roombooking}"
output() { aws cloudformation describe-stacks --stack-name "$stack" --query "Stacks[0].Outputs[?OutputKey=='$1'].OutputValue|[0]" --output text; }
bucket=$(output ArtifactsBucket); instance=$(output InstanceId); doc=$(output DeploymentDocument)
tmp=$(mktemp)
trap 'rm -f "$tmp"' EXIT
key="releases/${GITHUB_SHA:-$(date -u +%Y%m%d%H%M%S)}.tar.gz"
tar -czf "$tmp" app database scripts
aws s3 cp "$tmp" "s3://$bucket/$key"
command=$(aws ssm send-command --instance-ids "$instance" --document-name "$doc" --parameters "ReleaseKey=$key" --query 'Command.CommandId' --output text)
aws ssm wait command-executed --command-id "$command" --instance-id "$instance"
aws ssm get-command-invocation --command-id "$command" --instance-id "$instance" --query Status --output text
