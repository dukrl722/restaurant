<?php

declare(strict_types = 1);

return [
    'required'    => 'The :attribute field is required.',
    'email'       => 'Enter a valid email.',
    'string'      => 'The :attribute field must be text.',
    'confirmed'   => 'The passwords do not match.',
    'unique'      => 'There is already a record with this :attribute.',
    'distinct'    => 'There are repeated items in :attribute.',
    'date_format' => 'Enter a valid time.',
    'exists'      => 'This item no longer exists. Reload the page.',
    'boolean'     => 'Invalid value.',
    'array'       => 'Invalid value.',
    'integer'     => 'Invalid value.',
    'enum'        => 'Invalid value.',
    'in'          => 'Invalid value.',
    'max'         => [
        'numeric' => 'The maximum value is :max.',
        'string'  => 'The :attribute field accepts up to :max characters.',
        'array'   => 'Up to :max items are allowed.',
    ],
    'min' => [
        'numeric' => 'The minimum value is :min.',
        'string'  => 'The :attribute field must have at least :min characters.',
    ],
    'attributes' => [
        'email'                 => 'email',
        'password'              => 'password',
        'name'                  => 'name',
        'dishes.*.name'         => 'dish',
        'dishes.*.description'  => 'description',
        'amount'                => 'amount',
        'notes'                 => 'notes',
        'reason'                => 'reason',
        'meals.*.slots.*.time'  => 'time',
        'meals.*.slots.*.seats' => 'seats',
        'meals.*.price'         => 'price',
        'meals.*.deadline'      => 'deadline',
        'meals.*.late_fee'      => 'late fee',
    ],
];
