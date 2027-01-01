<?php

dataset('postValidationData', [
    'missing title' => [
        ['body' => 'Csak szöveg'],
        'title',
    ],
    'missing body' => [
        ['title' => 'Csak cím'],
        'body',
    ],
]);
