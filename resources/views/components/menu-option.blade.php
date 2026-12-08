@foreach ($items as $item)
    <option value="{{ $item['id'] ?? '' }}" {{ isset($selected) && $selected == $item['id'] ? 'selected' : '' }}>
        {{ str_repeat('--', $level ?? 0) }} {{ $item['label'] ?? '' }}
    </option>
    @if (!empty($item['children']))
        <x-menu-option
            :items="$item['children']"
            :level="($level ?? 0) + 1"
            :selected="$selected ?? null"
        />
    @endif
@endforeach
