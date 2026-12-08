@extends('admin.layouts.dashboard')
@section('title', __('admin.user.edit'))
@once
    @push('styles')
        <link href="{{asset('admin/assets/plugins/select2/select2.min.css')}}" rel="stylesheet" type="text/css" />
    @endpush
@endonce
@section('content')
    <div class="container-fluid">
        <form action="{{ route('admin.user.update', $user->id) }}" method="post">
            @csrf\
            @method('put')
            <div class="row">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="mt-0 header-title">{{__('admin.user.edit')}}</h4>
                            <div class="form-group">
                                <div class="row">
                                    <div class="col-lg-6">
                                        <label>{{__('admin.user.first_name')}}</label>
                                        <input type="text" class="form-control" name="first_name" placeholder="{{__('admin.user.enter_your_first_name')}}" value="{{ old('first_name') ?? $user->first_name }}">
                                        @error('first_name')
                                            <p class="text-danger">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="col-lg-6">
                                        <label>{{__('admin.user.last_name')}}</label>
                                        <input type="text" class="form-control" name="last_name" placeholder="{{__('admin.user.enter_your_last_name')}}" value="{{ old('last_name') ?? $user->last_name }}">
                                        @error('last_name')
                                            <p class="text-danger">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.user.email')}}</label>
                                <input type="email" class="form-control" name="email" placeholder="{{__('admin.user.enter_your_email')}}" value="{{ old('email') ?? $user->email }}">
                                @error('email')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.user.phone')}}</label>
                                <input type="text" class="form-control" name="phone" placeholder="{{__('admin.user.enter_your_phone_number')}}" value="{{ old('phone') ?? $user->phone }}">
                                @error('phone')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.user.password')}}</label>
                                <input type="password" class="form-control" name="password" placeholder="{{__('admin.user.enter_your_password')}}">
                                @error('password')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.user.role')}}</label>
                                <select class="form-control" name="role">
                                    <option>{{__('admin.user.select_role')}}</option>
                                    @foreach ($rolesEnum as $role)
                                        <option value="{{$role->value}}" {{ old('role') ?? $user->role == $role->value ? 'selected' : ''}}>{{$role->name}}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-body">
                            {{-- title card --}}
                            <h4 class="mt-0 header-title">{{__('admin.user.create')}}</h4>
                            <div class="form-group">
                                <label for="roles">{{__('admin.user.permission.position.title')}}</label>
                                <select class="select2 roles-select2 form-control select2-multiple" id="roles" multiple="multiple" data-placeholder="{{__('admin.user.select_roles')}}" name="roles[]">
                                    @foreach($roles as $role)
                                        <option value="{{$role->id}}" {{ in_array($role->id, old('roles') ?? $user->roles->pluck('id')->toArray())  ? 'selected' : ''}} >{{$role->name}}</option>
                                    @endforeach
                                </select>
                                @error('roles')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label for="permissions">{{__('admin.user.permission.permission.title')}}</label>
                                <select class="select2 permissions-select2 form-control select2-multiple" id="permissions" multiple="multiple" data-placeholder="{{__('admin.user.select_permissions')}}" name="permissions[]">
                                    @foreach($permissions as $permission)
                                        <option value="{{$permission->id}}" {{ in_array($permission->id, old('permissions') ?? $user->permissions->pluck('id')->toArray()) ? 'selected' : ''}}>{{$permission->name}}</option>
                                    @endforeach
                                </select>
                                @error('permissions')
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
        <script>
            $(".roles-select2").select2({
                width: '100%',
                allowClear: true
            });
            $(".permissions-select2").select2({
                width: '100%'
            });

            $('.roles-select2').on('change', function(){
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
                    success: function(response){
                        console.log(response);
                        $('.permissions-select2').val(response.permissions).trigger('change');
                    }
                });
            })
        </script>
    @endpush
@endonce
