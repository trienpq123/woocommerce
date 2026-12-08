@extends('admin.layouts.dashboard')
@section('title', 'Thông báo')
@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="mt-0 header-title">Tất cả thông báo</h4>
                        <button class="btn btn-sm btn-outline-secondary" id="btn-mark-all">
                            <i class="mdi mdi-check-all mr-1"></i> Đánh dấu tất cả đã đọc
                        </button>
                    </div>

                    <div class="list-group">
                        @forelse($notifications as $n)
                        <div class="list-group-item list-group-item-action d-flex align-items-start {{ $n->is_read ? '' : 'bg-light' }}"
                             id="notif-row-{{ $n->id }}">
                            <div class="mr-3 mt-1">
                                <span class="badge {{ $n->color }} p-2 rounded-circle">
                                    <i class="{{ $n->icon }} text-white"></i>
                                </span>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between">
                                    <strong class="{{ $n->is_read ? 'text-muted' : '' }}">{{ $n->title }}</strong>
                                    <small class="text-muted">{{ $n->created_at->diffForHumans() }}</small>
                                </div>
                                @if($n->body)
                                    <p class="mb-1 text-muted small">{{ $n->body }}</p>
                                @endif
                                @if($n->url)
                                    <a href="{{ $n->url }}" class="small text-primary">Xem chi tiết →</a>
                                @endif
                            </div>
                            <div class="ml-3 d-flex flex-column gap-1">
                                @if(!$n->is_read)
                                <button class="btn btn-xs btn-outline-success btn-read" data-id="{{ $n->id }}" title="Đánh dấu đã đọc">
                                    <i class="mdi mdi-check"></i>
                                </button>
                                @endif
                                <button class="btn btn-xs btn-outline-danger btn-delete" data-id="{{ $n->id }}" title="Xóa">
                                    <i class="mdi mdi-delete"></i>
                                </button>
                            </div>
                        </div>
                        @empty
                        <div class="text-center py-5 text-muted">
                            <i class="mdi mdi-bell-off mdi-48px d-block mb-2"></i>
                            Không có thông báo nào
                        </div>
                        @endforelse
                    </div>

                    <div class="mt-3">
                        {{ $notifications->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const csrfToken = $('meta[name="csrf-token"]').attr('content');
const baseUrl   = "{{ url('admin/notifications') }}";

$(document).on('click', '.btn-read', function () {
    const id = $(this).data('id');
    $.post(baseUrl + '/' + id + '/read', { _token: csrfToken }, function () {
        $('#notif-row-' + id).removeClass('bg-light');
        $('#notif-row-' + id + ' .btn-read').remove();
    });
});

$(document).on('click', '.btn-delete', function () {
    const id = $(this).data('id');
    if (!confirm('Xóa thông báo này?')) return;
    $.ajax({
        url: baseUrl + '/' + id,
        type: 'DELETE',
        data: { _token: csrfToken },
        success: function () { $('#notif-row-' + id).fadeOut(300, function () { $(this).remove(); }); }
    });
});

$('#btn-mark-all').on('click', function () {
    $.post("{{ route('admin.notifications.read-all') }}", { _token: csrfToken }, function () {
        $('.list-group-item').removeClass('bg-light');
        $('.btn-read').remove();
        toastr.success('Đã đánh dấu tất cả đã đọc');
    });
});
</script>
@endpush
