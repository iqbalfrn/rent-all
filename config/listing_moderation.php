<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Listing Suspension Reason Categories
    |--------------------------------------------------------------------------
    |
    | Centralized allowlist of reason categories an administrator may select
    | when suspending a listing. Keys are the stored identifiers; values are
    | the human-readable labels shown in the moderation form.
    |
    */

    'reason_categories' => [
        'prohibited_item' => 'Prohibited item',
        'misleading_information' => 'Misleading information',
        'inappropriate_content' => 'Inappropriate content',
        'invalid_listing' => 'Invalid listing',
        'policy_violation' => 'Policy violation',
        'other' => 'Other',
    ],

    /*
    |--------------------------------------------------------------------------
    | Suspension Reason Details
    |--------------------------------------------------------------------------
    |
    | Optional free-text explanation accompanying a suspension. The maximum
    | length is enforced server-side by SuspendListingRequest.
    |
    */

    'reason_details_max' => 1000,

    /*
    |--------------------------------------------------------------------------
    | Suspendable Listing Statuses
    |--------------------------------------------------------------------------
    |
    | Only listings in these states may be suspended. Archived and already
    | suspended listings are rejected. Restoration always returns a listing
    | to the status stored in suspended_from_status, never a browser value.
    |
    */

    'suspendable_statuses' => ['published', 'unavailable'],

];
