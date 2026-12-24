#!/bin/bash
set -euo pipefail
cd "$(dirname "$0")/.."
: "${AWS_REGION:?Set AWS_REGION}"
export AWS_DEFAULT_REGION="$AWS_REGION"
stack="${STACK_NAME:-roombooking}"
account=$(aws sts get-caller-identity --query Account --output text)
provider="arn:aws:iam::$account:oidc-provider/token.actions.githubusercontent.com"
if ! aws iam get-open-id-connect-provider --open-id-connect-provider-arn "$provider" >/dev/null 2>&1; then
  aws cloudformation deploy --stack-name "$stack-github-provider" --template-file infrastructure/github-provider.yml --capabilities CAPABILITY_IAM
fi
output() { aws cloudformation describe-stacks --stack-name "$stack" --query "Stacks[0].Outputs[?OutputKey=='$1'].OutputValue|[0]" --output text; }
aws cloudformation deploy --stack-name "$stack-github-role" --template-file infrastructure/github-role.yml --capabilities CAPABILITY_IAM --parameter-overrides "AppStack=$stack" "ArtifactsBucket=$(output ArtifactsBucket)" "InstanceId=$(output InstanceId)" "DocumentName=$(output DeploymentDocument)" "OidcProviderArn=$provider" --no-fail-on-empty-changeset
echo 'Set AWS_DEPLOY_ROLE_ARN in GitHub repository variables:'
aws cloudformation describe-stacks --stack-name "$stack-github-role" --query 'Stacks[0].Outputs[?OutputKey==`RoleArn`].OutputValue|[0]' --output text
