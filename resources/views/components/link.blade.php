@props(['href', 'target' => '_self', 'value', 'class' => ''])

<a href="{{ $href }}" target="{{ $target }}" class="text-blue-600 hover:underline focus:outline-none font-medium text-sm {{ $class }}">{{ $value }}</a>