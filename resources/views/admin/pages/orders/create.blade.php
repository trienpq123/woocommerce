@extends('admin.layouts.dashboard')
@section('title', __('admin.orders.create'))
@once
@push('styles')
<link href="{{asset('admin/assets/plugins/select2/select2.min.css')}}" rel="stylesheet" type="text/css" />
<link href="{{asset('admin/assets/css/pages/orders.css')}}" rel="stylesheet" type="text/css" />
@endpush
@endonce
@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-body">
                <form action="{{ route('admin.orders.store') }}" method="post">
                    @csrf
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <!-- search product -->
                                <div class="box-search position-relative">
                                    <input type="text" class="form-control pl-4" id="search_product"
                                        placeholder="{{__('admin.orders.search_product')}}">
                                    <span class="search-icon position-absolute"><i class="dripicons-search"></i></span>
                                </div>
                                <div id="product_list" class="product_list position-absolute z-10 d-none">
                                    <ul>
                                        <li>
                                            <div class="product-item d-flex align-items-center gap-10">
                                                <div class="product-image" style="width: 48px; height: 48px;">
                                                    <img src="{{asset('admin/assets/images/products/1.jpg')}}" alt="" style="aspect-ratio:1/1; width: 100%;">
                                                </div>
                                                <div class="product-info">
                                                    <h4 class="text-truncate ">Product Name</h4>
                                                    <p>Price: $100</p>
                                                </div>
                                            </div>
                                        </li>
                                        <li class="disabled">
                                            <div class="product-item d-flex align-items-center gap-10">
                                                <div class="product-image" style="width: 48px; height: 48px;">
                                                    <img src="{{asset('admin/assets/images/products/1.jpg')}}" alt="" style="aspect-ratio:1/1; width: 100%;">
                                                </div>
                                                <div class="product-info">
                                                    <h4 class="text-truncate ">Product Name</h4>
                                                    <p>Price: $100</p>
                                                </div>
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <div class="form-group">
                                <table class="table" id="order-table">
                                    <thead>
                                        <tr>
                                            <th></th>
                                            <th>{{__('admin.orders.product')}}</th>
                                            <th>{{__('admin.orders.price')}}</th>
                                            <th>{{__('admin.orders.quantity')}}</th>
                                            <th>{{__('admin.orders.subtotal')}}</th>
                                            <th>{{__('admin.orders.action')}}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr class="nodata">
                                            <td colspan="6" class="text-center">
                                                <div>
                                                    <img src="{{asset('admin/assets/images/nodata.png')}}" alt="">
                                                    <p>{{__('admin.orders.no_data')}}</p>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-body">
                                    <h5>{{__('admin.orders.customer_info')}}</h5>
                                    <div class="form-group">
                                        <label>{{__('admin.orders.name')}}</label>
                                        <input type="text" class="form-control" name="name"
                                            placeholder="{{__('admin.orders.enter_your_name')}}">
                                        @error('name')
                                        <div class="text-danger">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="form-group">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <label class="mb-3">{{__('admin.orders.email')}}</label>
                                                <input type="text" class="form-control" name="email"
                                                    placeholder="{{__('admin.orders.enter_your_email')}}">
                                                @error('email')
                                                <div class="text-danger">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <label class="mb-3">{{__('admin.orders.phone')}}</label>
                                                <input type="text" class="form-control" name="phone"
                                                    placeholder="{{__('admin.orders.enter_your_phone')}}">
                                                @error('phone')
                                                <div class="text-danger">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <label class="mb-3">{{__('admin.orders.address')}}</label>
                                                <input type="text" class="form-control" name="address"
                                                    placeholder="{{__('admin.orders.enter_your_address')}}">
                                                @error('address')
                                                <div class="text-danger">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <label class="mb-3">{{__('admin.orders.note')}}</label>
                                                <textarea name="note" class="form-control"></textarea>
                                                @error('note')
                                                <div class="text-danger">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card">
                                <div class="card-body">
                                    <h5>{{__('admin.orders.order_info')}}</h5>
                                    <div class="form-group">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <label class="mb-3">{{__('admin.orders.payment_method')}}</label>
                                                <select class="form-control" name="payment_method">
                                                    @foreach ($payment_method as $method)
                                                    <option value="{{ $method->value }}">{{ $method->label() }}</option>
                                                    @endforeach
                                                </select>
                                                @error('payment_method')
                                                <div class="text-danger">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <label class="mb-3">{{__('admin.orders.payment_status')}}</label>
                                                <select class="form-control" name="payment_status">
                                                    @foreach ($payment_status as $status)
                                                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                                                    @endforeach
                                                </select>
                                                @error('payment_status')
                                                <div class="text-danger">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="row">
                                    <div class="col-md-12" id="total">
                                        <label class="mb-3">{{__('admin.orders.total')}}</label>
                                        <input hidden type="text" class="form-control" name="total" id="total-input"
                                            placeholder="{{__('admin.orders.enter_your_total')}}" value="0">
                                        <span  class="font-18"><b>0</b></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <x-button type="submit" />
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<footer class="footer text-center text-sm-left">
    &copy; 2019 Metrica <span class="text-muted d-none d-sm-inline-block float-right">Crafted with <i
            class="mdi mdi-heart text-danger"></i> by Mannatthemes</span>
</footer>
@endsection

@push('scripts')
<script src="{{asset('admin/assets/plugins/select2/select2.min.js')}}"></script>
<script src="{{asset('admin/assets/js/order.js')}}"></script>
<script>
    $(".select2").select2({
        width: '100%'
    });
</script>
@endpush