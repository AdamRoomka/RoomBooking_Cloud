#!/bin/bash
set -euo pipefail
: "${AWS_REGION:?Set AWS_REGION}"
export AWS_DEFAULT_REGION="$AWS_REGION"
stack="${STACK_NAME:-roombooking}"
echo "WARNING: will permanently delete the application, database and stored releases in $stack."
read -r -p "Type DELETE to confirm: " response
[[ "$response" == DELETE ]] || exit 1
bucket=$(aws cloudformation describe-stacks --stack-name "$stack-artifacts" --query 'Stacks[0].Outputs[?OutputKey==`Bucket`].OutputValue|[0]' --output text)
for name in "$stack-github-role" "$stack"; do
  if aws cloudformation describe-stacks --stack-name "$name" >/dev/null 2>&1; then
    aws cloudformation delete-stack --stack-name "$name"
    aws cloudformation wait stack-delete-complete --stack-name "$name"
  fi
done
aws s3 rm "s3://$bucket" --recursive
aws cloudformation delete-stack --stack-name "$stack-artifacts"
aws cloudformation wait stack-delete-complete --stack-name "$stack-artifacts"
echo 'Application stacks deleted. Shared GitHub OIDC provider intentionally retained.'
