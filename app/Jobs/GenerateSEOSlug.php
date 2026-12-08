<?php

namespace App\Jobs;

use App\Models\Article;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

class GenerateSEOSlug implements ShouldQueue
{
    use Queueable;

    protected $article;

    /**
     * Create a new job instance.
     */
    public function __construct(Article $article)
    {
        $this->article = $article;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $baseSlug = Str::slug($this->article->title);
        \Log::info($baseSlug);
        $slug = $baseSlug;
        $counter = 1;

        while (Article::where('slug', $slug)->where('id', '!=', $this->article->id)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        $this->article->slug = $slug;
        $this->article->saveQuietly();
    }
}
