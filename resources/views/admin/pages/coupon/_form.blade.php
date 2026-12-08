<div class="row">
  <div class="col-md-6 mb-3">
    <label class="font-weight-bold">Mã giảm giá <span class="text-danger">*</span></label>
    <input type="text" name="code" class="form-control @error('code') is-invalid @enderror"
      value="{{ old('code', $coupon->code ?? '') }}" placeholder="VD: SALE20" style="text-transform:uppercase">
    @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>

  <div class="col-md-6 mb-3">
    <label class="font-weight-bold">Loại giảm giá <span class="text-danger">*</span></label>
    <select name="type" id="coupon-type" class="form-control @error('type') is-invalid @enderror">
      <option value="percent" {{ old('type', $coupon->type?->value ?? '') === 'percent' ? 'selected' : '' }}>Phần trăm (%)</option>
      <option value="fixed" {{ old('type', $coupon->type?->value ?? '') === 'fixed' ? 'selected' : '' }}>Số tiền cố định (₫)</option>
      <option value="free_ship" {{ old('type', $coupon->type?->value ?? '') === 'free_ship' ? 'selected' : '' }}>Miễn phí vận chuyển</option>
    </select>
    @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>

  <div class="col-md-6 mb-3" id="value-field">
    <label class="font-weight-bold">Giá trị <span class="text-danger">*</span></label>
    <input type="number" name="value" class="form-control @error('value') is-invalid @enderror"
      value="{{ old('value', $coupon->value ?? 0) }}" min="0" step="0.01">
    <small class="form-text text-muted" id="value-hint">
      @if(($coupon->type?->value ?? '') === 'percent') Nhập phần trăm giảm (VD: 10 cho 10%) @else Nhập số tiền giảm (VNĐ) @endif
    </small>
    @error('value')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>

  <div class="col-md-6 mb-3">
    <label class="font-weight-bold">Đơn hàng tối thiểu (₫)</label>
    <input type="number" name="min_order_amount" class="form-control"
      value="{{ old('min_order_amount', $coupon->min_order_amount ?? 0) }}" min="0" placeholder="0">
    <small class="form-text text-muted">Đơn hàng phải đạt giá trị tối thiểu để áp dụng mã</small>
  </div>

  <div class="col-md-6 mb-3">
    <label class="font-weight-bold">Giảm tối đa (₫)</label>
    <input type="number" name="max_discount" class="form-control"
      value="{{ old('max_discount', $coupon->max_discount ?? '') }}" min="0" placeholder="Không giới hạn">
    <small class="form-text text-muted">Giới hạn số tiền giảm tối đa (áp dụng cho loại phần trăm)</small>
  </div>

  <div class="col-md-6 mb-3">
    <label class="font-weight-bold">Giới hạn sử dụng</label>
    <input type="number" name="usage_limit" class="form-control"
      value="{{ old('usage_limit', $coupon->usage_limit ?? '') }}" min="1" placeholder="Không giới hạn">
  </div>

  <div class="col-md-6 mb-3">
    <label class="font-weight-bold">Giới hạn mỗi user</label>
    <input type="number" name="per_user_limit" class="form-control"
      value="{{ old('per_user_limit', $coupon->per_user_limit ?? 1) }}" min="1">
  </div>

  <div class="col-md-6 mb-3">
    <label class="font-weight-bold">Ngày bắt đầu</label>
    <input type="datetime-local" name="starts_at" class="form-control"
      value="{{ old('starts_at', isset($coupon->starts_at) ? $coupon->starts_at->format('Y-m-d\TH:i') : '') }}">
  </div>

  <div class="col-md-6 mb-3">
    <label class="font-weight-bold">Ngày hết hạn</label>
    <input type="datetime-local" name="expires_at" class="form-control"
      value="{{ old('expires_at', isset($coupon->expires_at) ? $coupon->expires_at->format('Y-m-d\TH:i') : '') }}">
  </div>

  <div class="col-12 mb-3">
    <label class="font-weight-bold">Mô tả</label>
    <textarea name="description" class="form-control" rows="2">{{ old('description', $coupon->description ?? '') }}</textarea>
  </div>

  {{-- ─── PHẠM VI ÁP DỤNG ─────────────────────────────────────── --}}
  <div class="col-12">
    <hr>
    <h5 class="mb-3"><i class="fas fa-bullseye"></i> Phạm vi áp dụng</h5>
    <p class="text-muted mb-3">Để trống nếu muốn áp dụng cho tất cả sản phẩm/user.</p>
  </div>

  <div class="col-md-6 mb-3">
    <label class="font-weight-bold">Áp dụng cho sản phẩm</label>
    <select name="product_ids[]" class="form-control" multiple size="6">
      @foreach($products as $product)
        <option value="{{ $product->id }}"
          {{ (collect(old('product_ids', $coupon->product_ids ?? []))->contains($product->id)) ? 'selected' : '' }}>
          {{ $product->title }}
        </option>
      @endforeach
    </select>
    <small class="form-text text-muted">Giữ Ctrl/Cmd để chọn nhiều sản phẩm</small>
  </div>

  <div class="col-md-6 mb-3">
    <label class="font-weight-bold">Áp dụng cho danh mục</label>
    <select name="category_ids[]" class="form-control" multiple size="6">
      @foreach($categories as $category)
        <option value="{{ $category->id }}"
          {{ (collect(old('category_ids', $coupon->category_ids ?? []))->contains($category->id)) ? 'selected' : '' }}>
          {{ $category->name }}
        </option>
      @endforeach
    </select>
    <small class="form-text text-muted">Giữ Ctrl/Cmd để chọn nhiều danh mục</small>
  </div>

  <div class="col-md-6 mb-3">
    <label class="font-weight-bold">Áp dụng cho user cụ thể</label>
    <select name="user_ids[]" class="form-control" multiple size="6">
      @foreach($users as $user)
        <option value="{{ $user->id }}"
          {{ (collect(old('user_ids', $coupon->user_ids ?? []))->contains($user->id)) ? 'selected' : '' }}>
          {{ $user->first_name }} {{ $user->last_name }} ({{ $user->email }})
        </option>
      @endforeach
    </select>
    <small class="form-text text-muted">Giữ Ctrl/Cmd để chọn nhiều user</small>
  </div>

  <div class="col-md-6 mb-3">
    <label class="font-weight-bold">Áp dụng theo vai trò</label>
    <select name="user_role" class="form-control">
      <option value="">-- Tất cả vai trò --</option>
      <option value="customer" {{ old('user_role', $coupon->user_role ?? '') === 'customer' ? 'selected' : '' }}>Khách hàng thường</option>
      <option value="vip" {{ old('user_role', $coupon->user_role ?? '') === 'vip' ? 'selected' : '' }}>Khách hàng VIP</option>
    </select>
    <small class="form-text text-muted">Chỉ user có vai trò này mới dùng được mã</small>
  </div>

  <div class="col-12 mb-3">
    <div class="custom-control custom-switch">
      <input type="hidden" name="is_active" value="0">
      <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1"
        {{ old('is_active', $coupon->is_active ?? true) ? 'checked' : '' }}>
      <label class="custom-control-label" for="is_active">Kích hoạt</label>
    </div>
  </div>
</div>

<script>
document.getElementById('coupon-type').addEventListener('change', function() {
    document.getElementById('value-field').style.display = this.value === 'free_ship' ? 'none' : '';
    const hint = document.getElementById('value-hint');
    if (this.value === 'percent') {
        hint.textContent = 'Nhập phần trăm giảm (VD: 10 cho 10%)';
    } else if (this.value === 'fixed') {
        hint.textContent = 'Nhập số tiền giảm (VNĐ)';
    }
});

// Trigger on load
document.getElementById('coupon-type').dispatchEvent(new Event('change'));
</script>
