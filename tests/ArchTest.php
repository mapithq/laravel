<?php

arch('it will not use debugging functions')
    ->expect(['dd', 'dump', 'ray'])
    ->each->not->toBeUsed();

arch('it never touches the database (static analysis only)')
    ->expect('AbdullahDheir\Mapit')
    ->not->toUse(['Illuminate\Support\Facades\DB', 'Illuminate\Database']);
