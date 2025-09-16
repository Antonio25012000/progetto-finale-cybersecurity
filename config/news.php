<?php

return [
    'sources' => [
        'newsapi' => 'https://newsapi.org/v2/top-headlines?country=it&apiKey=' . env('NEWSAPI_API_KEY'),
        'internal_finance' => 'http://internal.finance:8001/user-data.php',
    ],
];