<form method="POST" action="/orders/approve">
    @csrf
    <button type="submit" name="a9">@lang('orders.approve_for', ['name' => $order->customer])</button>
    <button type="submit" name="b1">{{ __('It\'s done') }}</button>
    <button type="submit" name="b2">{{ __("Say \"hi\"") }}</button>
    <button type="submit" name="b3">{!! __('orders.approve') !!}</button>
    <button type="submit" name="b4">{{ Lang::get('orders.approve') }}</button>
    <button type="submit" name="b5">@choice('orders.items', 3)</button>
    <button type="submit" name="b6">{{ trans_choice('orders.items', 1) }}</button>
    <button type="submit" name="b7">{{ trans_choice('orders.items', $count) }}</button>
    <button type="submit" name="b8">{{ __('Save') }}</button>
    <button type="submit" name="b9">{{ __('orders.nothing') }}</button>
    <button type="submit" name="c1">{{ __('Plain words') }}</button>
    <button type="submit" name="c2">{{ $order->isNew() ? __('orders.approve') : __('orders.add_note') }}</button>
    <button type="submit" name="c3">{{ $order->isNew() ? $first : $second }}</button>
    <button type="submit" name="c4" data-loading-text="<span class='spinner-border'></span> Processing...">{{ __('orders.approve') }}</button>
    <button type="submit" name="c5" data-label='<b class="x">Wait</b>' title="<i>Add</i> note">
        <i class="fa fa-check"></i>
        {{ __('orders.add_note') }}
    </button>
    <button type="submit" name="c6" title="{{ __('orders.cancel') }}"><i class="fa fa-times"></i></button>
    <button type="submit" name="c7">Delete {{ __('orders.cancel') }}</button>
    <button type="submit" name="c8">{{ __('orders.greet', ['name' => $order->customer, 'other' => 1]) }}</button>
    <button type="submit" name="c9">
        {{-- the label --}}
        {{ trans('orders.cancel') }}
    </button>
</form>

<a href="/orders" data-loading-text="<span class='spinner-border'></span> Processing..." data-x='<b class="y">'>{{ __('orders.approve') }}</a>
<a href="/orders/new" title="<i>New</i>"><i class="fa fa-plus"></i> @lang('orders.add_note', ['id' => 1])</a>
<a href="/c1">{{ __('Close') }}</a>
<a href="/c2">{{ __('approve') }}</a>
<a href="/c3">{!! __('orders.html') !!}</a>
<a href="/c4">{{ __('orders.html') }}</a>
<a href="/c5">@lang('orders.html')</a>
<a href="/c6">@@lang('orders.approve')</a>
<a href="/c7">@{!! __('orders.approve') !!}</a>
