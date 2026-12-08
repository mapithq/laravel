<?php

namespace AbdullahDheir\Mapit\Externals;

/** The SDK classes Mapit knows to reach a service. Nothing outside this list is guessed. */
final class SdkRegistry
{
    private const LABELS = ['stripe' => 'Stripe', 'twilio' => 'Twilio', 'aws-s3' => 'AWS S3'];

    private const GUZZLE = ['guzzlehttp\client', 'guzzlehttp\clientinterface', 'psr\http\client\clientinterface'];

    private const STRIPE_REQUESTS = ['create', 'retrieve', 'update', 'all', 'search', 'delete'];

    /** Client methods that only build a value locally. */
    private const LOCAL = ['createpresignedrequest', 'getobjecturl', 'getcommand'];

    public static function label(string $service): string
    {
        return self::LABELS[$service] ?? $service;
    }

    /** The service a client object of this class talks to. */
    public static function client(string $class): ?string
    {
        if (strcasecmp($class, 'Stripe\StripeClient') === 0) {
            return 'stripe';
        }
        if (strcasecmp($class, 'Twilio\Rest\Client') === 0) {
            return 'twilio';
        }

        return preg_match('/^Aws\\\\(\w+)\\\\\w+Client(Interface)?$/i', $class, $m) ? 'aws-'.strtolower($m[1]) : null;
    }

    /** The service a static call reaches, such as `Stripe\Refund::create()`. */
    public static function staticCall(string $class, string $method): ?string
    {
        return str_starts_with($class, 'Stripe\\') && in_array(strtolower($method), self::STRIPE_REQUESTS, true) ? 'stripe' : null;
    }

    public static function isLocal(string $method): bool
    {
        return in_array(strtolower($method), self::LOCAL, true);
    }

    public static function isGuzzle(string $class): bool
    {
        return in_array(strtolower($class), self::GUZZLE, true);
    }
}
