<?php

declare(strict_types = 1);

return [
    'required'    => 'Preencha o campo :attribute.',
    'email'       => 'Informe um e-mail válido.',
    'string'      => 'O campo :attribute precisa ser um texto.',
    'confirmed'   => 'As senhas não são iguais.',
    'unique'      => 'Já existe um cadastro com este :attribute.',
    'distinct'    => 'Há itens repetidos em :attribute.',
    'date_format' => 'Informe um horário válido.',
    'exists'      => 'Este item não existe mais. Recarregue a página.',
    'boolean'     => 'Valor inválido.',
    'array'       => 'Valor inválido.',
    'integer'     => 'Valor inválido.',
    'enum'        => 'Valor inválido.',
    'in'          => 'Valor inválido.',
    'max'         => [
        'numeric' => 'O valor máximo é :max.',
        'string'  => 'O campo :attribute aceita até :max caracteres.',
        'array'   => 'São permitidos até :max itens.',
    ],
    'min' => [
        'numeric' => 'O valor mínimo é :min.',
        'string'  => 'O campo :attribute precisa ter pelo menos :min caracteres.',
    ],
    'attributes' => [
        'email'                 => 'e-mail',
        'password'              => 'senha',
        'name'                  => 'nome',
        'dishes.*.name'         => 'prato',
        'dishes.*.description'  => 'descrição',
        'amount'                => 'valor',
        'notes'                 => 'observações',
        'reason'                => 'motivo',
        'meals.*.slots.*.time'  => 'horário',
        'meals.*.slots.*.seats' => 'vagas',
        'meals.*.price'         => 'preço',
        'meals.*.deadline'      => 'prazo',
        'meals.*.late_fee'      => 'acréscimo',
    ],
];
