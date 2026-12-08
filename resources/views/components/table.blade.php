@once
    @push('styles')
        <link href="{{ asset('admin/assets/plugins/sweet-alert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css">
    @endpush
@endonce
<div class="table-responsive dash-social">
    <table id="datatable" class="table">
        <thead>
            <tr>
                @foreach ($columns as $column)
                    <th>{{ ucfirst(str_replace('_', ' ', $column['label'])) }}</th>
                @endforeach
            </tr>
        </thead>

        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($columns as $column)
                        <td>
                            @if(isset($column['render']) && $column['render'])
                                {!! is_array($row[$column['field']]) || is_object($row[$column['field']]) ? json_encode($row[$column['field']]) : $row[$column['field']] !!}
                            @else
                                {{ is_array($row[$column['field']]) || is_object($row[$column['field']]) ? json_encode($row[$column['field']]) : ($row[$column['field']] ?? '') }}
                            @endif
                        </td>
                    @endforeach
                    <td class="position-static">
                        <div class="dropdown d-inline-block float-right">
                            <a class="nav-link dropdown-toggle arrow-none" id="dLabel8" data-toggle="dropdown" href="#"
                                role="button" aria-haspopup="false" aria-expanded="false">
                                <i class="fas fa-ellipsis-v font-20 text-muted"></i>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right" aria-labelledby="dLabel8">
                                <!-- check has modal then render button -->
                                @if(isset($row['modal']) && $row['modal'])
                                    <button class="dropdown-item" data-id="{{ $row['id'] }}" data-toggle="modal"
                                        data-action="{{ $row['edit_url'] }}"
                                        data-target="{{$row['modal']}}">{{__('admin.edit')}}</button>
                                @else
                                    <a class="dropdown-item" href="{{$row['edit_url']}}">{{__('admin.edit')}}</a>
                                @endif
                                <a class="dropdown-item delete-item" data-id="{{ $row['id'] }}"
                                    data-route="{{$row['delete_url']}}"
                                    href="javascript:void(0);">{{__('admin.delete')}}</a>
                            </div>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($columns) }}" class="text-center">
                        {{ __('admin.no_data_found') }}
                    </td>
                </tr>
            @endforelse
            {{-- show pagination --}}
        </tbody>
        <tfoot>
            <tr>
                <th colspan="{{ count($columns) }}">
                    {{ $rows->links() }}
                </th>
            </tr>
        </tfoot>
    </table>
</div>

@once
    @push('scripts')
        <script src="{{ asset('admin/assets/plugins/sweet-alert2/sweetalert2.min.js') }}"></script>
        <script src="{{ asset('admin/assets/pages/jquery.sweet-alert.init.js')}}"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                // Initialize delete functionality
                const deleteButtons = document.querySelectorAll('.delete-item');
                deleteButtons.forEach(button => {
                    button.addEventListener('click', function (e) {
                        e.preventDefault();
                        const deleteUrl = this.dataset.route;
                        const itemId = this.dataset.id;
                        console.log(deleteUrl, itemId);
                        Swal.fire({
                            title: 'Are you sure?',
                            text: "You won't be able to revert this!",
                            showCancelButton: true,
                            confirmButtonColor: '#d33',
                            cancelButtonColor: '#3085d6',
                            confirmButtonText: 'Yes, delete it!',
                            cancelButtonText: "Hủy",
                            confirmButtonClass: 'btn-danger',
                        }).then((result) => {
                            if (result.value) {
                                $.ajax({
                                    type: "DELETE",
                                    url: deleteUrl,
                                    data: { _token: '{{ csrf_token() }}', _method: 'DELETE' },
                                    success: function (response) {
                                        console.log(response);
                                        if (response.status == 200) {
                                            Swal.fire(
                                                'Deleted!',
                                                'Item has been deleted successfully.',
                                                'success'
                                            ).then(() => {
                                                window.location.reload();
                                            });
                                        }
                                    },
                                    error: function (xhr, status, error) {
                                        console.log(error, xhr);
                                        if (xhr.status == 403) {
                                            Swal.fire(
                                                'Error!',
                                                'You do not have permission to delete this item.',
                                                'error'
                                            );
                                        } else {
                                            Swal.fire(
                                                'Error!',
                                                'Something went wrong while deleting.',
                                                'error'
                                            );
                                        }
                                    }
                                });
                            }
                        });
                    });
                });
            });
        </script>
    @endpush
@endonce