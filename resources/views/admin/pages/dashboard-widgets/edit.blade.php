@extends('admin.layouts.dashboard')
@section('title', __('admin.dashboard_widgets.edit'))
@once
    @push('styles')
        <link href="{{asset('admin/assets/plugins/select2/select2.min.css')}}" rel="stylesheet" type="text/css" />
        <link href="{{asset('admin/assets/plugins/dropify/css/dropify.min.css')}}" rel="stylesheet" type="text/css" />
    @endpush
@endonce
@section('content')
    <div class="container-fluid">
        <form action="{{ route('admin.dashboard-widgets.update', $widget->id) }}" method="post">
            @csrf
            @method('PUT')
            <div class="row">
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="mt-0 header-title">{{__('admin.dashboard_widgets.edit')}}</h4>
                            <div class="form-group">
                                <label>{{__('admin.dashboard_widgets.title')}}</label>
                                <input type="text" class="form-control" name="title"
                                    placeholder="{{__('admin.dashboard_widgets.enter_title')}}" value="{{ old('title') ?? $widget->title }}">
                                @error('title')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.dashboard_widgets.key')}}</label>
                                <input type="text" class="form-control" name="key"
                                    placeholder="{{__('admin.user.enter_your_file')}}" value="{{ old('key') ?? $widget->key }}">
                                @error('key')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.dashboard_widgets.description')}}</label>
                                <textarea id="elm1" name="description">
                                    {{ old('description')?? $widget->description }}
                                </textarea>
                                @error('description')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.dashboard_widgets.sort')}}</label>
                                <input type="number" class="form-control" name="sort_order"
                                    placeholder="{{__('admin.dashboard_widgets.enter_sort')}}" value="{{ old('sort') ?? $widget->sort_order }}">
                                @error('sort_order')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{__('admin.dashboard_widgets.status')}}</label>
                                    <div class="d-flex gap-2">
                                        <div class="col-lg-6 radio radio-primary">
                                            <input type="radio" name="is_active" id="in-active" value="0" {{ old('is_active') ?? $widget->is_active == 0 ? 'checked' : ''}}>
                                            <label for="in-active">
                                                {{__('admin.dashboard_widgets.inactive')}}
                                            </label>
                                        </div>
                                        <div class="col-lg-6 radio radio-primary">
                                            <input type="radio" name="is_active" id="active" value="1" {{ old('is_active')?? $widget->is_active == 1? 'checked' : ''}}>
                                            <label for="active">
                                                {{__('admin.dashboard_widgets.active')}}
                                            </label>
                                        </div>
                                    </div>
                                    @error('is_active')
                                        <p class="text-danger">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <x-button type="submit" />
        </form>

    </div>

    <footer class="footer text-center text-sm-left">
        &copy; 2019 Metrica <span class="text-muted d-none d-sm-inline-block float-right">Crafted with <i
                class="mdi mdi-heart text-danger"></i> by Mannatthemes</span>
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


        <script>
            $(".roles-select2").select2({
                width: '100%',
                allowClear: true
            });
            $(".permissions-select2").select2({
                width: '100%'
            });

            $('.roles-select2').on('change', function () {
                var role_id = $(this).val();
                var url = "{{ route('admin.ajax.role_permissions', ':role_id') }}";
                url = url.replace(':role_id', role_id);
                console.log(url)
                $.ajax({
                    url: url,
                    type: 'GET',
                    dataType: 'json',
                    data: {
                        role_id: role_id,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function (response) {
                        console.log(response);
                        $('.permissions-select2').val(response.permissions).trigger('change');
                    }
                });
            })
        </script>
    @endpush
@endonce