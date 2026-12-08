@extends('admin.layouts.dashboard')
@section('title', __('admin.menu.edit'))
@once
    @push('styles')
        <link href="{{asset('admin/assets/plugins/select2/select2.min.css')}}" rel="stylesheet" type="text/css" />
        <link href="{{asset('admin/assets/plugins/nestable/jquery.nestable.min.css')}}" rel="stylesheet" type="text/css" />
        <link href="{{asset('admin/assets/css/metisMenu.min.css')}}" rel="stylesheet" type="text/css" />
        <link href="{{asset('admin/assets/css/pages/menu.css')}}" rel="stylesheet" type="text/css" />
    @endpush
@endonce
@section('content')
    <div class="container-fluid">
        <form action="{{ route('admin.menu-widget.update', $menu['id']) }}" id="menu-form" method="post">
            @csrf
            @method('PUT')
            <div class="row">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="mt-0 header-title">{{__('admin.menu.edit')}}</h4>
                            <div class="form-group">
                                <div class="row">
                                    <div class="col-lg-12">
                                        <label>{{__('admin.menu.name')}}</label>
                                        <input type="text" class="form-control" name="name"
                                            placeholder="{{__('admin.menu.enter_your_name')}}"
                                            value="{{ old('name') ?? $menu->name }}">
                                        @error('name')
                                            <p class="text-danger">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="col-lg-12">
                                        <label>{{__('admin.menu.type')}}</label>
                                        <select name="location" class="form-control">
                                            @foreach ($menuLocation as $location)
                                                <option value="{{ $location->value }}" {{ $location->value === $menu->location->value ? 'selected' : '' }}>{{ $location->label() }}</option>
                                            @endforeach
                                        </select>
                                        @error('location')
                                            <p class="text-danger">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-body">
                            <button type="button" class="btn btn-primary mb-3" id="addNewItem" data-toggle="modal"
                                data-target="#editItemModal">
                                <i class="fas fa-plus"></i> Thêm menu item
                            </button>
                            <div class="custom-dd dd" id="nestable_list_3" data-id="{{ $menu->id }}">
                                <ol class="dd-list">
                                    @foreach ($menus as $item)
                                        @include('components.menu-items', ['item' => $item])
                                    @endforeach
                                </ol>
                            </div><!--nastable-list-3-->
                        </div>
                    </div>
                </div>
            </div>
            <x-button type="submit" />
        </form>
        <!-- Modal for editing menu item -->
        <div class="modal fade" id="editItemModal" tabindex="-1" role="dialog" aria-labelledby="editItemModalLabel"
            aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editItemModalLabel">Chỉnh sửa menu item</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form action="{{ route('admin.ajax.menu-item.index') }}" method="post" id="editItemForm">
                            @csrf
                            <div class="message-errors"></div>
                            <input type="hidden" id="editItemId" name="menu_id">
                            <div class="form-group">
                                <label for="editItemName">Tên menu item</label>
                                <input type="text" class="form-control" name="label" id="editItemName">
                            </div>
                            <div class="form-group">
                                <label for="editItemTarget">Target</label>
                                <select name="target" class="form-control" id="editItemTarget">
                                    <option value="_self">_selft</option>
                                    <option value="_blank">_blank</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="editItemType">Type</label>
                                <select name="type" class="form-control" id="editItemType">
                                    @foreach ($menuItemTypes as $type)
                                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group d-none">
                                <label for="editItemReferencedId">Referenced ID</label>
                                <select name="referenced_id" class="form-control" id="editItemReferencedId">
                                </select>
                            </div>
                            <div class="form-group d-none">
                                <label for="editItemUrl">URL</label>
                                <input type="text" class="form-control" name="url" id="editItemUrl">
                            </div>
                            <div class="form-group">
                                <label for="editItemLayout">Layout</label>
                                <select name="layout" class="form-control" id="editItemLayout">
                                    @foreach ($menuItemLayouts as $layout)
                                        <option value="{{ $layout->value }}">{{ $layout->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="editItemIcon">Icon</label>
                                <input type="text" class="form-control" name="icon" id="editItemIcon">
                            </div>
                            <div class="form-group">
                                <label for="editItemParentId">Menu Cha</label>
                                <select name="parent_id" class="form-control" id="editItemParentId">
                                    <option value="">Không có</option>
                                    @forelse ($menus as $menuItem)
                                        <option value="{{ $menuItem['id'] }}">{{ $menuItem['label'] }}</option>
                                        @if ($menuItem['children'])
                                            @include('components.menu-option', ['items' => $menuItem['children']])
                                        @endif
                                    @empty
                                    @endforelse
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="editItemParentId">Vị Trí</label>
                                <input type="number" class="form-control" name="order" id="editItemOrder">
                            </div>
                            <div class="form-group">
                                <label for="editItemParentId">Status</label>
                                <select name="status" class="form-control" id="editItemStatus">
                                    <option value="1">Hiển thị</option>
                                    <option value="0">Ẩn</option>
                                </select>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{__('admin.menu.button.close')}}</button>
                                <button type="submit" class="btn btn-primary" id="saveItemChanges">{{__('admin.menu.button.save')}}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer text-center text-sm-left">
        &copy; 2019 Metrica <span class="text-muted d-none d-sm-inline-block float-right">Crafted with <i
                class="mdi mdi-heart text-danger"></i> by Mannatthemes</span>
    </footer>
@endsection

@once
    @push('scripts')
        <script>
            const routes = '{{route('admin.ajax.menu-item.update', ':id')}}';
            const getReferences = '{{route('admin.ajax.getReferences', ':type')}}';
            const menus = @json($menus);
            const menuItemTypes = @json($menuItemTypes);
        </script>
        <script src="{{asset('admin/assets/plugins/parsleyjs/parsley.min.js')}}"></script>
        <script src="{{asset('admin/assets/plugins/select2/select2.min.js')}}"></script>
        <script src="{{asset('admin/assets/plugins/nestable/jquery.nestable.min.js')}}"></script>
        <script src="{{asset('admin/assets/js/metisMenu.min.js')}}"></script>
        <script src="{{asset('admin/assets/js/menu.js')}}"></script>
    @endpush
@endonce