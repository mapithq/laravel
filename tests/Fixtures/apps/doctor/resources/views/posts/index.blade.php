@foreach ($posts as $post)
    <a href="{{ route('posts.show', $post) }}">{{ $post->title }}</a>
@endforeach

<form method="POST" action="{{ route('posts.store') }}">
    @csrf
    <input name="title">
    <button type="submit">Publish</button>
</form>
