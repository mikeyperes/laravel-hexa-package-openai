<?php

return [
    'version' => '2.3.0',

    // Models offered until the list is read from OpenAI, with their price per million tokens.
    'models' => [
        ['id' => 'gpt-4o-mini',    'name' => 'GPT-4o Mini',    'type' => 'api', 'price_input' => 0.15, 'price_output' => 0.60],
        ['id' => 'gpt-4o',         'name' => 'GPT-4o',         'type' => 'api', 'price_input' => 2.5,  'price_output' => 10.0],
        ['id' => 'gpt-4-turbo',    'name' => 'GPT-4 Turbo',    'type' => 'api', 'price_input' => 10.0, 'price_output' => 30.0],
        ['id' => 'gpt-4',          'name' => 'GPT-4',          'type' => 'api', 'price_input' => 30.0, 'price_output' => 60.0],
        ['id' => 'gpt-3.5-turbo',  'name' => 'GPT-3.5 Turbo',  'type' => 'api', 'price_input' => 0.5,  'price_output' => 1.5],
    ],

    // Models to use when none is chosen, best first. One that is not in the list of models is skipped.
    'preferred_models' => [
        'gpt-5',
        'gpt-5-mini',
        'gpt-4o-mini',
        'gpt-4o',
        'gpt-4-turbo',
        'gpt-4',
        'gpt-3.5-turbo',
    ],

    /*
    |--------------------------------------------------------------------------
    | Page Visibility
    |--------------------------------------------------------------------------
    */
    'pages' => [
        'settings' => [
            'label'       => 'OpenAI Settings',
            'description' => 'The OpenAI key for chat, text vectors and recordings, and the list of models.',
            'default'     => true,
        ],
    ],
];
