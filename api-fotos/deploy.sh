#!/usr/bin/env bash
set -euo pipefail

# ========= CONFIG =========
RG="RG-SIS-FOTOS"
APP="sisfotos-api-8396"
ACR="acrfotos11477"
IMAGE_NAME="sisfotos-api"
TAG="$(date +%Y%m%d%H%M%S)"
# ==========================

echo "🔐 Getting ACR login server..."
ACR_LOGIN_SERVER="$(az acr show -n "$ACR" --query loginServer -o tsv)"

echo "🔑 Getting ACR credentials..."
ACR_USER="$(az acr credential show -n "$ACR" --query username -o tsv)"
ACR_PASS="$(az acr credential show -n "$ACR" --query passwords[0].value -o tsv)"

echo "🐳 Logging into ACR..."
echo "$ACR_PASS" | docker login "$ACR_LOGIN_SERVER" -u "$ACR_USER" --password-stdin

echo "🐳 Building Docker image..."
docker build -t "$ACR_LOGIN_SERVER/$IMAGE_NAME:$TAG" .

echo "📤 Pushing image..."
docker push "$ACR_LOGIN_SERVER/$IMAGE_NAME:$TAG"

echo "⚙️ Setting required app settings for container..."
az webapp config appsettings set -g "$RG" -n "$APP" --settings \
  WEBSITES_ENABLE_APP_SERVICE_STORAGE=false

echo "🔄 Updating App Service container..."
az webapp config container set \
  -g "$RG" -n "$APP" \
  --container-image-name "$ACR_LOGIN_SERVER/$IMAGE_NAME:$TAG" \
  --container-registry-url "https://$ACR_LOGIN_SERVER" \
  --container-registry-user "$ACR_USER" \
  --container-registry-password "$ACR_PASS"

echo "♻ Restarting App Service..."
az webapp restart -g "$RG" -n "$APP"

echo "✅ Deployment complete!"
echo "🚀 Image deployed: $ACR_LOGIN_SERVER/$IMAGE_NAME:$TAG"

echo "🔎 Current container config:"
az webapp config show -g "$RG" -n "$APP" --query "{linuxFxVersion:linuxFxVersion, appCommandLine:appCommandLine}" -o json
