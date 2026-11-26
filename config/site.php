<?php

/*
|--------------------------------------------------------------------------
| Arcadia
|--------------------------------------------------------------------------
|
| One host, one address per page, and one language kept in the session (`ResolveLocale`): the
| screens' words and the content they list. A guide's link speaks the guide's own.
|
*/

return [

    // The screens' language until this browser chooses one.
    // Never the account's language nor the browser's: Arcadia's market speaks Spanish.
    'default_locale' => 'es',

    'locales' => ['es', 'en'],

    // Given to readers in the privacy note and the request popup. `?:`, not env()'s default:
    // `.env.example` ships the key empty, and an empty key would hide the address.
    'contact_email' => env('ARCADIA_CONTACT_EMAIL') ?: 'yhndevside@gmail.com',

    // How many devices one account may read on, unless the account's own says otherwise
    // (option D). Three: a phone, a laptop, and WhatsApp's own browser on that phone,
    // which keeps cookies apart from the phone's. `?:` for the reason above.
    'device_limit' => (int) (env('ARCADIA_DEVICE_LIMIT') ?: 3),

    // Off, no browser is counted as a device and no one is sent to choose one: the limit,
    // its swap and the owner's revoke all stop. Rows already kept stay, and count again on.
    'device_limit_enabled' => (bool) env('ARCADIA_DEVICE_LIMIT_ENABLED', false),

    // On, an email-and-password registration is verified at once: no mail, no link to follow.
    // A local convenience — on by default only where `APP_ENV` is `local`, never in production.
    'auto_verify_email' => (bool) env('ARCADIA_AUTO_VERIFY_EMAIL', env('APP_ENV') === 'local'),

];
