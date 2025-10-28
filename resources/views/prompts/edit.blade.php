@extends('prompts.layout')

@section('title', 'Edit Prompt Version')

@section('content')
<div class="container-fluid">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Edit: {{ $version->prompt_name }}</h1>
            <p class="text-muted mb-0">
                Version: {{ $version->version_label }}
                <span class="badge badge-{{ $version->status }} ms-2">{{ ucfirst($version->status) }}</span>
            </p>
        </div>
        <div>
            <a href="{{ route('prompts.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to List
            </a>
            <a href="{{ route('prompts.show', $version->id) }}" class="btn btn-outline-info">
                <i class="bi bi-eye"></i> Preview
            </a>
            <button onclick="saveAll()" class="btn btn-success">
                <i class="bi bi-save"></i> Save All Changes
            </button>
        </div>
    </div>

    <!-- Version Details Card -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <label class="form-label">Prompt Name</label>
                    <input type="text" id="prompt_name" class="form-control" value="{{ $version->prompt_name }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Version Label</label>
                    <input type="text" id="version_label" class="form-control" value="{{ $version->version_label }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select id="status" class="form-select">
                        <option value="draft" {{ $version->status === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="active" {{ $version->status === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="archived" {{ $version->status === 'archived' ? 'selected' : '' }}>Archived</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <button onclick="updateVersionDetails()" class="btn btn-primary w-100">
                        <i class="bi bi-save"></i> Update Details
                    </button>
                </div>
            </div>
            <div class="mt-3">
                <label class="form-label">Notes</label>
                <textarea id="notes" class="form-control" rows="2">{{ $version->notes }}</textarea>
            </div>
        </div>
    </div>

    <!-- Section Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Filter by Section</label>
                    <select id="sectionFilter" class="form-select" onchange="filterBySection()">
                        <option value="">All Sections</option>
                        @foreach($sections as $section)
                            <option value="{{ $section->id }}">{{ $section->title }} ({{ $section->key }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-8 text-end">
                    <button onclick="expandAll()" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrows-expand"></i> Expand All
                    </button>
                    <button onclick="collapseAll()" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrows-collapse"></i> Collapse All
                    </button>
                    <button onclick="showAddLineModal()" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-circle"></i> Add New Line
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Prompt Lines by Section -->
    <div id="sectionsContainer">
        @foreach($groupedLines as $group)
            @php $section = $group['section']; $lines = $group['lines']; @endphp
            <div class="section-container" data-section-id="{{ $section->id }}">
                <div class="section-header" onclick="toggleSection({{ $section->id }})">
                    <div>
                        <div class="d-flex align-items-center">
                            <i class="bi bi-chevron-down section-toggle me-2" id="toggle-{{ $section->id }}"></i>
                            <strong>{{ $section->title }}</strong>
                            <span class="badge bg-light text-dark ms-2">{{ $lines->count() }} lines</span>
                            @if(!$section->enabled)
                                <span class="badge bg-warning text-dark ms-2">Disabled</span>
                            @endif
                        </div>
                        @if($section->description)
                            <div class="section-description">{{ $section->description }}</div>
                        @endif
                    </div>
                    <button onclick="event.stopPropagation(); addLineToSection({{ $section->id }})"
                            class="btn btn-sm btn-light">
                        <i class="bi bi-plus"></i>
                    </button>
                </div>

                <div class="section-lines" id="section-{{ $section->id }}" data-section-id="{{ $section->id }}">
                    @foreach($lines as $line)
                        <div class="prompt-line {{ $line->enabled ? '' : 'disabled' }}"
                             data-line-id="{{ $line->id }}"
                             data-section-id="{{ $section->id }}">
                            <div class="d-flex">
                                <div class="drag-handle">
                                    <i class="bi bi-grip-vertical"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <textarea class="form-control line-content"
                                              data-line-id="{{ $line->id }}"
                                              rows="3"
                                              placeholder="Enter prompt content...">{{ $line->content }}</textarea>
                                    <div class="mt-2 d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            Line #{{ $line->id }} | Order: {{ $line->order_index }}
                                        </small>
                                        <div class="action-buttons">
                                            <label class="form-check-label me-3">
                                                <input type="checkbox" class="form-check-input line-enabled"
                                                       data-line-id="{{ $line->id }}"
                                                       {{ $line->enabled ? 'checked' : '' }}
                                                       onchange="toggleLineEnabled({{ $line->id }})">
                                                Enabled
                                            </label>
                                            <button onclick="saveLine({{ $line->id }})"
                                                    class="btn btn-sm btn-success btn-icon"
                                                    title="Save">
                                                <i class="bi bi-save"></i>
                                            </button>
                                            <button onclick="moveLine({{ $line->id }})"
                                                    class="btn btn-sm btn-info btn-icon"
                                                    title="Move to Section">
                                                <i class="bi bi-arrow-left-right"></i>
                                            </button>
                                            <button onclick="deleteLine({{ $line->id }})"
                                                    class="btn btn-sm btn-danger btn-icon"
                                                    title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach

                    @if($lines->isEmpty())
                        <div class="text-center text-muted py-3">
                            <i>No lines in this section</i>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>

<!-- Add Line Modal -->
<div class="modal fade" id="addLineModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Line</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Section</label>
                    <select id="newLineSection" class="form-select">
                        @foreach($sections as $section)
                            <option value="{{ $section->id }}">{{ $section->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Content</label>
                    <textarea id="newLineContent" class="form-control" rows="5"
                              placeholder="Enter prompt line content..."></textarea>
                </div>
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="newLineEnabled" checked>
                    <label class="form-check-label" for="newLineEnabled">Enabled</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="createNewLine()">Add Line</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const versionId = {{ $version->id }};
    let sortableInstances = [];

    // Initialize sortable for each section
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.section-lines').forEach(function(el) {
            const sortable = Sortable.create(el, {
                handle: '.drag-handle',
                animation: 150,
                onEnd: function(evt) {
                    reorderLines(evt.to.dataset.sectionId);
                }
            });
            sortableInstances.push(sortable);
        });
    });

    function updateVersionDetails() {
        $.ajax({
            url: `/prompts/${versionId}`,
            method: 'PUT',
            data: {
                prompt_name: $('#prompt_name').val(),
                version_label: $('#version_label').val(),
                status: $('#status').val(),
                notes: $('#notes').val()
            },
            success: function(response) {
                showToast('Version details updated!', 'success');
            },
            error: function(xhr) {
                showToast('Failed to update: ' + xhr.responseJSON.message, 'danger');
            }
        });
    }

    function saveLine(lineId) {
        const content = $(`.line-content[data-line-id="${lineId}"]`).val();
        const enabled = $(`.line-enabled[data-line-id="${lineId}"]`).is(':checked');

        $.ajax({
            url: `/lines/${lineId}`,
            method: 'PUT',
            data: { content, enabled },
            success: function(response) {
                showToast('Line saved!', 'success');
            },
            error: function(xhr) {
                showToast('Failed to save line: ' + xhr.responseJSON.message, 'danger');
            }
        });
    }

    function saveAll() {
        const updates = [];
        $('.line-content').each(function() {
            const lineId = $(this).data('line-id');
            const content = $(this).val();
            const enabled = $(`.line-enabled[data-line-id="${lineId}"]`).is(':checked');
            updates.push({ lineId, content, enabled });
        });

        let completed = 0;
        updates.forEach(update => {
            $.ajax({
                url: `/lines/${update.lineId}`,
                method: 'PUT',
                data: { content: update.content, enabled: update.enabled },
                success: function() {
                    completed++;
                    if (completed === updates.length) {
                        showToast('All changes saved!', 'success');
                    }
                }
            });
        });
    }

    function deleteLine(lineId) {
        if (!confirm('Are you sure you want to delete this line?')) return;

        $.ajax({
            url: `/lines/${lineId}`,
            method: 'DELETE',
            success: function(response) {
                $(`.prompt-line[data-line-id="${lineId}"]`).fadeOut(300, function() {
                    $(this).remove();
                });
                showToast('Line deleted!', 'success');
            },
            error: function(xhr) {
                showToast('Failed to delete line: ' + xhr.responseJSON.message, 'danger');
            }
        });
    }

    function toggleLineEnabled(lineId) {
        const enabled = $(`.line-enabled[data-line-id="${lineId}"]`).is(':checked');
        const lineEl = $(`.prompt-line[data-line-id="${lineId}"]`);

        if (enabled) {
            lineEl.removeClass('disabled');
        } else {
            lineEl.addClass('disabled');
        }
    }

    function moveLine(lineId) {
        const sections = @json($sections);
        const options = sections.map(s => `<option value="${s.id}">${s.title}</option>`).join('');
        const sectionId = prompt('Enter new section ID:\n' + sections.map(s => `${s.id}: ${s.title}`).join('\n'));

        if (!sectionId) return;

        $.ajax({
            url: `/lines/${lineId}/move`,
            method: 'POST',
            data: { section_id: sectionId },
            success: function(response) {
                showToast('Line moved!', 'success');
                setTimeout(() => location.reload(), 1000);
            },
            error: function(xhr) {
                showToast('Failed to move line: ' + xhr.responseJSON.message, 'danger');
            }
        });
    }

    function reorderLines(sectionId) {
        const lineIds = [];
        $(`#section-${sectionId} .prompt-line`).each(function() {
            lineIds.push($(this).data('line-id'));
        });

        $.ajax({
            url: '/lines/reorder',
            method: 'POST',
            data: {
                version_id: versionId,
                section_id: sectionId,
                line_ids: lineIds
            },
            success: function(response) {
                showToast('Lines reordered!', 'success');
            },
            error: function(xhr) {
                showToast('Failed to reorder: ' + xhr.responseJSON.message, 'danger');
            }
        });
    }

    function toggleSection(sectionId) {
        const section = $(`#section-${sectionId}`);
        const toggle = $(`#toggle-${sectionId}`);

        section.slideToggle(200);
        toggle.toggleClass('bi-chevron-down bi-chevron-right');
    }

    function expandAll() {
        $('.section-lines').slideDown(200);
        $('.section-toggle').removeClass('bi-chevron-right').addClass('bi-chevron-down');
    }

    function collapseAll() {
        $('.section-lines').slideUp(200);
        $('.section-toggle').removeClass('bi-chevron-down').addClass('bi-chevron-right');
    }

    function filterBySection() {
        const sectionId = $('#sectionFilter').val();

        if (!sectionId) {
            $('.section-container').show();
        } else {
            $('.section-container').hide();
            $(`.section-container[data-section-id="${sectionId}"]`).show();
        }
    }

    function showAddLineModal() {
        $('#addLineModal').modal('show');
    }

    function addLineToSection(sectionId) {
        $('#newLineSection').val(sectionId);
        showAddLineModal();
    }

    function createNewLine() {
        const sectionId = $('#newLineSection').val();
        const content = $('#newLineContent').val();
        const enabled = $('#newLineEnabled').is(':checked');

        if (!content.trim()) {
            showToast('Please enter content', 'warning');
            return;
        }

        $.ajax({
            url: '/lines',
            method: 'POST',
            data: {
                version_id: versionId,
                section_id: sectionId,
                content: content,
                enabled: enabled
            },
            success: function(response) {
                showToast('Line created!', 'success');
                $('#addLineModal').modal('hide');
                setTimeout(() => location.reload(), 1000);
            },
            error: function(xhr) {
                showToast('Failed to create line: ' + xhr.responseJSON.message, 'danger');
            }
        });
    }
</script>
@endpush
@endsection
