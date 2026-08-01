@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Models</h3>
    <a href="{{ route('models.create') }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> Add Model
    </a>
</div>

<div class="card p-3 mb-4">
    @if($models->isEmpty())
        <div class="text-center py-3 text-muted">No models found.</div>
    @else
        <table class="table table-bordered table-striped align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 80px;">SL</th>
                    <th>Name</th>
                    <th>Brand Name</th>
                    <th>Entry Date</th>
                    <th style="width: 150px;" class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($models as $model)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $model->name }}</td>
                        <td><span class="badge bg-secondary">{{ $model->brand->name ?? 'N/A' }}</span></td>
                        <td>{{ \Carbon\Carbon::parse($model->entry_date)->format('d/m/Y') }}</td>
                        <td class="text-center">
                            <button type="button" class="btn btn-warning btn-sm btn-edit me-1" 
                                data-id="{{ $model->id }}" 
                                data-brand-id="{{ $model->brand_id }}" 
                                data-name="{{ $model->name }}">
                                Edit
                            </button>
                            <form action="{{ route('models.destroy', $model->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are You sure to delete the selected model?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">
                                    Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

<!-- Edit Model Modal -->
<div class="modal fade" id="editModelModal" tabindex="-1" aria-labelledby="editModelModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form id="editModelForm" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModelModalLabel">Edit Model</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-3">Fields marked with * are mandatory</p>
                    
                    <input type="hidden" id="edit_model_id">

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
                        <label for="edit_name" class="form-label">Model Name *</label>
                        <input type="text" class="form-control" id="edit_name" name="name" maxlength="100" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const nameRegex = /^[a-zA-Z0-9 \-]+$/;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="_token"]')?.value;

    async function checkDuplicate(brandId, name, excludeId = null) {
        try {
            const response = await fetch('{{ route("models.checkDuplicate") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ _token: csrfToken, brand_id: brandId, name: name, id: excludeId })
            });
            const data = await response.json();
            return data.exists;
        } catch (error) {
            console.error('Error checking duplicate:', error);
            return false;
        }
    }

    const editButtons = document.querySelectorAll('.btn-edit');
    const editModelModalEl = document.getElementById('editModelModal');
    
    const editModelForm = document.getElementById('editModelForm');
    const editBrandId = document.getElementById('edit_brand_id');
    const editName = document.getElementById('edit_name');
    const editModelId = document.getElementById('edit_model_id');

    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const brandId = this.getAttribute('data-brand-id');
            const name = this.getAttribute('data-name');

            editModelId.value = id;
            editBrandId.value = brandId;
            editName.value = name;
            
            editModelForm.action = '{{ url("models") }}/' + id;
            bootstrap.Modal.getOrCreateInstance(editModelModalEl).show();
        });
    });

    if (editModelForm) {
        editModelForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const id = editModelId.value;
            const brandId = editBrandId.value;
            const name = editName.value.trim();

            if (!brandId) {
                alert('Brand name is mandatory');
                return;
            }

            if (!name) {
                alert('Model name is mandatory');
                return;
            }

            if (name.length > 100) {
                alert('Maximum length of Model Name is 100');
                return;
            }

            if (!nameRegex.test(name)) {
                alert('Model name can only allow alphanumeric characters');
                return;
            }

            const isDuplicate = await checkDuplicate(brandId, name, id);
            if (isDuplicate) {
                alert('Duplicate model name of same brand will not be allowed except model name which we are going to edit');
                return;
            }

            alert('Model has been updated successfully');
            HTMLFormElement.prototype.submit.call(editModelForm);
        });
    }
});
</script>
@endsection
