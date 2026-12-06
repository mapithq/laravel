<?php

it('registers the mapit:scan command', function () {
    $this->artisan('mapit:scan')->assertSuccessful();
});
