@extends('admin.layouts.dashboard')
@section('title', __('admin.users.title'))
@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <button type="button"
                        class="btn btn-gradient-primary px-4 btn-rounded float-right mt-0 mb-3 waves-effect waves-light btn-attribute-create"
                        data-toggle="modal" data-target=".modal-attribute-create">
                        {{ __('admin.attribute.create') }}
                    </button>
                    <h4 class="header-title mt-0">{{ __('admin.users.index.title') }}</h4>

                    <!-- Search Filter -->
                    <x-search-filter placeholder="{{ __('admin.search_attributes') }}"
                        value="{{ request()->input('s', '') }}" />

                    <x-table :rows="$attributes" :columns="$columns" />
                </div>
            </div>
        </div>
    </div>
    <!-- create modal attribute -->
    <div class="modal fade modal-attribute-create" tabindex="-1" role="dialog" aria-hidden="true">
        <form action="{{ route('admin.attribute.store') }}" method="POST" id="form-attribute-create">
            @csrf
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title mt-0" id="myModalLabel">{{ __('admin.attribute.create') }}</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="name">{{ __('admin.attribute.name') }}</label>
                            <input type="text" class="form-control" id="name" name="name">
                        </div>
                        <div class="form-group">
                            <label for="slug">{{ __('admin.attribute.slug') }}</label>
                            <input type="text" class="form-control" id="slug" name="slug">
                        </div>
                        <div class="form-group">
                            <label for="status">{{ __('admin.attribute.status') }}</label>
                            <select name="status" id="status" class="form-control">
                                @foreach($attributeStatus as $status)
                                    <option value="{{ $status->value }}">{{ $status->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary waves-effect"
                            data-dismiss="modal">{{ __('admin.attribute.button.close') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('admin.attribute.button.save') }}</button>
                    </div>
                </div><!-- /.modal-content -->
            </div><!-- /.modal-dialog -->
        </form>
    </div><!-- /.modal -->
    <!-- update modal attribute -->
    <div class="modal fade modal-update-open" tabindex="-1" role="dialog" aria-hidden="true">
        <form action="" method="POST" id="form-attribute-update">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title mt-0" id="myModalLabel">{{ __('admin.attribute.update') }}</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="name">{{ __('admin.attribute.name') }}</label>
                            <input type="text" class="form-control" id="name" name="name">
                        </div>
                        <div class="form-group">
                            <label for="slug">{{ __('admin.attribute.slug') }}</label>
                            <input type="text" class="form-control" id="slug" name="slug">
                        </div>
                        <div class="form-group">
                            <label for="status">{{ __('admin.attribute.status') }}</label>
                            <select name="status" id="status" class="form-control">
                                @foreach($attributeStatus as $status)
                                    <option value="{{ $status->value }}">{{ $status->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary waves-effect"
                            data-dismiss="modal">{{ __('admin.attribute.button.close') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('admin.attribute.button.save') }}</button>
                    </div>
                </div><!-- /.modal-content -->
            </div><!-- /.modal-dialog -->
        </form>
    </div><!-- /.modal -->
    <!-- update modal attribute -->
    <div class="modal fade modal-attribute-manage" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title mt-0" id="myModalLabel">{{ __('admin.attribute.manage') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
                </div>
                <div class="modal-body">
                    <form action="{{ route('admin.ajax.attribute-value.store') }}" method="POST"
                        id="form-create-attribute-manage">
                        <div class="form-group">
                            <label for="name">{{ __('admin.attribute.name') }}</label>
                            <input type="text" class="form-control" id="name" name="name">
                        </div>
                        <div class="form-group">
                            <label for="slug">{{ __('admin.attribute.slug') }}</label>
                            <input type="text" class="form-control" id="slug" name="slug">
                        </div>
                        <!-- button add -->
                        <button type="submit"
                            class="btn btn-primary btn-sm btn-add-attribute">{{ __('admin.attribute.button.add') }}</button>
                    </form>
                    <hr>
                    <!-- border-unset -->
                    <div class="manage-attribute">
                        <h4>{{ __('admin.attribute.manage') }}</h4>
                        <div class="manage-attribute-content" style="height: 200px; overflow-y: scroll;">

                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="col-12 btn btn-danger waves-effect"
                            data-dismiss="modal">{{ __('admin.attribute.button.close') }}</button>
                        <!-- <button type="submit" class="btn btn-primary">{{ __('admin.attribute.button.save') }}</button> -->
                    </div>
                </div><!-- /.modal-content -->
            </div><!-- /.modal-dialog -->
        </div><!-- /.modal -->
@endsection

    @push('scripts')
        <script src="{{ asset('admin/assets/js/form_validator.js') }}"></script>
        <script type="module" src="{{ asset('admin/assets/js/pages/attributes/index.js') }}"></script>
    @endpush