<?php

use AbdullahDheir\Mapit\Extractors\FormRequestExtractor;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Support\ProjectFiles;

it('describes the shop StoreOrderRequest', function () {
    $graph = new Graph;
    (new FormRequestExtractor)->extract(ProjectFiles::for(__DIR__.'/../../Fixtures/apps/shop'), $graph);
    $node = $graph->node('form_request:App\Http\Requests\StoreOrderRequest');

    expect("{$node?->file}:{$node?->line}")->toBe('app/Http/Requests/StoreOrderRequest.php:7')
        ->and($node->meta['fields'])->toBe(['shipping_address', 'items', 'items.*.product_id', 'items.*.quantity'])
        ->and($node->meta['rules']['items.*.product_id'])->toBe(['required', 'integer', 'exists:products,id'])
        ->and($node->meta['authorize'])->toBe(['result' => 'true']);
});
