@extends('admin.layouts.dashboard')
@section('title', __('admin.menu.create'))
@once
    @push('styles')
        <link href="{{asset('admin/assets/plugins/select2/select2.min.css')}}" rel="stylesheet" type="text/css" />
        <link href="{{asset('admin/assets/plugins/nestable/jquery.nestable.min.css')}}" rel="stylesheet" type="text/css" />
        <link href="{{asset('admin/assets/plugins/sweetalert2/sweetalert2.min.css')}}" rel="stylesheet" type="text/css" />
        <link href="{{asset('admin/assets/css/metisMenu.min.css')}}" rel="stylesheet" type="text/css" />
        <style>
            .dd-handle {
                height: auto;
                padding: 8px 15px;
                margin: 5px 0;
                position: relative;
                cursor: move;
                background: #f8f9fa;
                border: 1px solid #ddd;
                border-radius: 4px;
            }

            .dd3-content {
                display: flex;
                align-items: center;
                justify-content: space-between;
                height: 100%;
                padding: 8px 15px;
                margin: 0;
                background: #fff;
                border: 1px solid #ddd;
                border-radius: 4px;
            }

            .dd3-handle {
                position: absolute;
                margin: 0;
                left: 0;
                top: 0;
                cursor: move;
                width: 30px;
                height: 100%;
                background: #e9ecef;
                border: 1px solid #ddd;
                border-radius: 4px 0 0 4px;
            }

            .dd3-handle:before {
                content: '≡';
                display: block;
                position: absolute;
                left: 0;
                right: 0;
                top: 50%;
                transform: translateY(-50%);
                text-align: center;
                font-size: 20px;
                font-weight: normal;
                color: #666;
            }

            .item-actions {
                display: none;
                position: absolute;
                right: 15px;
                top: 50%;
                transform: translateY(-50%);
                z-index: 1;
            }

            .dd-item:hover > .dd3-content > .item-actions {
                display: flex;
                align-items: center;
            }

            .dd-item .btn {
                padding: 4px 8px;
                margin-left: 5px;
                border-radius: 4px;
                transition: all 0.2s;
            }

            .dd-item .btn:hover {
                transform: translateY(-1px);
            }

            .dd-item .btn i {
                font-size: 14px;
            }

            .dd-empty, .dd-placeholder {
                background: rgba(0,0,0,0.03);
                border: 1px dashed #aaa;
                min-height: 40px;
                margin: 5px 0;
                border-radius: 4px;
            }

            .dd-dragel {
                opacity: 0.8;
            }

            .dd-dragel .dd3-content {
                box-shadow: 2px 4px 6px rgba(0,0,0,0.1);
            }
            .dd-empty,
            .dd-item, .dd-placeholder {
                padding-left: 30px;
            }
            .dd3-item .dd3-handle:before {
                position: absolute;
                top: 50% !important;
            }
            .dd3-content,
            .dd-handle {
                position: relative;
            }
        </style>
    @endpush
