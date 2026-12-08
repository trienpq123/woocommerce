@if ($paginator->hasPages())
    <div class="flex justify-center items-center space-x-2 mt-8">
        {{-- Previous Page Link --}}
        @if ($paginator->onFirstPage())
            <span class="pagination-link px-4 py-2 rounded-lg border border-gray-300 text-gray-400 cursor-not-allowed">Trước</span>
        @else
            <a onclick="window.location.href='{{ $paginator->previousPageUrl() }}'" class="pagination-link px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-100 cursor-pointer">Trước</a>
        @endif

        {{-- Pagination Elements --}}
        @foreach ($elements as $element)
            {{-- "Three Dots" Separator --}}
            @if (is_string($element))
                <span class="text-gray-500">{{ $element }}</span>
            @endif

            {{-- Array Of Links --}}
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="pagination-link px-4 py-2 rounded-lg border border-blue-500 bg-blue-500 text-white">{{ $page }}</span>
                    @else
                        <a onclick="window.location.href='{{ $url }}'" class="pagination-link px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-100 cursor-pointer">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- Next Page Link --}}
        @if ($paginator->hasMorePages())
            <a onclick="window.location.href='{{ $paginator->nextPageUrl() }}'" class="pagination-link px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-100 cursor-pointer">Sau</a>
        @else
            <span class="pagination-link px-4 py-2 rounded-lg border border-gray-300 text-gray-400 cursor-not-allowed">Sau</span>
        @endif
    </div>
@endif
