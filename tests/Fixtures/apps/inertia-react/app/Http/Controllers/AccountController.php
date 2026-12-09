<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class AccountController
{
    public function edit(): Response
    {
        return Inertia::render('Account/Edit');
    }

    public function update()
    {
        return redirect()->route('account.edit');
    }
}
