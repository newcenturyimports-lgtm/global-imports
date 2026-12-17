<?php

/*
|--------------------------------------------------------------------------
| Store facts used by the policy pages
|--------------------------------------------------------------------------
|
| The refund, pickup, privacy and terms pages read from here, so a change
| of address or return window is made once. Changing a policy number here
| changes the published policy: update "policies_updated" at the same time.
|
*/

return [
    'legal_name' => 'New Century Imports Inc.',
    'trading_name' => 'Global Market',
    'address' => '9926 W 87th Street, Overland Park, KS 66212',
    'phone' => '+1 (913) 227-9959',
    'email' => 'newcenturyimports@gmail.com',
    'hours' => 'Monday to Saturday, 10 am – 8 pm',

    // Where Uber couriers collect delivery orders. Same place as above, split
    // into the parts Uber asks for; the phone is the one couriers will call.
    'pickup' => [
        'street' => '9926 W 87th Street',
        'city' => 'Overland Park',
        'state' => 'KS',
        'zip' => '66212',
        'country' => 'US',
        'phone' => '+19132279959',
    ],

    // Unopened, non-perishable items can be returned within this many days.
    'return_days' => 14,
    // Problems with fresh, chilled or frozen items must be reported within this many hours.
    'perishable_report_hours' => 48,
    // Paid pickup orders are held this many days before being cancelled and refunded.
    'pickup_hold_days' => 7,
    // Refunds usually reach the customer's card within this range of business days.
    'refund_business_days' => '5–10',

    'policies_updated' => 'December 8, 2026',
];
