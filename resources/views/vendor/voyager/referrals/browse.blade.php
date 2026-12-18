@extends('voyager::master')

@php  $access = new App\Referral(); @endphp
@can('browse',$access)

    @section('css')
    <style>
        .referrals-table {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .referrals-table thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .referrals-table thead th {
            font-weight: 600;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 0.5px;
            padding: 15px 12px;
            border: none;
        }
        
        .referrals-table tbody tr {
            transition: all 0.3s ease;
            border-bottom: 1px solid #e9ecef;
        }
        
        .referrals-table tbody tr:hover {
            background-color: #f8f9fa;
            transform: translateX(2px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .referrals-table tbody td {
            padding: 15px 12px;
            vertical-align: middle;
        }
        
        .ledger-amount {
            font-weight: 700;
            font-size: 15px;
            padding: 8px 12px;
            border-radius: 6px;
            display: inline-block;
            min-width: 100px;
            text-align: center;
        }
        
        .ledger-positive {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
            box-shadow: 0 2px 4px rgba(40, 167, 69, 0.2);
        }
        
        .ledger-negative {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
            box-shadow: 0 2px 4px rgba(220, 53, 69, 0.2);
        }
        
        .ledger-zero {
            background: linear-gradient(135deg, #e2e3e5 0%, #d6d8db 100%);
            color: #383d41;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
            justify-content: flex-end;
        }
        
        .action-buttons .btn {
            border-radius: 6px;
            transition: all 0.3s ease;
            font-weight: 500;
        }
        
        .action-buttons .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        
        .referral-name {
            font-weight: 600;
            color: #495057;
        }
        
        .referral-email {
            color: #6c757d;
        }
        
        .referral-phone {
            color: #6c757d;
        }
        
        /* Dashboard Cards */
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .dashboard-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: linear-gradient(180deg, var(--card-color-start) 0%, var(--card-color-end) 100%);
        }
        
        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
        
        .dashboard-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 15px;
        }
        
        .dashboard-card-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            background: linear-gradient(135deg, var(--card-color-start) 0%, var(--card-color-end) 100%);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }
        
        .dashboard-card-title {
            font-size: 14px;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            margin: 0;
        }
        
        .dashboard-card-value {
            font-size: 32px;
            font-weight: 700;
            color: #2c3e50;
            margin: 10px 0;
            line-height: 1.2;
        }
        
        .dashboard-card-footer {
            font-size: 12px;
            color: #95a5a6;
            margin-top: 10px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .card-commission {
            --card-color-start: #3498db;
            --card-color-end: #2980b9;
        }
        
        .card-payout {
            --card-color-start: #e74c3c;
            --card-color-end: #c0392b;
        }
        
        .card-balance {
            --card-color-start: #27ae60;
            --card-color-end: #229954;
        }
        
        .card-balance-negative {
            --card-color-start: #e67e22;
            --card-color-end: #d35400;
        }
        
        @media (max-width: 768px) {
            .dashboard-cards {
                grid-template-columns: 1fr;
                gap: 15px;
            }
        }
    </style>
    @endsection

    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Referrals
                </p>
                @can('add',$access)
                <a href="{{url("admin/referrals/create")}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>Add New</span>
                </a>
                    @endcan
            </div>
            <div class="col-md-5" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>
    @endsection
    @section('content')

        <div class="container-fluid">

            <div class="page-content browse container-fluid">
                <!-- Dashboard Cards -->
                <div class="dashboard-cards">
                    <div class="dashboard-card card-commission">
                        <div class="dashboard-card-header">
                            <div>
                                <p class="dashboard-card-title">Total Commission</p>
                                <div class="dashboard-card-value">
                                    ${{number_format($totalCommission ?? 0)}}
                                </div>
                            </div>
                            <div class="dashboard-card-icon">
                                <i class="voyager-trophy"></i>
                            </div>
                        </div>
                        <div class="dashboard-card-footer">
                            <i class="voyager-trending-up"></i>
                            <span>All time commission earned</span>
                        </div>
                    </div>
                    
                    <div class="dashboard-card card-payout">
                        <div class="dashboard-card-header">
                            <div>
                                <p class="dashboard-card-title">Total Payout</p>
                                <div class="dashboard-card-value">
                                    ${{number_format($totalPayout ?? 0)}}
                                </div>
                            </div>
                            <div class="dashboard-card-icon">
                                <i class="voyager-dollar"></i>
                            </div>
                        </div>
                        <div class="dashboard-card-footer">
                            <i class="voyager-trending-down"></i>
                            <span>Total amount paid out</span>
                        </div>
                    </div>
                    
                    <div class="dashboard-card {{($totalBalance ?? 0) >= 0 ? 'card-balance' : 'card-balance-negative'}}">
                        <div class="dashboard-card-header">
                            <div>
                                <p class="dashboard-card-title">Total Balance</p>
                                <div class="dashboard-card-value">
                                    ${{number_format($totalBalance ?? 0)}}
                                </div>
                            </div>
                            <div class="dashboard-card-icon">
                                <i class="voyager-wallet"></i>
                            </div>
                        </div>
                        <div class="dashboard-card-footer">
                            <i class="voyager-list"></i>
                            <span>Remaining balance</span>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-bordered">
                            <div class="panel-body">
                                <div class="table-responsive">
                                    <table class="table table-hover tablemain referrals-table"
                                           style="width: 100% !important;">
                                        <thead>
                                        <tr>
                                            <th><i class="voyager-person"></i> Name</th>
                                            <th><i class="voyager-mail"></i> Email</th>
                                            <th><i class="voyager-phone"></i> Phone</th>
                                            <th><i class="voyager-trophy"></i> Commission</th>
                                            <th><i class="voyager-dollar"></i> Payout</th>
                                            <th><i class="voyager-wallet"></i> Balance</th>
                                            <th class="text-right"><i class="voyager-tools"></i> Actions</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @foreach($referrals as $referral)
                                            @php
                                                $ledger = $referral->ledger ?? 0;
                                                $ledgerClass = $ledger > 0 ? 'ledger-positive' : ($ledger < 0 ? 'ledger-negative' : 'ledger-zero');
                                            @endphp
                                            <tr>
                                                <td>
                                                    <span class="referral-name">{{$referral->name}}</span>
                                                </td>
                                                <td>
                                                    <span class="referral-email">{{$referral->email ?? '-'}}</span>
                                                </td>
                                                <td>
                                                    <span class="referral-phone">{{$referral->phone ?? '-'}}</span>
                                                </td>
                                                <td>
                                                    <span style="font-weight: 600; color: #3498db;">
                                                        ${{number_format($referral->commission ?? 0)}}
                                                    </span>
                                                </td>
                                                <td>
                                                    <span style="font-weight: 600; color: #e74c3c;">
                                                        ${{number_format($referral->payout ?? 0)}}
                                                    </span>
                                                </td>
                                                <td>
                                                    @php
                                                        $balance = $referral->balance ?? 0;
                                                        $balanceClass = $balance > 0 ? 'ledger-positive' : ($balance < 0 ? 'ledger-negative' : 'ledger-zero');
                                                    @endphp
                                                    <span class="ledger-amount {{$balanceClass}}">
                                                        ${{number_format($balance)}}
                                                    </span>
                                                </td>
                                                <td class="no-sort no-click bread-actions text-right">
                                                    <div class="action-buttons">
                                                        <a href="{{url("/admin/referrals/$referral->id")}}" title="View" class="btn btn-sm btn-warning view">
                                                            <i class="voyager-eye"></i> <span class="hidden-xs hidden-sm">View</span>
                                                        </a>
                                                        @can('edit',$access)
                                                        <a href="{{url("/admin/referrals/$referral->id/edit")}}" title="Edit" class="btn btn-sm btn-primary edit">
                                                            <i class="voyager-edit"></i> <span class="hidden-xs hidden-sm">Edit</span>
                                                        </a>
                                                        @endcan
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>

                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endsection
    @section('javascript')

        <script>
            $(document).ready(function () {
                $(".tablemain").DataTable({
                    "order": false,
                    "pageLength": 25
                })
            })

        </script>

    @endsection
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
