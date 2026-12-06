<?php

arch('it will not use debugging functions')
    ->expect(['dd', 'dump', 'ray'])
    ->each->not->toBeUsed();

arch('it never touches the database (static analysis only)')
    ->expect('AbdullahDheir\Mapit')
    ->not->toUse(['Illuminate\Support\Facades\DB', 'Illuminate\Database']);

arch('extractors implement the Extractor contract')
    ->expect('AbdullahDheir\Mapit\Extractors')
    ->classes()
    ->toImplement('AbdullahDheir\Mapit\Extractors\Extractor');

arch('the Extractor contract is an interface')
    ->expect('AbdullahDheir\Mapit\Extractors\Extractor')
    ->toBeInterface();

arch('detection and file discovery stay independent of the Laravel app')
    ->expect(['AbdullahDheir\Mapit\Detect', 'AbdullahDheir\Mapit\Support'])
    ->not->toUse(['Illuminate\Support\Facades', 'Illuminate\Contracts']);
