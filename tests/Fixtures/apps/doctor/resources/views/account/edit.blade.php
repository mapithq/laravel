<form method="POST" action="{{ route('account.update') }}">
    <input type="hidden" name="_token" value="{{ csrf_token() }}">
    @method('PUT')
    <button type="submit">Save</button>
</form>

<form method="POST" action="{{ route('account.destroy') }}">
    {{ csrf_field() }}
    @method('DELETE')
    <button type="submit">Close account</button>
</form>
