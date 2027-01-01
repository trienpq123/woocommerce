@extends('users.index')
@section('title', 'Engineering Notes')
@section('content')
  <main class="storefront-main container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold mb-6">{{ config('app.portfolio_demo') ? 'Engineering Notes' : 'Tin tức' }}</h1>
    <nav class="flex flex-wrap gap-3 mb-8" aria-label="Topics">
      @foreach ($topics as $topic)
        <a href="{{ route('blog.topic', $topic->slug) }}" class="brand-button-secondary">{{ $topic->title }}</a>
      @endforeach
    </nav>
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
      <x-users.blog-item :articles="$articles" />
    </div>
    <div class="mt-6">{{ $articles->links() }}</div>
  </main>
@endsection
