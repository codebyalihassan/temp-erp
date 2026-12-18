@extends('voyager::master')

@section('page_title', 'Spell Check Log Details')

@section('page_header')
    <style>
        .info-card {
            border-left: 4px solid #17a2b8;
            margin-bottom: 20px;
        }
        .error-card {
            border-left: 4px solid #dc3545;
        }
        .success-card {
            border-left: 4px solid #28a745;
        }
        .text-preview {
            max-height: 400px;
            overflow-y: auto;
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #dee2e6;
            white-space: pre-wrap;
            word-wrap: break-word;
            font-family: 'Courier New', monospace;
            font-size: 14px;
        }
        .stat-badge {
            font-size: 16px;
            padding: 8px 15px;
        }
        /* Spell check highlight - same as /spell-checkers page */
        .spell-error-text {
            animation: spellBlink 1.5s ease-in-out infinite;
            font-weight: bold;
            padding: 2px 4px;
            border-radius: 3px;
        }
        @keyframes spellBlink {
            0% { color: #d504d5; background-color: rgba(213, 4, 213, 0.2); opacity: 1; }
            25% { color: #ff0000; background-color: rgba(255, 0, 0, 0.3); opacity: 0.8; }
            50% { color: #ff6b00; background-color: rgba(255, 107, 0, 0.3); opacity: 0.6; }
            75% { color: #ff0000; background-color: rgba(255, 0, 0, 0.3); opacity: 0.8; }
            100% { color: #d504d5; background-color: rgba(213, 4, 213, 0.2); opacity: 1; }
        }
        .grammar-errors-table .table { background: white; width: 100%; }
        .grammar-errors-table thead th { background: #ffeb3b; color: #333; padding: 10px; }
    </style>
@stop

@section('content')
    @php
        $requestData = $log->request_data ?? [];
        $bounds = $requestData['bounds'] ?? [];
        $sentences = $requestData['sentences'] ?? [];
        $grammarSentences = $requestData['grammar_sentences'] ?? [];
        $misspelledWords = [];
        foreach ($bounds as $boxKey => $box) {
            if (!is_array($box)) continue;
            $idx = strpos($boxKey, '&');
            if ($idx === false) continue;
            $word = substr($boxKey, $idx + 1);
            $spellCheck = $box['spell_check'] ?? 1;
            if ($spellCheck != 1) {
                $sug = $box['suggestions'] ?? 'None';
                $misspelledWords[] = [
                    'word' => $word,
                    'suggestions' => is_array($sug) ? implode(', ', $sug) : (string)$sug,
                ];
            }
        }
        usort($misspelledWords, function ($a, $b) { return strlen($b['word']) - strlen($a['word']); });
        $highlightedText = $log->extracted_text ?? '';
        if ($highlightedText !== '' && count($misspelledWords) > 0) {
            $highlightedText = e($highlightedText);
            foreach ($misspelledWords as $item) {
                $word = preg_quote($item['word'], '/');
                $suggestions = e($item['suggestions']);
                $highlightedText = preg_replace_callback(
                    '/\b' . $word . '\b/ui',
                    function ($m) use ($suggestions) {
                        return '<span class="spell-error-text" title="Suggestions: ' . $suggestions . '">' . e($m[0]) . '</span>';
                    },
                    $highlightedText
                );
            }
        } else {
            $highlightedText = e($highlightedText);
        }
        $grammarErrorsList = [];
        if (is_array($grammarSentences) && count($grammarSentences) > 0 && is_array($sentences) && count($sentences) > 0) {
            foreach ($sentences as $index => $sentence) {
                $sentenceNum = $index + 1;
                $grammarData = $grammarSentences[$sentenceNum] ?? $grammarSentences[(string)$sentenceNum] ?? null;
                $hasError = $grammarData && isset($grammarData['grammar_error']) &&
                    $grammarData['grammar_error'] !== null && $grammarData['grammar_error'] !== '' &&
                    strtolower($grammarData['grammar_error']) !== 'null';
                if ($hasError) {
                    $grammarErrorsList[] = [
                        'text' => $sentence,
                        'error' => $grammarData['grammar_error'],
                        'suggestions' => $grammarData['grammar_suggestions'] ?? [],
                    ];
                }
            }
        }
        foreach ($bounds as $boxKey => $box) {
            if (!is_array($box)) continue;
            $grammarError = $box['grammar_error'] ?? null;
            if ($grammarError === null || $grammarError === '' || strtolower($grammarError) === 'null') continue;
            $idx = strpos($boxKey, '&');
            $word = $idx !== false ? substr($boxKey, $idx + 1) : $boxKey;
            $already = collect($grammarErrorsList)->contains(function ($item) use ($word) {
                return isset($item['text']) && strpos($item['text'], $word) !== false;
            });
            if (!$already) {
                $grammarErrorsList[] = [
                    'text' => $word,
                    'error' => $grammarError,
                    'suggestions' => $box['grammar_suggestions'] ?? [],
                ];
            }
        }
    @endphp
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-heading" style="background-color: #17a2b8; color: white;">
                        <h3 class="panel-title">
                            <i class="voyager-info-circled"></i> Spell Check Log Details - #{{ $log->id }}
                            <a href="{{ url()->previous() }}" class="btn btn-sm btn-default pull-right" style="margin-top: -5px;">
                                <i class="voyager-arrow-left"></i> Back
                            </a>
                        </h3>
                    </div>
                    <div class="panel-body">
                        <!-- Log Information -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card info-card">
                                    <div class="card-header bg-primary text-white">
                                        <h5><i class="voyager-info-circled"></i> Log Information</h5>
                                    </div>
                                    <div class="card-body">
                                        <table class="table table-bordered">
                                            <tr>
                                                <th width="40%">Log ID:</th>
                                                <td><strong>#{{ $log->id }}</strong></td>
                                            </tr>
                                            <tr>
                                                <th>Date & Time:</th>
                                                <td>{{ $log->created_at ? date('m-d-Y H:i:s', strtotime($log->created_at)) : 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Status:</th>
                                                <td>
                                                    @if($log->status == 'success')
                                                        <span class="badge badge-success stat-badge">Success</span>
                                                    @elseif($log->status == 'error')
                                                        <span class="badge badge-danger stat-badge">Error</span>
                                                    @else
                                                        <span class="badge badge-warning stat-badge">{{ ucfirst($log->status ?? 'Unknown') }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            <tr>
                                                <th>Artwork ID:</th>
                                                <td>{{ $log->artwork_id ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Artwork Ref:</th>
                                                <td>
                                                    @if($log->artwork_ref)
                                                        <a href="{{ url('admin/pdfs') }}?search={{ $log->artwork_ref }}" target="_blank">
                                                            {{ $log->artwork_ref }}
                                                        </a>
                                                    @else
                                                        N/A
                                                    @endif
                                                </td>
                                            </tr>
                                            <tr>
                                                <th>User:</th>
                                                <td>
                                                    @if($log->user)
                                                        {{ $log->user->name }} ({{ $log->user->email }})
                                                    @else
                                                        Guest
                                                    @endif
                                                </td>
                                            </tr>
                                            <tr>
                                                <th>IP Address:</th>
                                                <td><small>{{ $log->ip_address ?? 'N/A' }}</small></td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="card info-card">
                                    <div class="card-header bg-info text-white">
                                        <h5><i class="voyager-bar-chart"></i> Statistics</h5>
                                    </div>
                                    <div class="card-body">
                                        <table class="table table-bordered">
                                            <tr>
                                                <th width="40%">Words Count:</th>
                                                <td><span class="badge badge-info stat-badge">{{ $log->words_count ?? 0 }}</span></td>
                                            </tr>
                                            <tr>
                                                <th>Spell Errors:</th>
                                                <td><span class="badge badge-warning stat-badge">{{ $log->spell_errors_count ?? 0 }}</span></td>
                                            </tr>
                                            <tr>
                                                <th>Grammar Errors:</th>
                                                <td><span class="badge badge-danger stat-badge">{{ $log->grammar_errors_count ?? 0 }}</span></td>
                                            </tr>
                                            <tr>
                                                <th>Total Errors:</th>
                                                <td>
                                                    <span class="badge badge-danger stat-badge">
                                                        {{ ($log->spell_errors_count ?? 0) + ($log->grammar_errors_count ?? 0) }}
                                                    </span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th>Sentences:</th>
                                                <td><span class="badge badge-secondary stat-badge">{{ $log->sentences_count ?? 0 }}</span></td>
                                            </tr>
                                            <tr>
                                                <th>User Agent:</th>
                                                <td><small>{{ $log->user_agent ?? 'N/A' }}</small></td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if($log->error_message)
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="card error-card">
                                        <div class="card-header bg-danger text-white">
                                            <h5><i class="voyager-error"></i> Error Message</h5>
                                        </div>
                                        <div class="card-body">
                                            <pre style="white-space: pre-wrap; word-wrap: break-word; margin: 0;">{{ $log->error_message }}</pre>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if($log->image_url)
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="card info-card">
                                        <div class="card-header bg-info text-white">
                                            <h5><i class="voyager-image"></i> Image URL</h5>
                                        </div>
                                        <div class="card-body">
                                            <a href="{{ $log->image_url }}" target="_blank" class="btn btn-primary">
                                                <i class="voyager-eye"></i> View Image
                                            </a>
                                            <br><br>
                                            <small class="text-muted">{{ $log->image_url }}</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if($log->extracted_text)
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="card success-card">
                                        <div class="card-header bg-success text-white">
                                            <h5>
                                                <i class="voyager-file-text"></i> Extracted Text
                                                <small class="pull-right">Length: {{ strlen($log->extracted_text) }} characters</small>
                                                @if(count($misspelledWords) > 0)
                                                    <span class="badge badge-warning" style="margin-left: 8px;">{{ count($misspelledWords) }} spelling mistake(s) highlighted</span>
                                                @endif
                                            </h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="text-preview">{!! $highlightedText !!}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if(count($grammarErrorsList) > 0)
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="card info-card grammar-errors-table" style="margin-top: 20px; padding: 15px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 5px;">
                                        <div class="card-header" style="background: #ffc107; color: #333;">
                                            <h5><i class="voyager-paper-plane"></i> Grammar &amp; Sentence Mistakes</h5>
                                        </div>
                                        <div class="card-body">
                                            <table class="table table-bordered">
                                                <thead>
                                                    <tr>
                                                        <th>#</th>
                                                        <th>Text / Sentence</th>
                                                        <th>Error</th>
                                                        <th>Suggestions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($grammarErrorsList as $idx => $item)
                                                        <tr>
                                                            <td>{{ $idx + 1 }}</td>
                                                            <td style="font-weight: bold;">{{ $item['text'] }}</td>
                                                            <td style="color: #d32f2f;">{{ $item['error'] }}</td>
                                                            <td style="color: #388e3c;">{{ is_array($item['suggestions']) ? implode(', ', $item['suggestions']) : ($item['suggestions'] ?? 'No suggestions') }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if($log->request_data)
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="card info-card">
                                        <div class="card-header">
                                            <h5><i class="voyager-data"></i> Request Data</h5>
                                        </div>
                                        <div class="card-body">
                                            <pre style="white-space: pre-wrap; word-wrap: break-word; max-height: 300px; overflow-y: auto;">{{ json_encode($log->request_data, JSON_PRETTY_PRINT) }}</pre>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if($log->artwork)
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="card info-card">
                                        <div class="card-header bg-primary text-white">
                                            <h5><i class="voyager-file-text"></i> Artwork Information</h5>
                                        </div>
                                        <div class="card-body">
                                            <table class="table table-bordered">
                                                <tr>
                                                    <th width="30%">Artwork Name:</th>
                                                    <td>{{ $log->artwork->name ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <th>Serial:</th>
                                                    <td>
                                                        <a href="{{ url('admin/pdfs/' . $log->artwork->serial . '/edit') }}" target="_blank">
                                                            {{ $log->artwork->serial }}
                                                        </a>
                                                    </td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

