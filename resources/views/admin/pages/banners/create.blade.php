@extends('admin.layouts.dashboard')
@section('title', __('admin.topic.create'))
@once
    @push('styles')
        <link href="{{asset('admin/assets/plugins/select2/select2.min.css')}}" rel="stylesheet" type="text/css" />
        <link href="{{asset('admin/assets/plugins/dropify/css/dropify.min.css')}}" rel="stylesheet" type="text/css" />
    @endpush
@endonce
@section('content')
    <div class="container-fluid">
        <form action="{{ route('admin.banner.store') }}" method="post" enctype="multipart/form-data">
            @csrf
            <div class="row">
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="mt-0 header-title">{{__('admin.banners.create')}}</h4>
                            <div class="form-group">
                                <label>{{__('admin.banners.title')}}</label>
                                <input type="text" class="form-control" name="title"
                                    placeholder="{{__('admin.banners.enter_title')}}" value="{{ old('title') }}">
                                @error('title')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.banners.sort')}}</label>
                                <input min="0" type="number" step="1" class="form-control" name="sort"
                                    placeholder="{{__('admin.banners.enter_sort')}}" value="{{ old('sort') }}">
                                @error('sort')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.banners.image')}}</label>
                                <input type="file" id="input-file-now" name="image" class="dropify" data-height="120"
                                    data-width="120" />
                                @error('image')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{__('admin.banners.status')}}</label>
                                    <div class="d-flex gap-2 align-items-center">
                                        @foreach ($bannerStatus as $item)
                                            <div class="col-lg-6 radio radio-primary">
                                                <input type="radio" name="status" id="banner-status-{{ $item->value }}"
                                                    value="{{ $item->value }}">
                                                <label for="banner-status-{{ $item->value }}">
                                                    {{__('admin.banners.' . $item->value)}}
                                                </label>
                                            </div>
                                        @endforeach
                                        {{-- <div class="col-lg-6 radio radio-primary">
                                            <input type="radio" name="status" id="inactive" value="0">
                                            <label for="inactive">
                                                {{__('admin.banners.inactive')}}
                                            </label>
                                        </div>
                                        <div class="col-lg-6 radio radio-primary">
                                            <input type="radio" name="status" id="active" value="1">
                                            <label for="active">
                                                {{__('admin.banners.active')}}
                                            </label>
                                        </div> --}}
                                    </div>
                                    @error('status')
                                        <p class="text-danger">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.banners.link')}}</label>
                                <input type="text" class="form-control" name="link"
                                    placeholder="{{__('admin.banners.enter_link')}}" value="{{ old('link') }}">
                                @error('link')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.banners.position')}}</label>
                                <select name="position" id="" class="form-control">
                                    @foreach ($positions as $item)
                                        <option value="{{ $item->value }}">{{ $item->getLabel() }}</option>
                                    @endforeach
                                </select>
                                @error('position')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>{{__('admin.banners.start_date')}}</label>
                                        <input type="date" class="form-control" name="start_date"
                                            placeholder="{{__('admin.banners.enter_start_date')}}"
                                            value="{{ old('start_date') }}">
                                        @error('start_date')
                                            <p class="text-danger">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>{{__('admin.banners.end_date')}}</label>
                                        <input type="date" class="form-control" name="end_date"
                                            placeholder="{{__('admin.banners.enter_end_date')}}"
                                            value="{{ old('end_date') }}">
                                        @error('end_date')
                                            <p class="text-danger">{{ $message }}</p>
                                        @enderror
                                    </div>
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