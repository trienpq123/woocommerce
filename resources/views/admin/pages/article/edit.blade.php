@extends('admin.layouts.dashboard')
@section('title', __('admin.article.create'))
@once
    @push('styles')
        <link href="{{asset('admin/assets/plugins/select2/select2.min.css')}}" rel="stylesheet" type="text/css" />
        <link href="{{asset('admin/assets/plugins/dropify/css/dropify.min.css')}}" rel="stylesheet" type="text/css" />
        <link rel="stylesheet" href="{{asset('admin/assets/plugins/bootstrap-tags/bootstrap-tagsinput.css')}}">

    @endpush
@endonce
@section('content')
    <div class="container-fluid">
        <form action="{{ route('admin.article.update', $article->slug) }}" method="post" enctype="multipart/form-data">
            @csrf
            @method('put')
            <div class="row">
                <div class="col-lg-9">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="mt-0 header-title">{{__('admin.article.edit')}}</h4>
                            <div class="form-group">
                                <label>{{__('admin.article.title')}}</label>
                                <input type="text" class="form-control" id="title" name="title" placeholder="{{__('admin.user.enter_your_title')}}"
                                    value="{{ old('title') ?? $article->title }}">
                                @error('title')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.article.slug')}}</label>
                                <input type="text" class="form-control" id="slug" name="slug" placeholder="{{__('admin.article.enter_your_slug')}}"
                                    value="{{ old('slug') ?? $article->slug }}">
                                @error('slug')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.article.content')}}</label>
                                <textarea id="elm1" name="content">
                                    {{ old('content') ?? $article->content }}
                                </textarea>
                                @error('content')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <div class="card-body mt-2">
                            <h4 class="mt-0 header-title">SEO</h4>
                            <div class="form-group">
                                <label>{{__('admin.article.meta_title')}}</label>
                                <input type="text" class="form-control" name="meta_title" placeholder="{{__('admin.user.enter_your_meta_title')}}"
                                    value="{{ old('meta_title') ?? $article->meta_title }}">
                                @error('meta_title')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.article.meta_description')}}</label>
                                <input type="text" class="form-control" name="meta_description" placeholder="{{__('admin.user.enter_your_meta_description')}}"
                                    value="{{ old('meta_description') ?? $article->meta_description }}">
                                @error('meta_description')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.article.meta_keywords')}}</label>
                                <input type="text" class="form-control" name="meta_keywords" placeholder="{{__('admin.user.enter_your_meta_keywords')}}"
                                    value="{{ old('meta_keywords') ?? $article->meta_keywords }}">
                                @error('meta_keywords')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="form-group">
                                <label>{{__('admin.article.status')}}</label>
                                <div class="d-flex gap-2">
                                    @foreach ($articleStatus as $status)
                                        <div class="col-lg-6 radio radio-primary">
                                            <input type="radio" name="status" {{ old('status') ?? $article->status == $status->value ? 'checked' : ''}} id="radio-{{ $status->value }}" value={{ $status->value }}>
                                            <label for="radio-{{ $status->value }}">
                                                {{__('admin.article.' . $status->name)}}
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                                @error('status')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.article.topic')}}</label>
                                <select class="form-control" name="topic_id">
                                    <option>{{__('admin.article.topic.title')}}</option>
                                    @foreach ($topics as $topic)
                                        <option {{ old('topic_id') ?? $article->topic_id == $topic->id ? 'selected' : '' }} value="{{ $topic->id }}">{{ $topic->title }}</option>
                                    @endforeach
                                </select>
                                @error('topic_id')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.article.published_at')}}</label>
                                <input class="form-control" type="datetime-local" value="{{ old('published_at') ?? date('Y-m-d\TH:i', strtotime($article->published_at)) }}" id="published_at" name="published_at">
                                @error('published_at')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.article.category')}}</label>
                                <select class="form-control" name="category_id">
                                    <option>{{__('admin.article.category.title')}}</option>
                                    @foreach ($categories as $cate)
                                        <option {{ old('category_id') ?? $article->category_id == $cate->id ? 'selected' : '' }} value="{{ $cate->id }}">{{ $cate->name }}</option>
                                    @endforeach
                                </select>
                                @error('category_id')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.article.image')}}</label>
                                <input type="file" id="input-file-now" name="image" class="dropify" data-default-file="{{ $article->image ?? '' }}" />
                                @error('image')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label for="tags">{{__('admin.article.tags')}}</label>
                                <input type="text" class="form-control" name="tags" id="tags" data-role="taginput" placeholder="{{__('admin.article.enter_your_tags')}}"
                                    value="{{ old('tags') ?? $tags }}"
                                    name="tags">
                                @error('tags')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <x-button type="submit" />
        </form>

    </div>

    <footer class="footer text-center text-sm-left">
        &copy; 2019 Metrica <span class="text-muted d-none d-sm-inline-block float-right">Crafted with <i class="mdi mdi-heart text-danger"></i> by Mannatthemes</span>
    </footer>
@endsection

@once
    @push('scripts')
        <script src="{{asset('admin/assets/plugins/parsleyjs/parsley.min.js')}}"></script>
        <script src="{{asset('admin/assets/plugins/select2/select2.min.js')}}"></script>
        <script src="{{asset('admin/assets/plugins/tinymce/tinymce.min.js')}}"></script>
        <script src="{{asset('admin/assets/pages/jquery.form-editor.init.js')}}"></script>
        <script src="{{asset('admin/assets/plugins/dropify/js/dropify.min.js')}}"></script>
        <script src="{{asset('admin/assets/pages/jquery.form-upload.init.js')}}"></script>
        <script src="{{asset('admin/assets/plugins/bootstrap-tags/bootstrap-tagsinput.js')}}"></script>


        <script>
            // generate slug belong title
            const titleInput = $('#title');
            const slugInput = $('#slug');
            titleInput.on('input', function () {
                var slug = slugify(titleInput.val());
                slugInput.val(slug);
            });
            $(document).ready(function () {
                // bootstrap inputs tags
            $('#tags').tagsinput({
                tagClass: 'badge bg-primary',
                trimValue: true,
                confirmKeys: [13, 44, 9], // Enter, comma and tab key codes
                placement: 'bottom',
                width: '100%'
            });
        });

        </script>
    @endpush
@endonce
