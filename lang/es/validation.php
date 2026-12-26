<?php

declare(strict_types = 1);

return [
    'required'    => 'Complete el campo :attribute.',
    'email'       => 'Ingrese un correo electrónico válido.',
    'string'      => 'El campo :attribute debe ser un texto.',
    'confirmed'   => 'Las contraseñas no coinciden.',
    'unique'      => 'Ya existe un registro con este :attribute.',
    'distinct'    => 'Hay elementos repetidos en :attribute.',
    'date_format' => 'Ingrese un horario válido.',
    'exists'      => 'Este elemento ya no existe. Recargue la página.',
    'boolean'     => 'Valor inválido.',
    'array'       => 'Valor inválido.',
    'integer'     => 'Valor inválido.',
    'enum'        => 'Valor inválido.',
    'in'          => 'Valor inválido.',
    'max'         => [
        'numeric' => 'El valor máximo es :max.',
        'string'  => 'El campo :attribute acepta hasta :max caracteres.',
        'array'   => 'Se permiten hasta :max elementos.',
    ],
    'min' => [
        'numeric' => 'El valor mínimo es :min.',
        'string'  => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'attributes' => [
        'email'                 => 'correo electrónico',
        'password'              => 'contraseña',
        'name'                  => 'nombre',
        'dishes.*.name'         => 'plato',
        'dishes.*.description'  => 'descripción',
        'amount'                => 'monto',
        'notes'                 => 'observaciones',
        'reason'                => 'motivo',
        'meals.*.slots.*.time'  => 'horario',
        'meals.*.slots.*.seats' => 'lugares',
        'meals.*.price'         => 'precio',
        'meals.*.deadline'      => 'plazo',
        'meals.*.late_fee'      => 'recargo',
    ],
];
