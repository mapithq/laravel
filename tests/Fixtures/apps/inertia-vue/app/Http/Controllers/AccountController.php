<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class AccountController
{
    public function edit()
    {
        return inertia('Account/Edit', ['mustVerify' => true]);
    }

    public function update()
    {
        return redirect()->route('account.edit');
    }

    public function billing()
    {
        return inertia()->render('Account/Billing');
    }

    public function export()
    {
        return Inertia::location(route('orders.index'));
    }

    public function tab(Request $request)
    {
        return Inertia::render('Account/'.$request->query('tab'));
    }
}
