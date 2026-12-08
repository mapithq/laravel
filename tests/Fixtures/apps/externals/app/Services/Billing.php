<?php

namespace App\Services;

use Stripe\Refund;
use Stripe\StripeClient;
use Twilio\Rest\Client as Twilio;

class Billing
{
    public function __construct(private StripeClient $stripe, private StripeFactory $factory) {}

    public function charge(): void
    {
        $this->stripe->charges->create([]);
        Refund::create([]);
        $this->factory->make()->paymentIntents->create([]);
        \Stripe\Stripe::setApiKey('x');

        $twilio = new Twilio('sid', 'token');
        $twilio->messages->create('+10000000000', []);
    }
}
