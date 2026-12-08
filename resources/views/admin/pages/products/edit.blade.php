@extends('admin.layouts.dashboard')
@section('title', __('admin.products.edit'))
@once
@push('styles')
<link href="{{asset('admin/assets/plugins/select2/select2.min.css')}}" rel="stylesheet" type="text/css" />
<link href="{{asset('admin/assets/plugins/dropify/css/dropify.min.css')}}" rel="stylesheet" type="text/css" />
@endpush
@endonce
@section('content')
<div class="container-fluid">
    <form action="{{ route('admin.products.update', $product->uuid) }}" method="post" enctype="multipart/form-data">
        @csrf
        @method('PUT')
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
                        <h4 class="mt-0 header-title">{{__('admin.products.edit')}}</h4>
                        <div class="form-group">
                            <label>{{__('admin.product.title')}}</label>
                            <input type="text" class="form-control" name="title"
                                placeholder="{{__('admin.user.enter_your_name')}}"
                                value="{{ old('title', $product->title) }}">
                            @error('title')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label>{{__('admin.product.slug')}}</label>
                            <input type="text" class="form-control" name="slug"
                                placeholder="{{__('admin.product.enter_your_slug')}}"
                                value="{{ old('slug', $product->slug) }}">
                            @error('slug')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label>{{__('admin.product.type')}}</label>
                            <select class="form-control" name="types">
                                <option value="">{{__('admin.product.select_type')}}</option>
                                @foreach ($productTypes as $type)
                                <option {{ old('types', $product->types->value) == $type->value ? 'selected' : '' }} value="{{ $type->value }}">
                                    {{ $type->getLabel() }}
                                </option>
                                @endforeach
                            </select>
                            @error('types')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="form-group">
                            <select class="form-control" name="products[]" id="idProducts" multiple="multiple">
                                <option value="">{{__('admin.product.select_product')}}</option>
                                <!-- set value variable diff $product and has mean clean -->
                                @php $comboItem = $product->comboItems->pluck('id')->toArray(); @endphp
                                @foreach ($products as $p)
                                <option {{ in_array($p->id, old('products', $comboItem)) ? 'selected' : '' }} value="{{ $p->id }}">
                                    {{ $p->title }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>{{__('admin.product.price')}}</label>
                            <input type="number" class="form-control" name="price"
                                placeholder="{{__('admin.product.enter_your_price')}}"
                                value="{{ old('price', $product->price) }}">
                            @error('price')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label>{{__('admin.product.sale_price')}}</label>
                            <input type="text" class="form-control" name="sale_price"
                                placeholder="{{__('admin.product.enter_your_sale_price')}}"
                                value="{{ old('sale_price', $product->sale_price) }}">
                            @error('sale_price')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label>{{__('admin.product.description')}}</label>
                            <textarea id="elm1" name="description">
                            {{ old('description', $product->description) }}
                            </textarea>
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
                            <div class="form-group variants mt-4"></div>
                        </div>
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
                {{-- ═══ THÔNG SỐ KỸ THUẬT ═══ --}}
                <div class="card mt-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="mt-0 header-title mb-0">Thông số kỹ thuật</h4>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-info" id="btn-crawl-specs">
                                    <i class="mdi mdi-spider-web mr-1"></i> Crawl từ CellphoneS
                                </button>
                            </div>
                        </div>

                        {{-- Crawl URL input --}}
                        <div id="crawl-url-box" class="mb-3" style="display:none;">
                            <div class="input-group">
                                <input type="url" id="crawl-url-input" class="form-control"
                                    placeholder="https://cellphones.com.vn/iphone-15-pro-max.html">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-info" id="btn-do-crawl">
                                        <i class="mdi mdi-download mr-1"></i> Crawl
                                    </button>
                                </div>
                            </div>
                            <small class="text-muted">Nhập URL sản phẩm từ CellphoneS để tự động điền thông số</small>
                        </div>

                        {{-- Spec fields --}}
                        <div class="row" id="spec-fields-container">
                            @foreach($specFields as $key => $config)
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold">{{ $config['label'] }}</label>
                                    @php $specValue = $product->specs->firstWhere('spec_key', $key)?->spec_value ?? '' @endphp
                                    <input type="text"
                                        class="form-control spec-input"
                                        name="specs[{{ $key }}]"
                                        data-key="{{ $key }}"
                                        value="{{ $specValue }}"
                                        placeholder="{{ $config['label'] }}">
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <button type="button" class="btn btn-primary" id="btn-save-specs">
                            <i class="mdi mdi-content-save mr-1"></i> Lưu thông số
                        </button>
                    </div>
                </div>
                {{-- ═══ END THÔNG SỐ KỸ THUẬT ═══ --}}

                <div class="card">
                    <div class="card-body mt-2">
                        <h4 class="mt-0 header-title">{{__('admin.product.seo')}}</h4>
                        <div class="form-group">
                            <label>{{__('admin.product.meta_title')}}</label>
                            <input type="text" class="form-control" name="meta_title"
                                placeholder="{{__('admin.product.enter_your_meta_title')}}"
                                value="{{ old('meta_title', $product->meta_title) }}">
                            @error('meta_title')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label>{{__('admin.product.meta_description')}}</label>
                            <input type="text" class="form-control" name="meta_description"
                                placeholder="{{__('admin.product.enter_your_meta_description')}}"
                                value="{{ old('meta_description', $product->meta_description) }}">
                            @error('meta_description')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label>{{__('admin.product.meta_keywords')}}</label>
                            <input type="text" class="form-control" name="meta_keywords"
                                placeholder="{{__('admin.product.enter_your_meta_keywords')}}"
                                value="{{ old('meta_keywords', $product->meta_keywords) }}">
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
                            <label>{{__('admin.product.status')}}</label>
                            <div class="d-flex gap-2">
                                @foreach ($productStatus as $status)
                                <div class="col-lg-6 radio radio-primary">
                                    <input type="radio" {{ old('status', $product->status->value) == $status['value'] ? 'checked' : '' }}
                                        name="status" id="{{ $status['value'] }}" value="{{ $status['value'] }}">
                                    <label for="{{ $status['value'] }}">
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
                            <label>{{__('admin.category.parent')}}</label>
                            <select class="form-control" name="category_id">
                                <option value="">{{__('admin.category.no_parent')}}</option>
                                @foreach ($categories as $cate)
                                <option {{ old('category_id') == $cate->id || $cate->id == $product->category_id ? 'selected' : '' }} value="{{ $cate->id }}">{{ $cate->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id')
                            <p class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label>{{__('admin.product.images')}}</label>
                            <input type="file" id="input-files" name="images[]" multiple />
                            <div id="preview-container" class="d-flex flex-wrap mt-2">
                                @foreach ($product->getArrayLinkImage() as $image)
                                <div class="preview-image position-relative mr-2 mb-2">
                                    <img src="{{ $product->resolveImageUrl($image) }}" width="80" height="80">
                                    <input type="hidden" name="old_images[]" value="{{ $image }}">
                                    <span class="btn-remove-image" data-index="{{ $product->uuid }}">x</span>
                                </div>
                                @endforeach
                            </div>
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
    $defaultVariantAttributes = $product->attributes->map(function ($attribute) use ($product) {
        return [
            'attribute_id' => $attribute->id,
            'value_ids' => $product->productAttributeValues
                ->where('attribute_id', $attribute->id)
                ->pluck('attribute_value_id')
                ->map(fn ($id) => (int) $id)
                ->values(),
        ];
    })->values();
    $defaultVariantRows = $product->productVariants->map(function ($variant) {
        return [
            'variant_id' => $variant->id,
            'attribute_value_ids' => $variant->attributeValues
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values(),
            'price' => $variant->price,
            'sale_price' => $variant->sale_price,
            'stock' => $variant->stock,
        ];
    })->values();
    $initialVariantAttributes = collect(old('variants.attributes', $defaultVariantAttributes))->map(function ($attribute) {
        return [
            'attribute_id' => (int) ($attribute['attribute_id'] ?? $attribute['id'] ?? 0),
            'value_ids' => array_map('intval', $attribute['value_ids'] ?? $attribute['value'] ?? []),
        ];
    })->values();
    $initialVariantRows = collect(old('variants.rows', $defaultVariantRows))->map(function ($row) {
        $valueIds = $row['attribute_value_ids'] ?? [];
        if (is_string($valueIds)) {
            $valueIds = array_filter(explode(',', $valueIds));
        }

        return [
            'variant_id' => $row['variant_id'] ?? null,
            'attribute_value_ids' => collect($valueIds)->map(fn ($id) => (int) $id)->sort()->values(),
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
            selectedFiles = Array.from(this.files);

            selectedFiles.forEach((file, index) => {
                let reader = new FileReader();
                reader.onload = (e) => {
                    let wrapper = $('<div>').addClass('preview-image position-relative mr-2 mb-2');

                    let img = $('<img>')
                        .attr('src', e.target.result)
                        .css({
                            width: '80px',
                            height: '80px',
                            objectFit: 'cover',
                            borderRadius: '6px'
                        });

                    let removeBtn = $('<button>')
                        .text('X')
                        .addClass('btn-remove-image')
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

        // Xử lý click nút xóa ảnh
        $(document).on('click', '.btn-remove-image', function(e) {
            e.preventDefault();
            $(this).parent('.preview-image').remove(); // Xoá ảnh khỏi preview
            selectedFiles = selectedFiles.filter(file => file.name !== $(this).parent('.preview-image').find('img').attr('src'));
            updateFileList();
        });

        // Hàm cập nhật input để loại bỏ file bị xoá
        function updateFileList() {
            let dataTransfer = new DataTransfer();
            selectedFiles.forEach(file => dataTransfer.items.add(file));
            document.getElementById('input-files').files = dataTransfer.files;
        }

        const productTypes = @json($productTypes);
    });
</script>
<script src="{{asset('admin/assets/js/product.js')}}"></script>
<script>
// ─── Spec Crawl & Save ────────────────────────────────────────────────────────
const specCrawlUrl  = "{{ route('admin.product.specs.crawl', $product->uuid) }}";
const specSaveUrl   = "{{ route('admin.product.specs.store', $product->uuid) }}";
const csrfToken     = $('meta[name="csrf-token"]').attr('content');

$('#btn-crawl-specs').on('click', function () {
    $('#crawl-url-box').slideToggle(200);
});

$('#btn-do-crawl').on('click', function () {
    const url = $('#crawl-url-input').val().trim();
    if (!url) { toastr.warning('Vui lòng nhập URL'); return; }

    const $btn = $(this).prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin mr-1"></i> Đang crawl...');

    $.ajax({
        url: specCrawlUrl,
        type: 'POST',
        data: { crawl_url: url, _token: csrfToken },
        success: function (res) {
            if (res.success) {
                // Điền giá trị vào các input
                $.each(res.specs, function (key, value) {
                    $('[data-key="' + key + '"]').val(value);
                });
                toastr.success(res.message);
                $('#crawl-url-box').slideUp(200);
            } else {
                toastr.error(res.message);
            }
        },
        error: function (xhr) {
            toastr.error(xhr.responseJSON?.message || 'Có lỗi xảy ra');
        },
        complete: function () {
            $btn.prop('disabled', false).html('<i class="mdi mdi-download mr-1"></i> Crawl');
        }
    });
});

$('#btn-save-specs').on('click', function () {
    const $btn = $(this).prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin mr-1"></i> Đang lưu...');
    const specs = {};
    $('.spec-input').each(function () {
        specs[$(this).data('key')] = $(this).val();
    });

    $.ajax({
        url: specSaveUrl,
        type: 'POST',
        data: { specs: specs, _token: csrfToken },
        success: function () {
            toastr.success('Đã lưu thông số kỹ thuật');
        },
        error: function () {
            toastr.error('Lưu thất bại, vui lòng thử lại');
        },
        complete: function () {
            $btn.prop('disabled', false).html('<i class="mdi mdi-content-save mr-1"></i> Lưu thông số');
        }
    });
});
</script>
@endpush
@endonce
