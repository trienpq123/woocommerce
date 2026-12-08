    @foreach ($filters as $filter)
    <div class="mb-6">
        <h3 class="font-semibold text-gray-700 mb-3 flex items-center">
            <i class="fas fa-tag text-red-500 mr-2"></i> {{ $filter['title'] }}
        </h3>
        <ul class="space-y-2 text-gray-600 text-sm">
            @foreach ($filter['data'] as $data)
            <li>
                <x-dynamic-component :component="'users.filters.types.'.$filter['type']" :name="$filter['name']" :value="$data->value" :label="$data->name" />
            </li>
            @endforeach
        </ul>
    </div>
    @endforeach