@endonce
@section('content')
    <div class="container-fluid">
        <form action="{{ route('admin.menu-widget.store') }}" method="post">
            @csrf
            <div class="row">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="mt-0 header-title">{{__('admin.menu.create')}}</h4>
                            <div class="form-group">
                                <div class="row">
                                    <div class="col-lg-12">
                                        <label>{{__('admin.menu.name')}}</label>
                                        <input type="text" class="form-control" name="name"
                                            placeholder="{{__('admin.menu.enter_your_name')}}" value="{{ old('name') }}">
                                        @error('name')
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
                            <button type="button" class="btn btn-primary mb-3" id="addNewItem" data-toggle="modal" data-target="#editItemModal">
                                <i class="fas fa-plus"></i> Thêm menu item
                            </button>
                            <div class="custom-dd dd" id="nestable_list_3">
                                <ol class="dd-list">
                                    <li class="dd-item dd3-item" data-id="37">
                                        <div class="dd-handle dd3-handle"></div>
                                        <div class="dd3-content" data-url="/menu-1">
                                            <span>Item 1</span>
                                            <div class="item-actions">
                                                <button type="button" class="btn btn-sm btn-info edit-item" data-id="37">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-danger delete-item" data-id="37">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </li>
                                    <li class="dd-item dd3-item" data-id="38">
                                        <div class="dd-handle dd3-handle"></div>
                                        <div class="dd3-content" data-url="/menu-2">
                                            <span>Item 2</span>
                                            <div class="item-actions">
                                                <button type="button" class="btn btn-sm btn-info edit-item" data-id="38">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-danger delete-item" data-id="38">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </li>
                                    <li class="dd-item dd3-item" data-id="39">
                                        <div class="dd-handle dd3-handle"></div>
                                        <div class="dd3-content" data-url="/menu-3">
                                            <span>Item 3</span>
                                            <div class="item-actions">
                                                <button type="button" class="btn btn-sm btn-info edit-item" data-id="39">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-danger delete-item" data-id="39">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <ol class="dd-list">
                                            <li class="dd-item dd3-item" data-id="40">
                                                <div class="dd-handle dd3-handle"></div>
                                                <div class="dd3-content" data-url="/menu-4">
                                                    <span>Item 4</span>
                                                    <div class="item-actions">
                                                        <button type="button" class="btn btn-sm btn-info edit-item" data-id="40">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-danger delete-item" data-id="40">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </li>
                                            <li class="dd-item dd3-item" data-id="41">
                                                <div class="dd-handle dd3-handle"></div>
                                                <div class="dd3-content" data-url="/menu-5">
                                                    <span>Item 5</span>
                                                    <div class="item-actions">
                                                        <button type="button" class="btn btn-sm btn-info edit-item" data-id="41">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-danger delete-item" data-id="41">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </li>
                                            <li class="dd-item dd3-item" data-id="42">
                                                <div class="dd-handle dd3-handle"></div>
                                                <div class="dd3-content" data-url="/menu-6">
                                                    <span>Item 6</span>
                                                    <div class="item-actions">
                                                        <button type="button" class="btn btn-sm btn-info edit-item" data-id="42">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-danger delete-item" data-id="42">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </li>
                                        </ol>
                                    </li>
                                </ol>
                            </div><!--nastable-list-3-->
                        </div>
                    </div>
                </div>
            </div>
            <x-button type="submit" />
        </form>
        <!-- Modal for editing menu item -->
        <div class="modal fade" id="editItemModal" tabindex="-1" role="dialog" aria-labelledby="editItemModalLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editItemModalLabel">Chỉnh sửa menu item</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="editItemForm">
                            <input type="hidden" id="editItemId">
                            <div class="form-group">
                                <label for="editItemName">Tên menu item</label>
                                <input type="text" class="form-control" id="editItemName" required>
                            </div>
                            <div class="form-group">
                                <label for="editItemUrl">URL</label>
                                <input type="text" class="form-control" id="editItemUrl" required>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Đóng</button>
                        <button type="button" class="btn btn-primary" id="saveItemChanges">Lưu thay đổi</button>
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

@push('scripts')
    <script src="{{asset('admin/assets/plugins/parsleyjs/parsley.min.js')}}"></script>
    <script src="{{asset('admin/assets/plugins/select2/select2.min.js')}}"></script>
    <script src="{{asset('admin/assets/plugins/sweetalert2/sweetalert2.min.js')}}"></script>
    <script src="{{asset('admin/assets/js/metisMenu.min.js')}}"></script>
    <script src="{{asset('admin/assets/js/waves.min.js')}}"></script>
    <script src="{{asset('admin/assets/js/jquery.slimscroll.min.js')}}"></script>
    <script src="{{asset('admin/assets/plugins/nestable/jquery.nestable.min.js')}}"></script>
    <script src="{{asset('admin/assets/pages/jquery.nastable.init.js')}}"></script>
    <script>
        $(document).ready(function() {
            let nextItemId = 43;
            let isDragging = false;
            let dragTimeout;
        
            // Initialize Nestable with custom options
            $('#nestable_list_3').nestable({
                group: 1,
                maxDepth: 3,
                threshold: 10,
                callback: function(l, e) {
                    // Handle menu structure changes here
                    const menuData = $('#nestable_list_3').nestable('serialize');
                    console.log('Menu structure changed:', menuData);
                }
            });
        
            // Handle drag start
            $(document).on('mousedown', '.dd-handle, .dd3-handle', function(e) {
                isDragging = false;
                dragTimeout = setTimeout(() => {
                    isDragging = true;
                }, 200);
            });
        
            // Handle drag end
            $(document).on('mouseup', function() {
                clearTimeout(dragTimeout);
                setTimeout(() => {
                    isDragging = false;
                }, 50);
            });
        });
    </script>
@endpush