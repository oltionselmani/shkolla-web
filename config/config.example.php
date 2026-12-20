<?php
/**
 * Kopjoni këtë skedar si config/config.local.php dhe plotësoni vlerat.
 * config.local.php NUK duhet të ruhet në git (është në .gitignore).
 *
 * Në XAMPP mjafton kjo (vlerat e paracaktuara):
 *   BASE_URL = http://localhost/kuvendi-lezhes/
 *   DB_HOST  = localhost, DB_USER = root, DB_PASS = '', DB_NAME = kuvendi-lezhes
 *
 * Në hosting (p.sh. InfinityFree) merrni vlerat nga paneli i hostit: "MySQL Databases".
 */
return [
    // Adresa e plotë e faqes, me "/" në fund.
    'BASE_URL' => 'http://localhost/kuvendi-lezhes/',

    // Databaza MySQL
    'DB_HOST' => 'localhost',
    'DB_PORT' => 3306,
    'DB_USER' => 'root',
    'DB_PASS' => '',
    'DB_NAME' => 'kuvendi-lezhes',

    // Email-i që dërgon njoftimet për aplikimet (Gmail me "App Password").
    // Lëreni bosh që ta çaktivizoni dërgimin e email-ave (p.sh. në demo).
    'MAIL_USER'      => '',
    'MAIL_PASS'      => '',
    'MAIL_HOST'      => 'smtp.gmail.com',
    'MAIL_PORT'      => 587,
    'MAIL_FROM_NAME' => 'Kuvendi Lezhes',

    // true vetëm gjatë zhvillimit: tregon gabimet e PHP në ekran.
    'APP_DEBUG' => false,
];
