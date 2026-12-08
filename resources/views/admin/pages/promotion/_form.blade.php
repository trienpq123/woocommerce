<div class="row">
  <div class="col-md-8 mb-3">
    <label class="font-weight-bold">Tên chương trình <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
      value="{{ old('name', $promotion->name ?? '') }}" placeholder="VD: Flash Sale Thứ 6">
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>

  <div class="col-md-4 mb-3">
    <label class="font-weight-bold">Loại <span class="text-danger">*</span></label>
    <select name="type" class="form-control @error('type') is-invalid @enderror">
      <option value="flash_sale" {{ old('type', $promotion->type ?? '') === 'flash_sale' ? 'selected' : '' }}>Flash Sale</option>
      <option value="percent" {{ old('type', $promotion->type ?? '') === 'percent' ? 'selected' : '' }}>Phần trăm</option>
      <option value="fixed" {{ old('type', $promotion->type ?? '') === 'fixed' ? 'selected' : '' }}>Cố định</option>
    </select>
    @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>

  <div class="col-md-4 mb-3">
    <label class="font-weight-bold">Giá trị giảm <span class="text-danger">*</span></label>
    <input type="number" name="discount_value" class="form-control @error('discount_value') is-invalid @enderror"
      value="{{ old('discount_value', $promotion->discount_value ?? 0) }}" min="0" step="0.01">
    @error('discount_value')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>

  <div class="col-md-4 mb-3">
    <label class="font-weight-bold">Bắt đầu <span class="text-danger">*</span></label>
    <input type="datetime-local" name="starts_at" class="form-control @error('starts_at') is-invalid @enderror"
      value="{{ old('starts_at', isset($promotion->starts_at) ? $promotion->starts_at->format('Y-m-d\TH:i') : '') }}">
    @error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>

  <div class="col-md-4 mb-3">
    <label class="font-weight-bold">Kết thúc <span class="text-danger">*</span></label>
    <input type="datetime-local" name="ends_at" class="form-control @error('ends_at') is-invalid @enderror"
      value="{{ old('ends_at', isset($promotion->ends_at) ? $promotion->ends_at->format('Y-m-d\TH:i') : '') }}">
    @error('ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>

  <div class="col-12 mb-3">
    <label class="font-weight-bold">Mô tả</label>
    <textarea name="description" class="form-control" rows="2">{{ old('description', $promotion->description ?? '') }}</textarea>
  </div>

  <div class="col-12 mb-3">
    <label class="font-weight-bold">Sản phẩm áp dụng</label>
    <select name="product_ids[]" class="form-control" multiple style="height:200px">
      @foreach($products as $product)
        <option value="{{ $product->id }}"
          {{ in_array($product->id, $selectedProductIds ?? []) ? 'selected' : '' }}>
          {{ $product->title }}
        </option>
      @endforeach
    </select>
    <small class="text-muted">Giữ Ctrl để chọn nhiều sản phẩm</small>
  </div>

  <div class="col-12 mb-3">
    <div class="custom-control custom-switch">
      <input type="hidden" name="is_active" value="0">
      <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1"
        {{ old('is_active', $promotion->is_active ?? true) ? 'checked' : '' }}>
      <label class="custom-control-label" for="is_active">Kích hoạt</label>
    </div>
  </div>
</div>
