@props(['placeholder' => __('admin.search_placeholder'), 'value' => ''])

<div class="row mb-3">
    <div class="col-12">
        <form action="" method="GET" class="search-form">
            <div class="input-group">
                <input type="text" name="s" id="search-input" class="form-control" placeholder="{{ $placeholder }}"
                    value="{{ $value }}" aria-describedby="search-button">
                <div class="input-group-append">
                    <button type="submit" id="search-button" class="btn btn-gradient-primary">
                        <i class="fas fa-search"></i>
                        {{ __('admin.search') }}
                    </button>
                    @if($value)
                        <a href="{{ route(Route::currentRouteName()) }}" class="btn btn-outline-secondary">
                            <i class="fas fa-times"></i>
                            {{ __('admin.clear') }}
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>
</div>

@once
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                // Handle search form submission with debounce
                const searchForm = document.querySelector('.search-form');
                const searchInput = document.querySelector('#search-input');

                if (searchForm && searchInput) {
                    let debounceTimer;

                    searchInput.addEventListener('input', function () {
                        clearTimeout(debounceTimer);
                        debounceTimer = setTimeout(() => {
                            searchForm.submit();
                        }, 500);
                    });

                    // Handle enter key
                    searchInput.addEventListener('keypress', function (e) {
                        if (e.key === 'Enter') {
                            clearTimeout(debounceTimer);
                            searchForm.submit();
                        }
                    });
                }
            });
        </script>
    @endpush
@endonce