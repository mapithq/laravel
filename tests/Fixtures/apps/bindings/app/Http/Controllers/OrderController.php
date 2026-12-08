<?php

namespace App\Http\Controllers;

use App\Contracts\Auditor;
use App\Contracts\Clock;
use App\Contracts\Exporter;
use App\Contracts\Mailer;
use App\Contracts\Notifier;
use App\Contracts\Searcher;
use App\Contracts\Sms;
use App\Services\Registry;

class OrderController
{
    public function __construct(private Mailer $mailer, private Registry $registry) {}

    public function store(Clock $clock, Searcher $searcher, Sms $sms, Auditor $auditor, Exporter $exporter, Notifier $notifier)
    {
        $this->mailer->send();
        $clock->now();
        $searcher->find();
        $sms->text();
        $auditor->record();
        $exporter->export();
        $notifier->ping();

        $this->registry->get('a')->charge();
        $gateway = $this->registry->get('b');
        $gateway->refund();
        $this->shipper()->ship();
    }

    private function shipper(): ?\App\Contracts\Shipper
    {
        return null;
    }
}
