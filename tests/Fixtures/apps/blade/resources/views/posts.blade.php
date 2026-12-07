@extends('layouts.main')

@section('content')
    @foreach ($posts as $post)
        <a href="{{ route('posts.show', $post) }}">Read</a>
        <a href="{{ route('posts.show', $post) }}">@lang('More')</a>
        @can('update', $post)
            <form action="{{ route('posts.destroy', $post) }}" method="POST">
                @csrf
                @method('DELETE')
                <button>Delete</button>
            </form>
        @endcan
    @endforeach

    @cannot('create', App\Models\Post::class)
        <a href="{{ route('upgrade') }}">Upgrade</a>
    @endcannot

    @canany(['update', 'delete'], \App\Models\Post::class)
        <a href="{{ route('posts.manage') }}">Manage</a>
    @endcanany

    @can('view-reports')
        <a href="{{ route('reports') }}">Reports</a>
    @endcan

    <form action="/posts/1" method="post">
        <input type="hidden" name="_method" value="put">
        <x-primary-button>Save</x-primary-button>
        <button type="button">Cancel</button>
    </form>

    <form action="{{ route('search') }}">
        <input name="q" placeholder="Search posts">
    </form>

    <form action="{{ route('subscribe') }}" method="post">
        <input type="submit" value="Subscribe">
    </form>

    <form wire:submit.prevent="save">
        <button type="submit">Store</button>
    </form>
    <button type="button" wire:click="like({{ $id }})">Like</button>

    <x-forms.input name="title" />
    <x-mail::message />
    @includeWhen($draft, 'partials.draft')
    @includeIf('partials.missing')
    @includeFirst(['partials.custom', 'partials.draft'])
    @each('partials.row', $posts, 'post')
    @include($dynamic)
@endsection
