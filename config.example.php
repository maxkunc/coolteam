<?php
// Zkopírujte jako config.php (ten se necommituje) a upravte.
return [
    // Kam chodí poptávky
    'to' => 'info@cool-team.cz',
    // Odesílatel – musí to být adresa na doméně webu, jinak e-maily skončí ve spamu
    'from' => 'web@cool-team.cz',
    'subject_prefix' => 'Poptávka z webu',

    // Cloudflare Turnstile (https://dash.cloudflare.com/ → Turnstile → Add site).
    // Tajný klíč sem; veřejný "site key" do index.html do data-sitekey u .cf-turnstile.
    // Prázdné = Turnstile vypnutý (zůstává honeypot + kontrola času + limit na IP).
    'turnstile_secret' => '',

    // Antispam
    'min_seconds' => 3,   // rychlejší odeslání od načtení stránky = robot
    'max_per_hour' => 5,  // max. poptávek z jedné IP za hodinu
];
