<?php

/*
 * The company's published policies (version 1.0 of 15 December 2026) and the Grievance Officer named in them.
 * Change the date and version here whenever the text of a policy changes, and tell users about important changes.
 */
return [
    'updated_on' => '15 December 2026',
    'version' => '1.0',

    // The Grievance Officer's contact details, shown on every policy page.
    // The person's name is not shown on the website. Indian rules (IT Rules 2021, Consumer Protection
    // (E-Commerce) Rules 2020) expect a named officer: set GRIEVANCE_OFFICER_NAME on the server to show one.
    'grievance_officer' => [
        'name' => env('GRIEVANCE_OFFICER_NAME'),
        'title' => 'Technical Head',
        'email' => 'connect@dhanode.com', // The same customer address as config/company.php.
        'phone' => '+91 90360 41446',
    ],

    // Every policy page, in the order the footers list them. Keys are route names.
    'policies' => [
        'website.privacy' => 'Privacy Policy',
        'website.terms' => 'Terms of Service',
        'website.cookies' => 'Cookie Policy',
        'website.acceptable-use' => 'Acceptable Use Policy',
        'website.refunds' => 'Refund and Cancellation Policy',
        'website.copyright' => 'Copyright and Content Takedown Policy',
        'website.grievance' => 'Grievance Redressal Policy',
    ],
];
