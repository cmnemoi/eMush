#!/bin/sh

set -euo pipefail

# Check if environment parameter is provided
if [ -z "${1:-}" ]; then
  echo "Error: Environment parameter is required (staging or production)"
  exit 1
fi

ENVIRONMENT=$1

# Validate environment parameter
if [ "$ENVIRONMENT" != "staging" ] && [ "$ENVIRONMENT" != "production" ]; then
  echo "Error: Environment must be 'staging' or 'production'"
  exit 1
fi

FILE_URL="https://gitlab.com/api/v4/projects/eternaltwin%2Fconfig/repository/files/pousty%2Fapps%2Femush%2Fchannels%2F${ENVIRONMENT}.json"

RESPONSE=$(curl --silent --show-error --fail-with-body \
  --header "PRIVATE-TOKEN: ${CONFIG_REPO_TOKEN}" \
  "${FILE_URL}?ref=main") \
  || { echo "Error: failed to fetch ${ENVIRONMENT}.json: $RESPONSE"; exit 1; }

CURRENT_CONTENT=$(echo "$RESPONSE" | jq -er '.content' | base64 -d) \
  || { echo "Error: unexpected response when fetching ${ENVIRONMENT}.json: $RESPONSE"; exit 1; }

NEW_CONTENT=$(echo "$CURRENT_CONTENT" | jq --arg hash "$CI_COMMIT_SHA" \
'.release = $hash')

echo "Updating ${ENVIRONMENT}.json with commit $CI_COMMIT_SHA"

echo "$NEW_CONTENT" | jq '.'

RESPONSE=$(curl --silent --show-error --fail-with-body \
  --request PUT \
  --header "PRIVATE-TOKEN: ${CONFIG_REPO_TOKEN}" \
  --header "Content-Type: application/json" \
  --data "{
    \"branch\": \"main\",
    \"content\": $(echo "$NEW_CONTENT" | jq -Rs .),
    \"commit_message\": \"[emush] [${ENVIRONMENT}] $CI_COMMIT_SHA\"
  }" \
  "${FILE_URL}") \
  || { echo "Error: failed to update ${ENVIRONMENT}.json: $RESPONSE"; exit 1; }

echo "$RESPONSE"
