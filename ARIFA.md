# Uzima Milele 2.2.10 staging

This is a Laravel 12 / Filament 3 release module based on main. Register the provider only once.

## Verification
Use an isolated test database. The included GitHub workflow uses SQLite in memory, HTTP mocking and disabled sends. Set APP_ENV=testing, ARIFA_ENABLED=true, ARIFA_SEND=false, DB_CONNECTION=sqlite, DB_DATABASE=:memory: and a disposable APP_KEY. Run vendor/bin/phpunit tests/Feature/ArifaTest.php.

## Staging setup
1. Back up staging, migrate the two new tables, then enable ARIFA_ENABLED=true in the target environment after migration. Keep ARIFA_SEND=false. Refresh config and route caches together whenever changing the flag. Ensure the existing Laravel scheduler runs every minute. Check php artisan schedule:list and php artisan route:list --path=notifications.
2. Use an administrator account in the Filament admin panel. Publish a test announcement with a future Tanzania time. Check GET /api/mobile/v1/notifications before and after that time. The app uses the configured API host, so ensure the staging host matches before testing. Existing posts remain available via normal content feeds. New Eloquent publication events populate history; direct database edits bypass model events.
3. Verify swipe deletion, cancel, clear, restore after restart, and with two signed-in devices pull to refresh after an edit. Pending edits are stored per session. Expired sessions cannot upload unsent edits. Local history holds 100 items. State sync returns up to 500 recent edits. Disabled push preferences affect topic subscriptions, not the public content feeds.
4. Delivery is off by default. For a separately authorized development pilot only, configure ARIFA_CREDENTIALS_FILE with a read-only service account file outside the app directory restricted to the PHP service user. Staging uses uzima-milele-development. Production requires a separate ARIFA_PRODUCTION_PROJECT matching the service account. Never commit credentials. ARIFA_SEND=true targets all matching topics within the selected project, including any other subscribed devices. Do not enable this on shared topics without audience approval. If another push worker exists, avoid duplicate dispatch. Status accepted is FCM acceptance, not device delivery. Failed or interrupted attempts require investigation and are not automatically retried. Disabled runs archive due rows without back-sending them.
5. To disable, turn both flags off and refresh config and route caches. Leave tables intact to preserve history. Never reuse development credentials in production.

## Android signing
The mobile workflow can restore a dedicated Android debug keystore from the private Actions secret UZIMA_ANDROID_DEBUG_KEYSTORE_BASE64. Set it once from a trusted workstation using a dedicated staging debug key, not a production key. If absent, each runner uses a temporary certificate. Check certificate compatibility before replacing an existing installation. A new signer cannot update older builds signed with a different key.
