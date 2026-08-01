@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card p-4">
            <h4 class="mb-3">Add Brand</h4>
            <form id="addBrandForm" action="{{ route('brands.store') }}" method="POST">
                @csrf
                <p class="text-muted small mb-3">Fields marked with * are mandatory</p>

                <div class="mb-3">
                    <label for="addBrandName" class="form-label">Brand Name *</label>
                    <input type="text" class="form-control" id="addBrandName" name="name" maxlength="50" placeholder="Enter brand name" required autofocus>
                    <div class="invalid-feedback" id="addBrandNameError"></div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('brands.index') }}" class="btn btn-secondary">Cancel</a>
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
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    
    async function validateBrandForm(nameInput, errorElement) {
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
            const formToken = document.querySelector('#addBrandForm input[name="_token"]')?.value || csrfToken;
            const response = await fetch('{{ route("brands.checkDuplicate") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ 
                    _token: formToken,
                    name: name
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

    const addForm = document.getElementById('addBrandForm');

    if (addForm) {
        addForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const nameInput = document.getElementById('addBrandName');
            const errorElement = document.getElementById('addBrandNameError');
            
            const isValid = await validateBrandForm(nameInput, errorElement);
            if (!isValid) return;

            alert('Brand has been added successfully');
            HTMLFormElement.prototype.submit.call(addForm);
        });
    }
});
</script>
@endsection
