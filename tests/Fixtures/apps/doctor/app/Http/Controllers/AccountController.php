<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function edit()
    {
        return view('account.edit');
    }

    public function update(Request $request)
    {
        return redirect()->route('account.edit');
    }

    public function destroy(Request $request)
    {
        return redirect()->route('home');
    }
}
