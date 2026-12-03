#!/usr/bin/env bash
# =====================================================================
# UVA SideQuest: one-time GCP setup + deploy.  Run it in Google Cloud Shell
# (it already has gcloud and the mysql client and is signed in as you).
#
#   git clone <your repo> && cd sidequest
#   PROJECT_ID=your-gcp-project bash deploy/gcp_setup.sh
#
# Creates: Cloud SQL for MySQL 8.0 instance (db-f1-micro), database `sidequest`,
#          the 17 tables + seed data + roles/users, an App Engine app, and deploys.
# Re-running is safe: existing resources are reused; the app is redeployed.
# Cost note: Cloud SQL bills while the instance runs. Stop it after grading:
#   gcloud sql instances patch sidequest-db --activation-policy=NEVER
# =====================================================================
set -euo pipefail
cd "$(dirname "$0")/.."

: "${PROJECT_ID:?Set PROJECT_ID, e.g. PROJECT_ID=cs4750-sidequest bash deploy/gcp_setup.sh}"
REGION="${REGION:-us-east4}"            # Northern Virginia, for both Cloud SQL and App Engine
INSTANCE="${INSTANCE:-sidequest-db}"
SECRETS=deploy/.secrets                 # git-ignored

# ---- passwords: generate once, keep in deploy/.secrets
if [[ -f $SECRETS ]]; then source "$SECRETS"; fi
# Cloud SQL password policy: needs lower, upper, digit and a symbol. '-' is safe in SQL, YAML and sed.
gen() { echo "$(openssl rand -hex 12)Aa1-"; }
ROOT_PASSWORD="${ROOT_PASSWORD:-$(gen)}"
APP_USER_PASSWORD="${APP_USER_PASSWORD:-$(gen)}"
APP_ADMIN_PASSWORD="${APP_ADMIN_PASSWORD:-$(gen)}"
DEV_PASSWORD="${DEV_PASSWORD:-$(gen)}"
umask 077
cat > "$SECRETS" <<EOF
ROOT_PASSWORD=$(printf %q "$ROOT_PASSWORD")
APP_USER_PASSWORD=$APP_USER_PASSWORD
APP_ADMIN_PASSWORD=$APP_ADMIN_PASSWORD
DEV_PASSWORD=$DEV_PASSWORD
EOF
umask 022
echo "Passwords saved to $SECRETS (keep this file private)."

gcloud config set project "$PROJECT_ID"
gcloud services enable sqladmin.googleapis.com appengine.googleapis.com cloudbuild.googleapis.com

# ---- 1. Cloud SQL instance + database
if ! gcloud sql instances describe "$INSTANCE" >/dev/null 2>&1; then
  echo "Creating Cloud SQL instance $INSTANCE (takes ~5-10 min)..."
  gcloud sql instances create "$INSTANCE" \
    --database-version=MYSQL_8_0 --edition=enterprise --tier=db-f1-micro \
    --region="$REGION" --storage-size=10GB --root-password="$ROOT_PASSWORD"
else
  echo "Cloud SQL instance $INSTANCE already exists."
fi
gcloud sql databases describe sidequest --instance="$INSTANCE" >/dev/null 2>&1 \
  || gcloud sql databases create sidequest --instance="$INSTANCE" --charset=utf8mb4

# ---- 2. Schema, seed data, security (roles + accounts)
if [[ "${SKIP_SQL:-0}" != "1" ]]; then
  APP_USER_PASSWORD=$APP_USER_PASSWORD APP_ADMIN_PASSWORD=$APP_ADMIN_PASSWORD DEV_PASSWORD=$DEV_PASSWORD bash deploy/build_sql.sh
  echo
  echo ">>> Loading build/all.sql. When asked for a password, paste the ROOT_PASSWORD from $SECRETS:"
  printf "ROOT_PASSWORD: %s\n" "$ROOT_PASSWORD"
  gcloud sql connect "$INSTANCE" --user=root --quiet < build/all.sql
  echo "Database loaded. (Re-run with SKIP_SQL=1 to redeploy without resetting data.)"
fi

# ---- 3. App Engine app + permission to reach Cloud SQL
gcloud app describe >/dev/null 2>&1 || gcloud app create --region="$REGION"
CONN=$(gcloud sql instances describe "$INSTANCE" --format='value(connectionName)')
SA=$(gcloud app describe --format='value(serviceAccount)')
gcloud projects add-iam-policy-binding "$PROJECT_ID" \
  --member="serviceAccount:${SA}" --role="roles/cloudsql.client" --condition=None >/dev/null

# ---- 4. app.yaml from template, then deploy
sed -e "s|__INSTANCE_CONNECTION_NAME__|${CONN}|" \
    -e "s|__APP_USER_PASSWORD__|${APP_USER_PASSWORD}|" \
    -e "s|__APP_ADMIN_PASSWORD__|${APP_ADMIN_PASSWORD}|" app.yaml.template > app.yaml
chmod 600 app.yaml
gcloud app deploy app.yaml --quiet

echo
echo "Deployed: https://$(gcloud app describe --format='value(defaultHostname)')"
echo "Demo logins: ethan_le / SeedPassword1!   (admin) kareem_fenaish / SeedPassword2!"
