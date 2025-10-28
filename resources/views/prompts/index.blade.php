@extends('prompts.layout')

@section('title', 'All Prompt Versions')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Prompt Versions</h1>
            <p class="text-muted">Manage and organize your system prompt versions</p>
        </div>
        <a href="{{ route('prompts.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Create New Version
        </a>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('prompts.index') }}" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Prompt Name</label>
                    <input type="text" name="prompt_name" class="form-control"
                           value="{{ request('prompt_name') }}" placeholder="Filter by name">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="archived" {{ request('status') === 'archived' ? 'selected' : '' }}>Archived</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-secondary me-2">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                    <a href="{{ route('prompts.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle"></i> Clear
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Versions List -->
    @if($versions->isEmpty())
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="bi bi-inbox" style="font-size: 3rem; color: #6c757d;"></i>
                <h5 class="mt-3">No prompt versions found</h5>
                <p class="text-muted">Create your first prompt version to get started.</p>
                <a href="{{ route('prompts.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Create Version
                </a>
            </div>
        </div>
    @else
        <div class="row">
            @foreach($versions as $version)
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title mb-0">{{ $version->prompt_name }}</h5>
                                <span class="badge badge-{{ $version->status }}">
                                    {{ ucfirst($version->status) }}
                                </span>
                            </div>

                            <p class="text-muted mb-2">
                                <strong>Version:</strong> {{ $version->version_label }}
                            </p>

                            @if($version->notes)
                                <p class="card-text small text-muted">
                                    {{ Str::limit($version->notes, 100) }}
                                </p>
                            @endif

                            <div class="small text-muted mb-3">
                                <div>Created: {{ $version->created_at->format('M d, Y H:i') }}</div>
                                <div>Updated: {{ $version->updated_at->format('M d, Y H:i') }}</div>
                            </div>

                            <div class="d-flex gap-2">
                                <a href="{{ route('prompts.edit', $version->id) }}"
                                   class="btn btn-sm btn-primary flex-fill">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                <a href="{{ route('prompts.show', $version->id) }}"
                                   class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-eye"></i> View
                                </a>
                                <button onclick="cloneVersion({{ $version->id }}, '{{ $version->version_label }}')"
                                        class="btn btn-sm btn-outline-info">
                                    <i class="bi bi-files"></i>
                                </button>
                                @if($version->status !== 'active')
                                    <button onclick="activateVersion({{ $version->id }})"
                                            class="btn btn-sm btn-outline-success">
                                        <i class="bi bi-check-circle"></i>
                                    </button>
                                @endif
                                <button onclick="deleteVersion({{ $version->id }})"
                                        class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

@push('scripts')
<script>
    function cloneVersion(versionId, currentLabel) {
        const newLabel = prompt('Enter new version label:', currentLabel + '-copy');
        if (!newLabel) return;

        const notes = prompt('Enter notes (optional):');

        $.ajax({
            url: `/prompts/${versionId}/clone`,
            method: 'POST',
            data: {
                version_label: newLabel,
                notes: notes
            },
            success: function(response) {
                showToast('Version cloned successfully!', 'success');
                setTimeout(() => location.reload(), 1000);
            },
            error: function(xhr) {
                showToast('Failed to clone version: ' + xhr.responseJSON.message, 'danger');
            }
        });
    }

    function activateVersion(versionId) {
        if (!confirm('Are you sure you want to activate this version? This will deactivate all other versions with the same name.')) {
            return;
        }

        $.ajax({
            url: `/prompts/${versionId}/activate`,
            method: 'POST',
            success: function(response) {
                showToast('Version activated successfully!', 'success');
                setTimeout(() => location.reload(), 1000);
            },
            error: function(xhr) {
                showToast('Failed to activate version: ' + xhr.responseJSON.message, 'danger');
            }
        });
    }

    function deleteVersion(versionId) {
        if (!confirm('Are you sure you want to delete this version? This action cannot be undone.')) {
            return;
        }

        $.ajax({
            url: `/prompts/${versionId}`,
            method: 'DELETE',
            success: function(response) {
                showToast('Version deleted successfully!', 'success');
                setTimeout(() => location.reload(), 1000);
            },
            error: function(xhr) {
                showToast('Failed to delete version: ' + xhr.responseJSON.message, 'danger');
            }
        });
    }
</script>
@endpush
@endsection
