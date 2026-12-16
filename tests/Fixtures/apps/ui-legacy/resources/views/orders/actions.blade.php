<form id="reject-form" method="POST" action="{{ route('orders.approve', $order) }}">
    @csrf
    <button type="button" id="preview-order">Preview</button>
    <button type="button">Recalculate</button>
    <button type="reset">Reset</button>
</form>

<button type="submit" form="reject-form">Reject</button>
<button type="button" id="print-order">Print</button>
<button type="button" id="row-{{ $order->id }}">Highlight</button>
<button type="button" data-toggle="modal" data-target="#helpModal">Help</button>
<button type="button" data-bs-toggle="collapse" data-bs-target="#filters" data-state="closed">Filters</button>
<button type="button" title="More"><i class="icon-more"></i></button>
<button type="button" aria-label="Pin"><i class="icon-pin"></i></button>
<button type="button"><i class="icon-empty"></i></button>
<button type="button" data-dismiss="modal">Dismiss</button>
<button type="button" wire:key="x">Wired</button>
<button type="button" formaction="/elsewhere">Elsewhere</button>
<button {{ $attributes->merge(['type' => 'button']) }}>From caller</button>
<a href="{{ route('orders.show', $order) }}"><button type="button">Open order</button></a>
