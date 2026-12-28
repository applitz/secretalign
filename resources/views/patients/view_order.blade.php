@extends('layouts.app_base_horizontal')


@section('content')

<div class="page-content">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box d-flex flex-column mt-3">
                <h4 class="page-title mb-0 font-size-18">Manage Orders</h4>

                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{url('/orders')}}">Orders</a></li>
                        <li class="breadcrumb-item active">See Order</li>
                    </ol>
                </div>

            </div>
        </div>
    </div>


    <div class="row">
        <div class="col-12">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row justify-content-between align-items-center">
                        <div class="col-md">
                            <h5 class="mb-2 mb-md-0">
                                Order #{{ $hashids->encode($order->id) }}
                            </h5>
                        </div>
                        <div class="col-auto">
                            <a class="btn btn-falcon-default btn-sm me-1 mb-2 mb-sm-0"
                                href="{{ Request()->url . '?view=print' }}"><span class="fas fa-print me-1"> </span>Print</a>
                        </div>
                    </div>
                </div>
            </div>
            @include('patients.partials.invoice')
        </div>
    </div>


</div>



@stop
