<div>
    <button wire:click="addNote">{{ __('orders.add_note') }}</button>
    <form wire:submit="save">
        <button type="submit">Save note</button>
    </form>
    <button wire:click="$toggle('open')">Show all</button>
    <button wire:click="archive">Archive</button>
</div>
