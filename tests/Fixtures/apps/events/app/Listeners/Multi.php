<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Events\OrderShipped;

class Multi
{
    public function handle(OrderPlaced|OrderShipped $event): void {}
}
