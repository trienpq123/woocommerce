@props(['messages'])

@if ($messages)
    <ul {{ $attributes->merge(['class' => 'text-small text-danger space-y-1 mt-2 list-unstyled']) }}>
        @foreach ((array) $messages as $message)
            <li class="list-unstyled">{{ $message }}</li>
        @endforeach
    </ul>
@endif
