<?php

return [
    'purchase_status' => [
        'draft' => 'Draft',
        'confirmed' => 'Confirmed',
        'cancelled' => 'Cancelled',
    ],
    'settlement_status' => [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'cancelled' => 'Cancelled',
    ],
    'member_role' => [
        'admin' => 'Admin',
        'member' => 'Member',
    ],
    'member_status' => [
        'active' => 'Active',
        'inactive' => 'Inactive',
        'left' => 'Left',
    ],
    'activity_action' => [
        'purchase' => [
            'created' => 'Purchase created',
            'updated' => 'Purchase updated',
            'confirmed' => 'Purchase confirmed',
            'cancelled' => 'Purchase cancelled',
        ],
        'purchase_item' => [
            'created' => 'Purchase item created',
            'updated' => 'Purchase item updated',
            'deleted' => 'Purchase item deleted',
        ],
        'purchase_payment' => [
            'created' => 'Contribution recorded',
            'updated' => 'Contribution updated',
            'deleted' => 'Contribution deleted',
        ],
        'purchase_participant' => [
            'created' => 'Participant added',
            'updated' => 'Participant updated',
            'deleted' => 'Participant removed',
        ],
        'settlement' => [
            'created' => 'Settlement created',
            'confirmed' => 'Settlement confirmed',
            'cancelled' => 'Settlement cancelled',
        ],
        'member' => [
            'created' => 'Member created',
            'updated' => 'Member updated',
            'deactivated' => 'Member deactivated',
            'reactivated' => 'Member reactivated',
        ],
        'category' => [
            'created' => 'Category created',
            'updated' => 'Category updated',
            'status_changed' => 'Category status changed',
        ],
    ],
];
