@props(['type' => 'submit']) <!-- 'submit' là giá trị mặc định nếu không truyền vào -->

<button type="{{ $type }}" class="btn btn-gradient-primary px-4 btn-rounded float-right mt-0 mb-3">
    {{ __('admin.button.submit') }}
</button>