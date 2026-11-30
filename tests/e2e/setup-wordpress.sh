#!/usr/bin/env bash
set -euo pipefail

site=$1
site_url=$2
prefix=$3
admin_email="admin@${APPGPT_TEST_EMAIL_DOMAIN:-example.invalid}"
wp core download --version=6.7.12 --path="$site"
wp config create --path="$site" --dbname="$APPGPT_TEST_DB_NAME" --dbuser="$APPGPT_TEST_DB_USER" --dbpass="$APPGPT_TEST_DB_PASSWORD" --dbhost="$APPGPT_TEST_DB_HOST" --dbprefix="$prefix"
wp config set WP_ENVIRONMENT_TYPE local --path="$site"
wp config set APPGPT_TEST_ENVIRONMENT true --raw --path="$site"
wp config set WP_POST_REVISIONS 1 --raw --path="$site"
wp config set DISABLE_WP_CRON true --raw --path="$site"
install_args=()
if [ -n "${APPGPT_UPGRADE_PASSWORD:-}" ]; then install_args+=("--admin_password=$APPGPT_UPGRADE_PASSWORD"); fi
wp core install --path="$site" --url="$site_url" --title='AppGPT Core test' --admin_user=appgpt_test --admin_email="$admin_email" --skip-email "${install_args[@]}"
wp plugin install seo-by-rank-math --activate --path="$site"
wp eval 'delete_transient( "_rank_math_activation_redirect" );' --path="$site"
