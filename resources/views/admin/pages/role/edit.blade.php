@extends('admin.layouts.dashboard')
@section('title', __('admin.role.edit'))
@once
    @push('styles')
        <link href="{{asset('admin/assets/plugins/select2/select2.min.css')}}" rel="stylesheet" type="text/css" />
    @endpush
@endonce
@section('content')
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('admin.role.update', $role->id) }}" method="post">
                        @csrf
                        @method('put')
                        <div class="form-group">
                            <label>{{__('admin.role.name')}}</label>
                            <input type="text" class="form-control" name="name"
                                placeholder="{{__('admin.user.enter_your_name_role')}}" value="{{old('name') ?? $role->name}}">
                            @error('name')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group">
                            <div class="row">
                                <div class="col-md-12">
                                    <label class="mb-3">{{__('admin.role.permissions')}}</label>
                                    <select class="select2 mb-3 select2-multiple" style="width: 100%" multiple="multiple" data-placeholder="{{__('admin.role.select_permission')}}" name="permissions[]">
                                        <option value="">{{__('admin.role.select_permission')}}</option>
                                        @foreach($permissions as $key => $permission)
                                            <option value="{{$permission}}" {{ in_array($key, $role->permissions->pluck('id')->toArray()) ? 'selected' : ''}}>{{ $permission }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            @error('permissions')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                        <input type="hidden" name="guard_name" value="admin">
                        <div class="formd-group">
                            <x-button type="submit"/>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer text-center text-sm-left">
        &copy; 2019 Metrica <span class="text-muted d-none d-sm-inline-block float-right">Crafted with <i
                class="mdi mdi-heart text-danger"></i> by Mannatthemes</span>
    </footer>
@endsection

@push('scripts')
    <script src="{{asset('admin/assets/plugins/select2/select2.min.js')}}"></script>
    <script>
        $(".select2").select2({
            width: '100%'
        });
    </script>
@endpush