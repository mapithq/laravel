<?php

namespace App\Http\Controllers;

use App\Events\PostPublished;
use App\Http\Requests\PostRequest;
use App\Jobs\ReindexJob;
use App\Models\Post;
use App\Services\Alpha;
use App\Services\Ping;
use App\Services\Publisher;
use App\Services\Slugger;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;

class PostController
{
    private Alpha $alpha;

    private $untyped;

    public function __construct(private readonly Publisher $publisher, Alpha $alpha)
    {
        $this->alpha = $alpha;
    }

    public function index()
    {
        Post::popular()->get();
        Post::mystery();
        $this->alpha->run();
        $this->untyped->run();

        return View::make('posts.index');
    }

    public function store(PostRequest $request)
    {
        $post = new Post($request->validated());
        $post->save();
        $slug = Slugger::make($post->title);
        $this->publisher->publish($post);
        $this->notify();

        return to_route('posts.index');
    }

    public function update(PostRequest $request, Post $post)
    {
        $this->authorize('update', $post);
        Post::where('id', $post->id)->update(['title' => 'x']);
        $post->comments()->create([]);
        (new Ping)->send();
        app(Ping::class)->send();

        return redirect()->route('posts.missing');
    }

    public function destroy(Post $post)
    {
        Gate::authorize('delete', $post);
        Post::findOrFail($post->id)->delete();
        dispatch(new ReindexJob);
        Event::dispatch(new PostPublished);

        return redirect()->route('posts.index');
    }

    public function dynamic(string $name, $thing)
    {
        $thing->save();
        redirect()->route($name);

        return view('posts.'.$name);
    }

    private function notify(): void
    {
        PostPublished::dispatch();
    }

    public function archive(Post $post, \App\Services\Archiver $archiver)
    {
        $archiver($post);
    }

    public function activate(\App\Access\ReportRules $rules)
    {
        $rules->view();
        app(\App\Actions\Fees\ActivateFeePolicy::class)->handle();
    }
}
