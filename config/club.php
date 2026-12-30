<?php

return [
    // Club name shown in the interface.
    'name' => env('CLUB_NAME', 'Schachverein'),

    // Years after the date of leave before the administrator is asked to
    // delete or anonymise a former member (REQ-014). Ten years matches the
    // longest retention period for accounting records in German tax law.
    'retention_years' => (int) env('CLUB_RETENTION_YEARS', 10),

    // Default country for new members and addresses (REQ-016).
    'default_country' => 'DE',
];
