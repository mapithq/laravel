<?php

arch('it will not use debugging functions')
    ->expect(['dd', 'dump', 'ray'])
    ->each->not->toBeUsed();

arch('it never touches the database (static analysis only)')
    ->expect('Mapit')
    ->not->toUse(['Illuminate\Support\Facades\DB', 'Illuminate\Database']);

arch('extractors implement the Extractor contract')
    ->expect('Mapit\Extractors')
    ->classes()
    ->toImplement('Mapit\Extractors\Extractor');

arch('the Extractor contract is an interface')
    ->expect('Mapit\Extractors\Extractor')
    ->toBeInterface();

arch('detection and file discovery stay independent of the Laravel app')
    ->expect(['Mapit\Detect', 'Mapit\Support'])
    ->not->toUse(['Illuminate\Support\Facades', 'Illuminate\Contracts']);
