@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Items</h3>
    <a href="{{ route('items.create') }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> Add Item
    </a>
</div>

<div class="card p-3 mb-4">
    @if($items->count() > 0)
    <table class="table table-bordered table-striped align-middle mb-0">
        <thead>
            <tr>
                <th style="width: 80px;">SL</th>
                <th>Item</th>
                <th>Model Name</th>
                <th>Brand Name</th>
                <th>Entry Date</th>
                <th style="width: 150px;" class="text-center">Action</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $index => $item)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $item->name }}</td>
                <td><span class="badge bg-secondary">{{ $item->model->name ?? 'N/A' }}</span></td>
                <td><span class="badge bg-secondary">{{ $item->brand->name ?? 'N/A' }}</span></td>
                <td>{{ $item->entry_date ? \Carbon\Carbon::parse($item->entry_date)->format('d-m-Y') : '' }}</td>
                <td class="text-center">
                    <button type="button" class="btn btn-warning btn-sm btn-edit me-1"
                        data-id="{{ $item->id }}"
                        data-brand-id="{{ $item->brand_id }}"
                        data-model-id="{{ $item->model_id }}"
                        data-name="{{ $item->name }}">
                        Edit
                    </button>
                    <form action="{{ route('items.destroy', $item->id) }}" method="POST" class="d-inline delete-form">
                        @csrf
                        @method('DELETE')
                        <button type="button" class="btn btn-danger btn-sm" onclick="if(confirm('Are You sure to delete the selected item?')) { this.closest('form').submit(); }">
                            Delete
                        </button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <div class="text-center py-3 text-muted">
        No items found.
    </div>
    @endif
</div>

<!-- Edit Item Modal -->
<div class="modal fade" id="editItemModal" tabindex="-1" aria-labelledby="editItemModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="editForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title" id="editItemModalLabel">Edit Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-3">Fields marked with * are mandatory</p>
                    <input type="hidden" id="edit_id">
                    <div class="mb-3">
                        <label for="edit_brand_id" class="form-label">Brand *</label>
                        <select class="form-select" id="edit_brand_id" name="brand_id" required>
                            <option value="">---- Select Brand ---</option>
                            @foreach($brands as $brand)
                            <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit_model_id" class="form-label">Model *</label>
                        <select class="form-select" id="edit_model_id" name="model_id" required>
                            <option value="">---- Select Model ---</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Item Name *</label>
                        <input type="text" class="form-control" id="edit_name" name="name" maxlength="255" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';

    function fetchModels(brandId, targetSelect, selectedModelId = null) {
        targetSelect.innerHTML = '<option value="">---- Select Model ---</option>';
        if (!brandId) return Promise.resolve();

        return fetch('/models/by-brand/' + brandId)
            .then(res => res.json())
            .then(data => {
                data.forEach(model => {
                    const option = document.createElement('option');
                    option.value = model.id;
                    option.textContent = model.name;
                    if (selectedModelId && model.id == selectedModelId) {
                        option.selected = true;
                    }
                    targetSelect.appendChild(option);
                });
            })
            .catch(err => console.error('Error fetching models:', err));
    }

    const editBrandSelect = document.getElementById('edit_brand_id');
    const editModelSelect = document.getElementById('edit_model_id');

    editBrandSelect.addEventListener('change', function() {
        fetchModels(this.value, editModelSelect);
    });

    const editButtons = document.querySelectorAll('.btn-edit');
    const editItemModalEl = document.getElementById('editItemModal');
    const editForm = document.getElementById('editForm');
    const editIdInput = document.getElementById('edit_id');
    const editNameInput = document.getElementById('edit_name');

    editButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const brandId = this.getAttribute('data-brand-id');
            const modelId = this.getAttribute('data-model-id');
            const name = this.getAttribute('data-name');

            editIdInput.value = id;
            editBrandSelect.value = brandId;
            editNameInput.value = name;
            editForm.action = '{{ url("items") }}/' + id;

            fetchModels(brandId, editModelSelect, modelId).then(() => {
                bootstrap.Modal.getOrCreateInstance(editItemModalEl).show();
            });
        });
    });

    function validateItemForm(brandId, modelId, name) {
        if (!brandId) { alert('Brand name is mandatory'); return false; }
        if (!modelId) { alert('Model name is mandatory'); return false; }
        if (!name) { alert('Item Name is mandatory'); return false; }
        if (name.length > 255) { alert('Maximum length of Item Name is 255'); return false; }
        if (!/^[a-zA-Z0-9 \-]+$/.test(name)) {
            alert('Item name can only allow alphanumeric characters');
            return false;
        }
        return true;
    }

    async function checkDuplicate(brandId, modelId, name, excludeId = null) {
        const body = {
            _token: csrfToken,
            brand_id: brandId,
            model_id: modelId,
            name: name
        };
        if (excludeId) body.id = excludeId;

        try {
            const response = await fetch('{{ route("items.checkDuplicate") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(body)
            });
            const result = await response.json();
            return result.exists;
        } catch (e) {
            console.error('Error checking duplicate:', e);
            return false;
        }
    }

    editForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        const id = document.getElementById('edit_id').value;
        const brandId = document.getElementById('edit_brand_id').value;
        const modelId = document.getElementById('edit_model_id').value;
        const name = document.getElementById('edit_name').value.trim();

        if (!validateItemForm(brandId, modelId, name)) return;

        const isDup = await checkDuplicate(brandId, modelId, name, id);
        if (isDup) {
            alert('Duplicate item name of same brand and model will not be allowed except item name which we are going to edit');
            return;
        }

        alert('Item has been updated successfully');
        HTMLFormElement.prototype.submit.call(editForm);
    });
});
</script>
@endsection
