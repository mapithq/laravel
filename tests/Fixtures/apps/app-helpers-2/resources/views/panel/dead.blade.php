<a href="{{ shopRoute('panel.orders.show', $order) }}">Approve</a>
<a href="{{ shopRouteRaw('panel.orders.show', $order) }}">Cancel</a>
<form method="POST" action="{{ shopRouteRaw('panel.orders.update', $order) }}">
    <button type="submit">Save</button>
</form>
<a href="{{ shopRoute('orders.show', $order) }}">Show</a>
<a href="{{ shopCleanRoute('panel.orders.show', $order) }}">Clean</a>
<a href="{{ shopRouteRaw('orders.index') }}">Index</a>
