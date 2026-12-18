@extends('voyager::master')
@php  $customerset=App\Models\UsCustomer::first(); @endphp
@can('read',$customerset)

    @section('page_header')
        <h1 class="page-title">
            <i class=""></i> {{ __('voyager::generic.viewing') }}
        </h1>
        <style>
            .press-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 30px;
                font-family: Arial, sans-serif;
            }
            .press-table th, .press-table td {
                border: 1px solid #ddd;
                padding: 8px;
                text-align: center;
                vertical-align: middle;
            }
            .press-table th {
                background-color: #343a40;
                color: white;
            }
            .press-table caption {
                font-size: 1.3rem;
                font-weight: bold;
                margin: 10px 0;
                color: #007bff;
            }
            .finishing-header {
                background-color: #f2f2f2;
                font-weight: bold;
                color: #333;
            }
        </style>



    @stop

    @section('content')
{{--        @dd($data)--}}
        @foreach ($data as $pressName => $finishingOptions)

            <table class="press-table">
                <thead>
                <tr class="finishing-header">
                    <th colspan="{{count($sheetGroupHeading[$pressName]) + 1}}">{{ $pressName }}</th>
                </tr>

                <tr>
                    <th></th>
                    @foreach($sheetGroupHeading[$pressName] as $heading)
                        <th>{{$heading}}</th>
                    @endforeach
                </tr>
                </thead>
                @foreach ($finishingOptions as $finishingType => $priceBrackets)

                    <tbody>

                        <tr>
                            <td>{{ $finishingType }}</td>
                            @foreach($sheetGroupHeading[$pressName] as $heading)
                                @if(@$priceBrackets[$heading])

                                <td>{{$priceBrackets[$heading]}}</td>
                            @endif
                            @endforeach
                        </tr>
                    </tbody>
                @endforeach
            </table>
        @endforeach
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')
    <script>

    </script>
@stop
