<div class="card">
    <div class="card-body">
        <h5 class="card-title">{{ $title }}</h5>
        <div class="card-text">
            <p class="text-3xl font-bold">{{ number_format($data['data']['total'], 0, ',', '.') }}₫</p>
            <p class="text-sm text-gray-500">Tổng doanh thu</p>
        </div>
    </div>
</div>