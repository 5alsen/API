<?php

return [
    // Authentication
    'invalid_credentials' => 'These credentials do not match our records.',
    'inactive_account' => 'This account is inactive.',
    'logged_out' => 'Logged out.',
    'password_changed' => 'Password changed.',
    'current_password_incorrect' => 'The current password is incorrect.',
    'unauthenticated' => 'Unauthenticated.',
    'me_retrieved' => 'Current user retrieved.',

    // Housing
    'housing_required' => 'You are not a member of any housing.',
    'housing_multiple_required' => 'Multiple housings available. Specify X-Housing-Id.',
    'housing_forbidden' => 'Your membership in this housing is not active.',
    'housing_retrieved' => 'Housing retrieved.',
    'housing_members_retrieved' => 'Housing members retrieved.',
    'housing_settings_retrieved' => 'Housing settings retrieved.',

    // Members
    'last_admin' => 'The housing must keep at least one active administrator.',
    'invalid_member' => 'The member does not belong to this housing.',
    'inactive_member' => 'Inactive or departed members cannot participate in new purchases.',
    'member_created' => 'Member created.',
    'member_updated' => 'Member updated.',
    'member_status_updated' => 'Member status updated.',
    'members_retrieved' => 'Members retrieved.',
    'member_retrieved' => 'Member retrieved.',

    // Categories
    'category_in_use' => 'This category is used by purchase items and cannot be deleted. Deactivate it instead.',
    'category_created' => 'Category created.',
    'category_updated' => 'Category updated.',
    'category_deleted' => 'Category deleted.',
    'category_status_updated' => 'Category status updated.',
    'categories_retrieved' => 'Categories retrieved.',
    'category_retrieved' => 'Category retrieved.',
    'inactive_category' => 'This category is inactive and cannot be used in new operations.',

    // Purchases
    'purchase_created' => 'Purchase created.',
    'purchase_updated' => 'Purchase updated.',
    'purchase_deleted' => 'Purchase deleted.',
    'purchase_confirmed' => 'Purchase confirmed.',
    'purchase_cancelled' => 'Purchase cancelled.',
    'purchases_retrieved' => 'Purchases retrieved.',
    'purchase_retrieved' => 'Purchase retrieved.',
    'purchase_not_draft' => 'Only draft purchases can be changed.',
    'purchase_not_confirmed' => 'Only confirmed purchases can be cancelled.',
    'purchase_empty' => 'A purchase must contain at least one item.',
    'item_total_mismatch' => 'Item ":name" total does not match quantity × unit price.',
    'total_mismatch' => 'Purchase total does not match the sum of item totals.',
    'item_without_participants' => 'Item ":name" has no participants.',
    'shares_mismatch' => 'Participant shares must add up to the item total.',
    'purchase_without_payments' => 'A purchase must have at least one contributor.',
    'payments_mismatch' => 'Purchase contributions do not add up to the purchase total.',
    'cross_housing_member' => 'All members must belong to the same housing.',
    'inactive_member_in_purchase' => 'All members must be active.',
    'cancellation_reason_required' => 'A cancellation reason is required.',

    // Items
    'item_created' => 'Item created.',
    'item_updated' => 'Item updated.',
    'item_deleted' => 'Item deleted.',

    // Payments
    'payment_created' => 'Payment created.',
    'payment_updated' => 'Payment updated.',
    'payment_deleted' => 'Payment deleted.',
    'payment_duplicate_member' => 'This member already has a contribution on this purchase.',
    'payments_retrieved' => 'Payments retrieved.',

    // Participants
    'participant_created' => 'Participant created.',
    'participant_updated' => 'Participant updated.',
    'participant_deleted' => 'Participant deleted.',
    'participant_duplicate_member' => 'This member is already a participant on this item.',
    'participants_retrieved' => 'Participants retrieved.',

    // Settlements
    'settlement_created' => 'Settlement created.',
    'settlement_confirmed' => 'Settlement confirmed.',
    'settlement_cancelled' => 'Settlement cancelled.',
    'settlements_retrieved' => 'Settlements retrieved.',
    'settlement_retrieved' => 'Settlement retrieved.',
    'settlement_same_member' => 'A settlement must be between two different members.',
    'settlement_not_pending' => 'Only pending settlements can be confirmed.',
    'settlement_not_cancellable' => 'This settlement cannot be cancelled.',
    'settlement_exceeds_debt' => 'The amount exceeds the outstanding debt.',
    'inactive_member_in_settlement' => 'Both members must be active.',

    // Finance
    'overview_retrieved' => 'Overview retrieved.',
    'balances_retrieved' => 'Balances retrieved.',
    'member_balances_retrieved' => 'Member balances retrieved.',
    'debts_retrieved' => 'Debts retrieved.',
    'financial_profile_retrieved' => 'Profile retrieved.',
    'transactions_retrieved' => 'Transactions retrieved.',
    'member_debts_retrieved' => 'Debts retrieved.',

    // Reports
    'overview_report_retrieved' => 'Overview report retrieved.',
    'expenses_report_retrieved' => 'Expenses report retrieved.',
    'categories_report_retrieved' => 'Categories report retrieved.',
    'members_report_retrieved' => 'Members report retrieved.',
    'daily_report_retrieved' => 'Daily report retrieved.',
    'weekly_report_retrieved' => 'Weekly report retrieved.',
    'monthly_report_retrieved' => 'Monthly report retrieved.',

    // Activity logs
    'activity_logs_retrieved' => 'Activity logs retrieved.',
    'activity_log_retrieved' => 'Activity retrieved.',
    'activity_purchase_created' => 'Purchase ":title" was created.',
    'activity_purchase_updated' => 'Purchase ":title" was updated.',
    'activity_purchase_confirmed' => 'Purchase ":title" was confirmed.',
    'activity_purchase_cancelled' => 'Purchase ":title" was cancelled.',
    'activity_purchase_item_created' => 'Item ":name" was added to the purchase.',
    'activity_purchase_item_updated' => 'Item ":name" was updated.',
    'activity_purchase_item_deleted' => 'Item ":name" was deleted.',
    'activity_purchase_payment_created' => 'A contribution of :amount was recorded.',
    'activity_purchase_payment_updated' => 'A contribution of :amount was updated.',
    'activity_purchase_payment_deleted' => 'A contribution of :amount was deleted.',
    'activity_purchase_participant_created' => 'A participant was added to item ":name".',
    'activity_purchase_participant_updated' => 'A participant on item ":name" was updated.',
    'activity_purchase_participant_deleted' => 'A participant was removed from item ":name".',
    'activity_settlement_created' => 'A settlement of :amount was created.',
    'activity_settlement_confirmed' => 'A settlement of :amount was confirmed.',
    'activity_settlement_cancelled' => 'A settlement of :amount was cancelled.',
    'activity_member_created' => 'Member ":name" was created.',
    'activity_member_updated' => 'Member ":name" was updated.',
    'activity_member_deactivated' => 'Member ":name" was deactivated.',
    'activity_member_reactivated' => 'Member ":name" was reactivated.',
    'activity_category_created' => 'Category ":name" was created.',
    'activity_category_updated' => 'Category ":name" was updated.',
    'activity_category_status_changed' => 'Category ":name" status was changed.',

    // Generic
    'ok' => 'OK',
    'created' => 'Created',
    'deleted' => 'Deleted',
    'not_found' => 'Not found.',
    'forbidden' => 'This action is unauthorized.',
    'rate_limited' => 'Too many requests. Please try again shortly.',
    'server_error' => 'Server error.',
    'validation_failed' => 'The submitted data is invalid.',
    'method_not_allowed' => 'This request method is not supported for this route.',
    'unsupported_media_type' => 'The submitted content type is not supported.',
];
