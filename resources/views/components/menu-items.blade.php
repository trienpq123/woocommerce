<li class="dd-item dd3-item" data-id="{{ $item['id'] }}">
    <div class="dd-handle dd3-handle"></div>
    <div class="dd3-content" data-url="{{ $item['link'] }}">
        <span>{{ $item['label'] }}</span>
        <div class="item-actions">
            <button type="button" class="btn btn-sm btn-info edit-item"
                data-label="{{ $item['label'] }}"
                data-url="{{ $item['link'] }}"
                data-id="{{ $item['id'] }}"
                data-icon="{{ $item['icon'] }}"
                data-target="{{ $item['target'] }}"
                data-parent-id="{{ $item['parent_id'] }}"
                data-order="{{ $item['order'] }}"
                data-status="{{ $item['status'] }}"
                data-layout="{{ $item['layout'] instanceof \App\Enums\MenuItemLayout ? $item['layout']->value : $item['layout'] }}"
                data-type="{{ $item['type'] instanceof \App\Enums\MenuItemTypes ? $item['type']->value : $item['type'] }}"
            >
                <i class="fas fa-edit"></i>
            </button>
            <button type="button" class="btn btn-sm btn-danger delete-item" data-id="{{ $item['id'] }}">
                <i class="fas fa-trash"></i>
            </button>
        </div>
    </div>
    @if(!empty($item['children']))
        <ol class="dd-list">
            @foreach ($item['children'] as $child)
                @include('components.menu-items', ['item' => $child])
            @endforeach
        </ol>
    @endif
</li>
