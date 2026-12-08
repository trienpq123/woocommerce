@extends('admin.layouts.dashboard')
@section('title', __('admin.products.create'))
@once
@push('styles')
<link href="{{asset('admin/assets/plugins/select2/select2.min.css')}}" rel="stylesheet" type="text/css" />
<link href="{{asset('admin/assets/plugins/dropify/css/dropify.min.css')}}" rel="stylesheet" type="text/css" />
@endpush
@endonce
@section('content')
<div class="container-fluid">
    <form action="{{ route('admin.products.store') }}" method="post" enctype="multipart/form-data">
        @csrf
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0 pl-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="row">
            <div class="col-lg-9">
                <div class="card">
                    <div class="card-body">
                        <h4 class="mt-0 header-title">{{__('admin.products.create')}}</h4>
                        <div class="form-group">
                            <label>{{__('admin.product.title')}}</label>
                            <input type="text" class="form-control" name="title"
                                placeholder="{{__('admin.user.enter_your_name')}}" value="{{ old('title') }}">
                            @error('title')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label>{{__('admin.product.slug')}}</label>
                            <input type="text" class="form-control" name="slug"
                                placeholder="{{__('admin.product.enter_your_slug')}}" value="{{ old('slug') }}">
                            @error('slug')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label>{{__('admin.product.type')}}</label>
                            <select class="form-control" name="types">
                                <option value="">{{__('admin.product.select_type')}}</option>
                                @foreach ($productTypes as $type)
                                <option {{ old('types') == $type->value ? 'selected' : '' }} value="{{ $type->value }}">
                                    {{ $type->getLabel() }}
                                </option>
                                @endforeach
                            </select>
                            @error('types')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- show products select 2 -->
                        <!-- add class default hidden -->
                        <div class="form-group">
                            <select class="form-control" name="products[]" id="idProducts" multiple="multiple">
                                <option value="">{{__('admin.product.select_product')}}</option>
                                @foreach ($products as $product)
                                <option {{ in_array($product->id, old('products', [])) ? 'selected' : '' }} value="{{ $product->id }}">
                                    {{ $product->title }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>{{__('admin.product.price')}}</label>
                            <input type="text" class="form-control" name="price"
                                placeholder="{{__('admin.product.enter_your_price')}}" value="{{ old('price') }}" min="0">
                            @error('price')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label>{{__('admin.product.sale_price')}}</label>
                            <input type="text" class="form-control" name="sale_price"
                                placeholder="{{__('admin.product.enter_your_sale_price')}}"
                                value="{{ old('sale_price') }}" min="0">
                            @error('sale_price')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label>{{__('admin.product.description')}}</label>
                            <textarea id="elm1" name="description"></textarea>
                            @error('description')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <!-- button add variants -->
                            <button type="button" class="btn btn-primary btn-add-variant">{{__('admin.product.add_variants')}}</button>
                            @error('variants.attributes')
                            <p class="text-danger mt-2 mb-0">{{ $message }}</p>
                            @enderror
                            @error('variants.rows')
                            <p class="text-danger mt-2 mb-0">{{ $message }}</p>
                            @enderror
                            <!-- selector variants -->
                            <div class="form-group variants mt-4"></div>
                            <!-- table variants -->
                            <div id="variants-table">
                                <table class="table mt-4">
                                    <thead>
                                        <tr>
                                            <th>{{__('admin.product.variant')}}</th>
                                            <th>{{__('admin.product.price')}}</th>
                                            <th>{{__('admin.product.sale_price')}}</th>
                                            <th>{{__('admin.product.stock')}}</th>
                                            <th>{{__('admin.product.action')}}</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="card-body mt-2">
                        <h4 class="mt-0 header-title">{{__('admin.product.seo')}}</h4>
                        <div class="form-group">
                            <label>{{__('admin.product.meta_title')}}</label>
                            <input type="text" class="form-control" name="meta_title"
                                placeholder="{{__('admin.product.enter_your_meta_title')}}"
                                value="{{ old('meta_title') }}">
                            @error('meta_title')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label>{{__('admin.product.meta_description')}}</label>
                            <input type="text" class="form-control" name="meta_description"
                                placeholder="{{__('admin.product.enter_your_meta_description')}}"
                                value="{{ old('meta_description') }}">
                            @error('meta_description')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label>{{__('admin.product.meta_keywords')}}</label>
                            <input type="text" class="form-control" name="meta_keywords"
                                placeholder="{{__('admin.product.enter_your_meta_keywords')}}"
                                value="{{ old('meta_keywords') }}">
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
                            <label>{{__('admin.category.parent')}}</label>
                            <select class="form-control" name="category_id">
                                <option value="">{{__('admin.category.no_parent')}}</option>
                                @foreach ($categories as $cate)
                                <option {{ old('category_id') == $cate->id ? 'selected' : '' }} value="{{ $cate->id }}">
                                    {{ $cate->name }}
                                </option>
                                @endforeach
                            </select>
                            @error('category_id')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label>{{__('admin.product.status')}}</label>
                            <div class="d-flex gap-2 flex-wrap">
                                @foreach ($productStatus as $status)
                                <div class="col-lg-6 radio radio-primary">
                                    <input type="radio" {{ old('status', \App\Enums\ProductStatus::DRAFT->value) == $status['value'] ? 'checked' : '' }}
                                        name="status" id="create-{{ $status['value'] }}" value="{{ $status['value'] }}">
                                    <label for="create-{{ $status['value'] }}">
                                        {{ $status['name'] }}
                                    </label>
                                </div>
                                @endforeach
                            </div>
                            @error('status')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label>{{__('admin.product.image')}}</label>
                            <input type="file" id="input-file-now" name="image" class="dropify" />
                            @error('image')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label>{{__('admin.product.images')}}</label>
                            <input type="file" id="input-files" name="images[]" multiple />
                            <div id="preview-container" style="display:flex; gap:10px; margin-top:10px;"></div>
                            @error('images')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                            @error('images.*')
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

@php
    $initialVariantAttributes = collect(old('variants.attributes', []))->map(function ($attribute) {
        return [
            'attribute_id' => (int) ($attribute['id'] ?? 0),
            'value_ids' => array_map('intval', $attribute['value'] ?? []),
        ];
    })->values();
    $initialVariantRows = collect(old('variants.rows', []))->map(function ($row) {
        $valueIds = array_map('intval', array_filter(explode(',', $row['attribute_value_ids'] ?? '')));

        return [
            'variant_id' => $row['variant_id'] ?? null,
            'attribute_value_ids' => $valueIds,
            'price' => $row['price'] ?? '',
            'sale_price' => $row['sale_price'] ?? '',
            'stock' => $row['stock'] ?? '',
        ];
    })->values();
    $variantAttributePayload = $variantAttributes->map(function ($attribute) {
        return [
            'id' => $attribute->id,
            'name' => $attribute->name,
            'slug' => $attribute->slug,
            'attribute_values' => $attribute->attributeValues->map(function ($value) {
                return [
                    'id' => $value->id,
                    'name' => $value->name,
                ];
            })->values(),
        ];
    })->values();
@endphp
<script>
    window.productVariantConfig = {
        attributes: @json($variantAttributePayload),
        initialAttributes: @json($initialVariantAttributes),
        initialRows: @json($initialVariantRows),
        text: {
            remove: @json(__('admin.product.remove')),
            noVariants: @json(__('admin.product.no_variants')),
        },
    };
</script>

<script>
    $(document).ready(function() {
        $('.dropify').dropify();

        let selectedFiles = []; // giữ danh sách file đã chọn

        $('#input-files').on('change', function() {
            let previewContainer = $('#preview-container');
            previewContainer.html('');
            selectedFiles = Array.from(this.files);

            selectedFiles.forEach((file, index) => {
                let reader = new FileReader();
                reader.onload = (e) => {
                    let wrapper = $('<div>').css({
                        position: 'relative',
                        width: '120px',
                        height: '120px'
                    });

                    let img = $('<img>')
                        .attr('src', e.target.result)
                        .css({
                            width: '100%',
                            height: '100%',
                            objectFit: 'cover',
                            borderRadius: '6px'
                        });

                    let removeBtn = $('<button>')
                        .text('X')
                        .css({
                            position: 'absolute',
                            top: '5px',
                            right: '5px',
                            background: 'red',
                            color: 'white',
                            border: 'none',
                            borderRadius: '50%',
                            width: '25px',
                            height: '25px',
                            cursor: 'pointer'
                        })
                        .on('click', function(e) {
                            e.preventDefault();
                            wrapper.remove(); // xoá khỏi preview
                            selectedFiles.splice(index, 1); // xoá khỏi mảng selectedFiles
                            updateFileList(); // cập nhật input để khi submit không gửi ảnh bị xoá
                        });

                    wrapper.append(img).append(removeBtn);
                    previewContainer.append(wrapper);
                };
                reader.readAsDataURL(file);
            });
        });

        // Hàm cập nhật input để loại bỏ file bị xoá
        function updateFileList() {
            let dataTransfer = new DataTransfer();
            selectedFiles.forEach(file => dataTransfer.items.add(file));
            document.getElementById('input-files').files = dataTransfer.files;
        }

        // xử lý khi chọn type là combo
        const productTypes = @json($productTypes);
        console.log(productTypes);
    });
</script>
<script src="{{asset('admin/assets/js/product.js')}}"></script>
@endpush
@endonce
