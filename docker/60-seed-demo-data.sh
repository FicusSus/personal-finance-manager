#!/bin/sh
# Runs after the migrations. The seeder does nothing when the demo account already exists.
if [ "$SEED_DEMO_DATA" = "true" ]; then
    php "$APP_BASE_DIR/artisan" db:seed --class=DemoSeeder --force
fi
