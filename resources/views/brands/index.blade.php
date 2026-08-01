@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Brands</h3>
    <a href="{{ route('brands.create') }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> Add Brand
    </a>
</div>

<div class="card p-3 mb-4">
    <table class="table table-bordered table-striped align-middle mb-0">
        <thead>
            <tr>
                <th style="width: 80px;">SL</th>
                <th>Name</th>
                <th>Entry Date</th>
                <th style="width: 150px;" class="text-center">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($brands as $index => $brand)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $brand->name }}</td>
                <td>{{ $brand->entry_date->format('M d, Y') }}</td>
                <td class="text-center">
                    <button type="button" class="btn btn-warning btn-sm edit-brand-btn me-1" 
                        data-id="{{ $brand->id }}" 
                        data-name="{{ $brand->name }}">
                        Edit
                    </button>
                    <form action="{{ route('brands.destroy', $brand->id) }}" method="POST" class="d-inline delete-form">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">
                            Delete
                        </button>
                    </form>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="text-center py-3 text-muted">
                    No brands found.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Edit Brand Modal -->
<div class="modal fade" id="editBrandModal" tabindex="-1" aria-labelledby="editBrandModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editBrandModalLabel">Edit Brand</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editBrandForm" action="" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <p class="text-muted small mb-3">Fields marked with * are mandatory</p>
                    
                    <div class="mb-3">
                        <label for="editBrandName" class="form-label">Brand Name *</label>
                        <input type="text" class="form-control" id="editBrandName" name="name" maxlength="50" required>
                        <div class="invalid-feedback" id="editBrandNameError"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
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
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    
    async function validateBrandForm(nameInput, errorElement, currentId = null) {
        const name = nameInput.value.trim();
        nameInput.classList.remove('is-invalid');
        if (errorElement) errorElement.textContent = '';
        
        if (!name) {
            nameInput.classList.add('is-invalid');
            if (errorElement) errorElement.textContent = 'Brand name is mandatory';
            alert('Brand name is mandatory');
            return false;
        }
        
        if (name.length > 50) {
            nameInput.classList.add('is-invalid');
            if (errorElement) errorElement.textContent = 'Maximum length is 50';
            alert('Maximum length is 50');
            return false;
        }
        
        const alphanumericSpaceRegex = /^[a-zA-Z0-9 \-]+$/;
        if (!alphanumericSpaceRegex.test(name)) {
            nameInput.classList.add('is-invalid');
            if (errorElement) errorElement.textContent = 'Brand name can only allow alphanumeric characters';
            alert('Brand name can only allow alphanumeric characters');
            return false;
        }
        
        try {
            const formToken = document.querySelector('#editBrandForm input[name="_token"]')?.value || csrfToken;
            const response = await fetch('{{ route("brands.checkDuplicate") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ 
                    _token: formToken,
                    name: name,
                    id: currentId
                })
            });
            
            if (response.ok) {
                const data = await response.json();
                if (data.exists) {
                    nameInput.classList.add('is-invalid');
                    if (errorElement) errorElement.textContent = 'Duplicate brand name will not be allowed';
                    alert('Duplicate brand name will not be allowed');
                    return false;
                }
            }
        } catch (error) {
            console.error('Error checking duplicate:', error);
        }
        
        return true;
    }

    let currentEditId = null;
    const editModalEl = document.getElementById('editBrandModal');
    
    document.querySelectorAll('.edit-brand-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');
            
            currentEditId = id;
            
            const editForm = document.getElementById('editBrandForm');
            editForm.action = '{{ url("brands") }}/' + id;
            
            const nameInput = document.getElementById('editBrandName');
            const errorElement = document.getElementById('editBrandNameError');
            nameInput.value = name;
            nameInput.classList.remove('is-invalid');
            if (errorElement) errorElement.textContent = '';
            
            bootstrap.Modal.getOrCreateInstance(editModalEl).show();
        });
    });

    const editForm = document.getElementById('editBrandForm');
    if (editForm) {
        editForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const nameInput = document.getElementById('editBrandName');
            const errorElement = document.getElementById('editBrandNameError');
            
            const isValid = await validateBrandForm(nameInput, errorElement, currentEditId);
            if (!isValid) return;

            alert('Brand has been updated successfully');
            HTMLFormElement.prototype.submit.call(editForm);
        });
    }

    document.querySelectorAll('.delete-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!confirm('Are You sure to delete the selected brand?')) {
                e.preventDefault();
            }
        });
    });
});
</script>
@endsection
