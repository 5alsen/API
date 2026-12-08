<?php

return [

    'currency' => env('FINANCE_CURRENCY', 'EGP'),

    'money_scale' => 2,

    'quantity_scale' => 3,

    /*
    | Item totals: half away from zero to 2 decimal places.
    | Equal splits: largest remainder, members ordered by id ascending.
    | Pairwise debts: per purchase, creditors and debtors ordered by member id.
    */
    'rounding' => 'half_away_from_zero',

    'equal_split' => 'largest_remainder_by_member_id',

    'debt_allocation' => 'greedy_member_id_ascending_per_purchase',

];
