<ul class="absolute left-0 mt-0 w-48 bg-white border border-gray-200 rounded-xl shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible z-50 transition-all duration-300 origin-top {{ $class }}">
    @foreach($menu as $child)
    <li class="relative">
        <a href="#" class="block px-4 py-3 text-gray-700 hover:bg-red-50 hover:text-red-600 transition-colors duration-200 rounded-t-xl">{{$child['label']}}</a>
        @if($child['children'])
            <x-drop-down-menu :menu="$child['children']" :class="'level-' . $level + 1" />
        @endif
    </li>
    @endforeach
</ul>