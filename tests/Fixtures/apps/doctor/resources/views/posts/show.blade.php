<h1>{{ $post->title }}</h1>

<form method="POST" action="{{ route('posts.destroy', $post) }}">
    @method('DELETE')
    <button type="submit">Delete post</button>
</form>
