<?php

namespace App\Http\Controllers;

class OrderController
{
    public function index()
    {
        return shopView('orders.index', ['title' => 'Orders']);
    }

    public function show()
    {
        return shopView('orders.show');
    }

    public function update()
    {
        return redirect()->route('panel.orders.index');
    }

    public function row()
    {
        return response()->json(['html' => shopView('orders.row')->render()]);
    }

    public function bare()
    {
        return shopBareView('panel.orders.bare');
    }

    public function configured()
    {
        return shopConfigView('orders.config');
    }

    public function guarded()
    {
        return shopGuardView('orders.guard');
    }

    public function dynamic($type)
    {
        $name = 'orders.'.$type;
        shopView($name);
        shopView("orders.{$type}");
        shopView('orders/'.$type);

        return shopView('orders.dynamic');
    }

    public function decoys()
    {
        shopViewIf('orders.decoy');
        shopUpperView('orders.decoy');
        shopMissing('orders.decoy');

        return view('panel.orders.decoys');
    }

    public function pair($left)
    {
        if ($left) {
            return shopView('orders.left');
        }

        return shopView('orders.right');
    }

    public function legacy()
    {
        return view('panel.orders.legacy');
    }
}
