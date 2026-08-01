@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card p-4">
            <h4 class="mb-3">Add Item</h4>
            <form id="addForm" action="{{ route('items.store') }}" method="POST">
                @csrf
                <p class="text-muted small mb-3">Fields marked with * are mandatory</p>

                <div class="mb-3">
                    <label for="add_brand_id" class="form-label">Brand *</label>
                    <select class="form-select" id="add_brand_id" name="brand_id" required>
                        <option value="">---- Select Brand ---</option>
                        @foreach($brands as $brand)
                            <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="add_model_id" class="form-label">Model *</label>
                    <select class="form-select" id="add_model_id" name="model_id" required>
                        <option value="">---- Select Model ---</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="add_name" class="form-label">Item Name *</label>
                    <input type="text" class="form-control" id="add_name" name="name" maxlength="255" placeholder="Enter item name" required>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('items.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Add</button>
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

    function fetchModels(brandId, targetSelect) {
        targetSelect.innerHTML = '<option value="">---- Select Model ---</option>';
        if (!brandId) return Promise.resolve();

        return fetch('/models/by-brand/' + brandId)
            .then(res => res.json())
            .then(data => {
                data.forEach(model => {
                    const option = document.createElement('option');
                    option.value = model.id;
                    option.textContent = model.name;
                    targetSelect.appendChild(option);
                });
            })
            .catch(err => console.error('Error fetching models:', err));
    }

    const addBrandSelect = document.getElementById('add_brand_id');
    const addModelSelect = document.getElementById('add_model_id');
    
    addBrandSelect.addEventListener('change', function() {
        fetchModels(this.value, addModelSelect);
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

    async function checkDuplicate(brandId, modelId, name) {
        const body = {
            _token: csrfToken,
            brand_id: brandId,
            model_id: modelId,
            name: name
        };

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

    const addFormEl = document.getElementById('addForm');

    addFormEl.addEventListener('submit', async function(e) {
        e.preventDefault();
        const brandId = document.getElementById('add_brand_id').value;
        const modelId = document.getElementById('add_model_id').value;
        const name = document.getElementById('add_name').value.trim();

        if (!validateItemForm(brandId, modelId, name)) return;

        const isDup = await checkDuplicate(brandId, modelId, name);
        if (isDup) {
            alert('Duplicate item name of same brand and model will not be allowed');
            return;
        }

        alert('Item has been added successfully');
        HTMLFormElement.prototype.submit.call(addFormEl);
    });
});
</script>
@endsection
