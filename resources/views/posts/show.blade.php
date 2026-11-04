@extends('layouts.app')

@section('title', $post->title.' — TECHZONE')
@section('meta_description', $post->excerpt)

@section('content')
    <div class="container page">
        <nav class="breadcrumb">
            <a href="{{ route('home') }}">Trang chủ</a>
            <span>/</span>
            <span>Tư vấn</span>
        </nav>

        <article class="article">
            <h1>{{ $post->title }}</h1>
            <p class="meta">Đăng ngày {{ $post->published_at?->format('d/m/Y') }}</p>
            <div class="article-body">{!! $post->content !!}</div>
        </article>

        @if($related->isNotEmpty())
            <section class="section">
                <div class="section-head">
                    <h2>Bài viết khác</h2>
                </div>
                <div class="post-grid">
                    @foreach($related as $item)
                        <article class="post-card">
                            <a href="{{ route('post.show', $item) }}" class="post-cover">TECHZONE Blog</a>
                            <div class="post-body">
                                <h3><a href="{{ route('post.show', $item) }}">{{ $item->title }}</a></h3>
                                <p>{{ $item->excerpt }}</p>
                                <span class="date">{{ $item->published_at?->format('d/m/Y') }}</span>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
