<div class="card">
    <div class="card-body">
        <h5 class="card-title">{{ $title }}</h5>
        <div class="card-text">
            <canvas id="articlesLast7DaysChart"></canvas>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('articlesLast7DaysChart').getContext('2d');
        const chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: @json($data['data']['label'] ?? []),
                datasets: [{
                    label: 'Số bài viết',
                    data: @json($data['data']['data'] ?? []),
                    borderColor: 'rgb(75, 192, 192)',
                    tension: 0.1
                }]
            },
            options: {
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
    });
</script>