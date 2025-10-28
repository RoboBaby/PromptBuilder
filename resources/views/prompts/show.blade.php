@extends('prompts.layout')

@section('title', 'View Prompt Version')

@section('content')
<div class="container-fluid">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">{{ $version->prompt_name }}</h1>
            <p class="text-muted mb-0">
                Version: {{ $version->version_label }}
                <span class="badge badge-{{ $version->status }} ms-2">{{ ucfirst($version->status) }}</span>
            </p>
        </div>
        <div>
            <a href="{{ route('prompts.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
            <a href="{{ route('prompts.edit', $version->id) }}" class="btn btn-primary">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <button onclick="copyPrompt()" class="btn btn-outline-info">
                <i class="bi bi-clipboard"></i> Copy
            </button>
            <button onclick="downloadPrompt()" class="btn btn-outline-success">
                <i class="bi bi-download"></i> Download
            </button>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="number">{{ $stats['total_lines'] }}</div>
                <div class="label">Total Lines</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="number">{{ $stats['enabled_lines'] }}</div>
                <div class="label">Enabled Lines</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="number">{{ $stats['used_sections'] }}</div>
                <div class="label">Sections Used</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="number">{{ number_format($stats['character_count']) }}</div>
                <div class="label">Characters</div>
            </div>
        </div>
    </div>

    <!-- Version Details -->
    @if($version->notes)
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">Notes</h5>
                <p class="card-text">{{ $version->notes }}</p>
            </div>
        </div>
    @endif

    <!-- View Mode Tabs -->
    <div class="card mb-4">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="sections-tab" data-bs-toggle="tab"
                       href="#sections" role="tab">
                        <i class="bi bi-list-ul"></i> By Sections
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="raw-tab" data-bs-toggle="tab"
                       href="#raw" role="tab">
                        <i class="bi bi-file-text"></i> Raw Output
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="metadata-tab" data-bs-toggle="tab"
                       href="#metadata" role="tab">
                        <i class="bi bi-info-circle"></i> Metadata
                    </a>
                </li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content">
                <!-- By Sections View -->
                <div class="tab-pane fade show active" id="sections" role="tabpanel">
                    @foreach($groupedLines as $group)
                        @php $section = $group['section']; $lines = $group['lines']; @endphp
                        @if($lines->isNotEmpty())
                            <div class="section-header">
                                <div>
                                    <strong>{{ $section->title }}</strong>
                                    <span class="badge bg-light text-dark ms-2">{{ $lines->count() }} lines</span>
                                    @if($section->description)
                                        <div class="section-description">{{ $section->description }}</div>
                                    @endif
                                </div>
                            </div>

                            @foreach($lines as $line)
                                @if($line->enabled)
                                    <div class="prompt-line">
                                        <div style="white-space: pre-wrap; font-family: monospace; font-size: 13px;">{{ $line->content }}</div>
                                        <small class="text-muted">Line #{{ $line->id }}</small>
                                    </div>
                                @endif
                            @endforeach
                        @endif
                    @endforeach
                </div>

                <!-- Raw Output View -->
                <div class="tab-pane fade" id="raw" role="tabpanel">
                    <div class="mb-3">
                        <button onclick="toggleSectionHeaders()" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-text-paragraph"></i> Toggle Section Headers
                        </button>
                    </div>
                    <div id="rawPromptContainer">
                        <pre id="rawPrompt" style="background: #f8f9fa; padding: 20px; border-radius: 6px; max-height: 600px; overflow-y: auto;"></pre>
                    </div>
                </div>

                <!-- Metadata View -->
                <div class="tab-pane fade" id="metadata" role="tabpanel">
                    <table class="table table-bordered">
                        <tr>
                            <th width="200">Version ID</th>
                            <td>{{ $version->id }}</td>
                        </tr>
                        <tr>
                            <th>Prompt Name</th>
                            <td>{{ $version->prompt_name }}</td>
                        </tr>
                        <tr>
                            <th>Version Label</th>
                            <td>{{ $version->version_label }}</td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td><span class="badge badge-{{ $version->status }}">{{ ucfirst($version->status) }}</span></td>
                        </tr>
                        <tr>
                            <th>Total Lines</th>
                            <td>{{ $stats['total_lines'] }}</td>
                        </tr>
                        <tr>
                            <th>Enabled Lines</th>
                            <td>{{ $stats['enabled_lines'] }}</td>
                        </tr>
                        <tr>
                            <th>Disabled Lines</th>
                            <td>{{ $stats['disabled_lines'] }}</td>
                        </tr>
                        <tr>
                            <th>Sections Used</th>
                            <td>{{ $stats['used_sections'] }} / {{ $stats['total_sections'] }}</td>
                        </tr>
                        <tr>
                            <th>Character Count</th>
                            <td>{{ number_format($stats['character_count']) }}</td>
                        </tr>
                        <tr>
                            <th>Word Count</th>
                            <td>{{ number_format($stats['word_count']) }}</td>
                        </tr>
                        <tr>
                            <th>Line Count (rendered)</th>
                            <td>{{ number_format($stats['line_count']) }}</td>
                        </tr>
                        <tr>
                            <th>Created At</th>
                            <td>{{ $version->created_at->format('Y-m-d H:i:s T') }}</td>
                        </tr>
                        <tr>
                            <th>Updated At</th>
                            <td>{{ $version->updated_at->format('Y-m-d H:i:s T') }}</td>
                        </tr>
                        <tr>
                            <th>API Endpoint (Active)</th>
                            <td>
                                <code>GET /api/v1/prompts/{{ $version->prompt_name }}/active</code>
                            </td>
                        </tr>
                        <tr>
                            <th>API Endpoint (This Version)</th>
                            <td>
                                <code>GET /api/v1/prompts/versions/{{ $version->id }}</code>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const versionId = {{ $version->id }};
    let includeSectionHeaders = false;

    // Load raw prompt when tab is shown
    $('#raw-tab').on('shown.bs.tab', function() {
        loadRawPrompt();
    });

    function loadRawPrompt() {
        $.ajax({
            url: `/prompts/${versionId}/render?include_sections=${includeSectionHeaders}`,
            method: 'GET',
            success: function(response) {
                $('#rawPrompt').text(response.data.prompt);
            },
            error: function(xhr) {
                showToast('Failed to load prompt: ' + xhr.responseJSON.message, 'danger');
            }
        });
    }

    function toggleSectionHeaders() {
        includeSectionHeaders = !includeSectionHeaders;
        loadRawPrompt();
    }

    function copyPrompt() {
        $.ajax({
            url: `/prompts/${versionId}/render?include_sections=false`,
            method: 'GET',
            success: function(response) {
                navigator.clipboard.writeText(response.data.prompt).then(function() {
                    showToast('Prompt copied to clipboard!', 'success');
                }).catch(function(err) {
                    showToast('Failed to copy to clipboard', 'danger');
                });
            }
        });
    }

    function downloadPrompt() {
        $.ajax({
            url: `/prompts/${versionId}/render?include_sections=false`,
            method: 'GET',
            success: function(response) {
                const blob = new Blob([response.data.prompt], { type: 'text/plain' });
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `{{ $version->prompt_name }}_{{ $version->version_label }}.txt`;
                document.body.appendChild(a);
                a.click();
                window.URL.revokeObjectURL(url);
                document.body.removeChild(a);
                showToast('Prompt downloaded!', 'success');
            }
        });
    }
</script>
@endpush
@endsection
