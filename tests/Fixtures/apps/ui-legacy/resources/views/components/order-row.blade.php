<tr>
    <td>{{ $name }}</td>
    <td><a href="{{ route('orders.show', $id ?? 1) }}">Open</a></td>
    <td><button type="button" id="copy-row">Copy row</button></td>
</tr>
