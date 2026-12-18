@extends('voyager::master')

@section('page_title', 'New Support Ticket')

@section('page_header')
    <div class="container-fluid">
        <p class="page-title"><i class="voyager-plus"></i> Create Support Ticket</p>
        <a href="{{ route('voyager.support-tickets.index') }}" class="btn btn-default">
            <i class="voyager-angle-left"></i> Back to tickets
        </a>
    </div>
@stop

@section('content')
    <div class="page-content container-fluid">
        <div class="panel panel-bordered">
            <div class="panel-body">
                <form action="{{ route('voyager.support-tickets.store') }}" method="post" class="st-firebase-attachment-form">
                    @csrf
                    <div class="form-group">
                        <label>Subject <span class="text-danger">*</span></label>
                        <input type="text" name="subject" class="form-control" value="{{ old('subject') }}" required maxlength="255">
                    </div>
                    <div class="form-group">
                        <label>Priority <span class="text-danger">*</span></label>
                        <select name="priority" class="form-control" required>
                            @foreach($priorities as $priority)
                                <option value="{{ $priority }}" {{ old('priority', 'MEDIUM') === $priority ? 'selected' : '' }}>{{ $priority }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Module</label>
                        <select name="module" class="form-control">
                            <option value="">Select module (optional)</option>
                            @foreach(supportTicketModules() as $module)
                                <option value="{{ $module }}" {{ old('module') === $module ? 'selected' : '' }}>{{ $module }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Description <span class="text-danger">*</span></label>
                        <textarea name="description" class="form-control" rows="8" required minlength="10">{{ old('description') }}</textarea>
                        <small class="text-muted">Minimum 10 characters.</small>
                    </div>
                    <div class="form-group">
                        <label>Attachments</label>
                        @include('vendor.voyager.support-tickets.firebase-attachments', [
                            'firebaseDir' => 'support-tickets/new/' . auth()->id(),
                        ])
                        <small class="text-muted">Files upload directly to Firebase from your browser. Up to 5 files, 10 MB each.</small>
                    </div>
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul style="margin: 0;">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <button type="submit" class="btn btn-success">
                        <i class="voyager-check"></i> Submit Ticket
                    </button>
                </form>
            </div>
        </div>
    </div>
@stop
