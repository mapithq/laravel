<a href="{{ shopRoute('orders.show', $order) }}">Show</a>
<form method="POST" action="{{ shopRoute('orders.update', $order) }}">
    @csrf
    <button type="submit">Save</button>
</form>
<a href="{{ shopRoute('panel.orders.row', $order) }}">Prefixed</a>
<a href="{{ shopSpacedRoute('panel.orders.row', $order) }}">Spaced and prefixed</a>
<a href="{{ shopSpacedRoute('orders.bare', $order) }}">Spaced</a>
<a href="{{ shopRoute($name) }}">Variable name</a>
<a href="{{ shopRouteIf('orders.show', true) }}">Decoy</a>
<a href="{{ shopPlainRoute('orders.config', $order) }}">Plain</a>
<a href="{{ $order->open ? shopRoute('orders.guard', $order) : shopRoute('orders.index') }}">Either</a>
<a href="{{ shopRoute('orders.missing') }}">Missing</a>
<a href="{{ route('panel.orders.index') }}">Direct</a>
<a href="{{ shopUserRoute('orders.show', $order) }}">User prefix</a>
<a href="{{ shopRoute() }}">No name</a>
<a href="{{ shopPlainRoute('orders.absent') }}">Unguarded and missing</a>
<a href="{{ shopPlainRoute('orders.shared') }}">Shared by a wrapper</a>
<a href="{{ route('panel.orders.shared') }}">Shared by route()</a>
<a href="{{ route('panel.orders.mixed') }}">Literal first</a>
<a href="{{ shopPlainRoute('orders.mixed') }}">Wrapper after it</a>
