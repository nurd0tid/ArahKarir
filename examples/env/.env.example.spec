# TEMPLATE ONLY — DO NOT PUT REAL SECRETS HERE
APP_NAME="Career Learning Platform"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://career-platform.test
APP_TIMEZONE=UTC

LOG_CHANNEL=stack
LOG_LEVEL=debug

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=career_platform
DB_USERNAME=postgres
DB_PASSWORD=

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
REDIS_DB=0
REDIS_CACHE_DB=1

CACHE_STORE=redis
SESSION_DRIVER=redis
SESSION_LIFETIME=120
QUEUE_CONNECTION=redis

MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=no-reply@example.test
MAIL_FROM_NAME="${APP_NAME}"

CLOUDINARY_CLOUD_NAME=
CLOUDINARY_API_KEY=
CLOUDINARY_API_SECRET=
CLOUDINARY_FOLDER_PREFIX=career-platform/dev

BROADCAST_CONNECTION=reverb
REVERB_APP_ID=
REVERB_APP_KEY=
REVERB_APP_SECRET=
REVERB_HOST=career-platform.test
REVERB_PORT=443
REVERB_SCHEME=https
REVERB_SERVER_HOST=0.0.0.0
REVERB_SERVER_PORT=8080

# Payment provider variables are provider-specific and added when chosen.
PAYMENT_PROVIDER=sandbox
PAYMENT_SECRET=
PAYMENT_WEBHOOK_SECRET=

# Local/testing demo only. Seeder must also hard-check APP_ENV != production.
DEMO_SEED_ENABLED=true
DEMO_PASSWORD=Demo123!ChangeMe

# Video embed allowlist / demo provider configuration
VIDEO_YOUTUBE_ENABLED=true
VIDEO_YOUTUBE_PRIVACY_ENHANCED=true

# Optional Zoom API integration is not required for initial manual join-link workflow.
# If introduced later, keep all credentials server-side and masked.
ZOOM_INTEGRATION_ENABLED=false
ZOOM_ACCOUNT_ID=
ZOOM_CLIENT_ID=
ZOOM_CLIENT_SECRET=
