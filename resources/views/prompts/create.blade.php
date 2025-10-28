@extends('prompts.layout')

@section('title', 'Create New Prompt Version')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <!-- Header -->
            <div class="mb-4">
                <h1 class="h3 mb-0">Create New Prompt Version</h1>
                <p class="text-muted">Create a new version of a system prompt</p>
            </div>

            <!-- Create Form -->
            <div class="card">
                <div class="card-body">
                    <form id="createVersionForm" onsubmit="createVersion(event)">
                        <div class="mb-3">
                            <label for="prompt_name" class="form-label">
                                Prompt Name <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="prompt_name"
                                   placeholder="e.g., AskGVT, CustomerSupport, etc."
                                   required>
                            <small class="text-muted">
                                A unique identifier for the prompt type
                            </small>
                        </div>

                        <div class="mb-3">
                            <label for="version_label" class="form-label">
                                Version Label <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="version_label"
                                   placeholder="e.g., v2025-10-28, v1.0.0, etc."
                                   required>
                            <small class="text-muted">
                                A version identifier for tracking different iterations
                            </small>
                        </div>

                        <div class="mb-3">
                            <label for="status" class="form-label">
                                Status <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="status" required>
                                <option value="draft" selected>Draft</option>
                                <option value="active">Active</option>
                                <option value="archived">Archived</option>
                            </select>
                            <small class="text-muted">
                                <strong>Draft:</strong> Work in progress |
                                <strong>Active:</strong> Currently in use |
                                <strong>Archived:</strong> No longer in use
                            </small>
                        </div>

                        <div class="mb-4">
                            <label for="notes" class="form-label">Notes (optional)</label>
                            <textarea class="form-control" id="notes" rows="4"
                                      placeholder="Add any notes about this version..."></textarea>
                        </div>

                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i>
                            <strong>What happens next?</strong><br>
                            After creating the version, you'll be redirected to the editor where you can
                            add prompt lines organized by sections.
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('prompts.index') }}" class="btn btn-outline-secondary">
                                <i class="bi bi-x-circle"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-plus-circle"></i> Create Version
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card mt-4">
                <div class="card-header">
                    <strong>Quick Actions</strong>
                </div>
                <div class="card-body">
                    <h6>Clone from Existing Version</h6>
                    <p class="text-muted small">
                        If you want to create a new version based on an existing one,
                        go to the <a href="{{ route('prompts.index') }}">versions list</a>
                        and use the clone button on the version you want to duplicate.
                    </p>

                    <hr>

                    <h6>Quick Version Label Generator</h6>
                    <div class="d-flex gap-2">
                        <button onclick="fillVersionLabel('date')" class="btn btn-sm btn-outline-secondary">
                            Use Today's Date
                        </button>
                        <button onclick="fillVersionLabel('datetime')" class="btn btn-sm btn-outline-secondary">
                            Use Date + Time
                        </button>
                        <button onclick="fillVersionLabel('semantic')" class="btn btn-sm btn-outline-secondary">
                            v1.0.0
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function createVersion(event) {
        event.preventDefault();

        const data = {
            prompt_name: $('#prompt_name').val(),
            version_label: $('#version_label').val(),
            status: $('#status').val(),
            notes: $('#notes').val() || null
        };

        $.ajax({
            url: '/prompts',
            method: 'POST',
            data: data,
            success: function(response) {
                showToast('Version created successfully!', 'success');
                setTimeout(() => {
                    window.location.href = `/prompts/${response.data.id}/edit`;
                }, 1000);
            },
            error: function(xhr) {
                const message = xhr.responseJSON?.message || 'Failed to create version';
                showToast(message, 'danger');
            }
        });
    }

    function fillVersionLabel(type) {
        const now = new Date();
        let label = '';

        switch(type) {
            case 'date':
                label = `v${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
                break;
            case 'datetime':
                label = `v${now.getFullYear()}${String(now.getMonth() + 1).padStart(2, '0')}${String(now.getDate()).padStart(2, '0')}-${String(now.getHours()).padStart(2, '0')}${String(now.getMinutes()).padStart(2, '0')}`;
                break;
            case 'semantic':
                label = 'v1.0.0';
                break;
        }

        $('#version_label').val(label);
    }
</script>
@endpush
@endsection
