@extends('admin.layouts.dashboard')
@section('title', __('admin.permission.create'))
@section('content')
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('admin.permission.update', $permission->id) }}" method="post">
                        @csrf
                        @method('PUT')
                        <div class="form-group">
                            <label>{{__('admin.permission.name')}}</label>
                            <input type="text" class="form-control" name="name"
                                placeholder="{{__('admin.user.enter_your_name_permission')}}"
                                value="{{ $permission->name ?? old('name') }}">
                            @error('name')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label>{{__('admin.permission.role')}}</label>
                            <select name="role" id="role" class="form-control">
                                <option value="">Select Role</option>
                                @if ($roles->count() > 0)
                                    @foreach($roles as $role)
                                        <option value="{{$role->id }}" {{ $role->id == $permission?->role?->id ? 'selected' : ''}}>{{ $role->name }}</option>
                                    @endforeach
                                @endif
                            </select>
                            @error('role')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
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

@push('styles')

@endpush