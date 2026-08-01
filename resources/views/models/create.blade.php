@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card p-4">
            <h4 class="mb-3">Add Model</h4>
            <form id="addModelForm" action="{{ route('models.store') }}" method="POST">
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
                    <label for="add_name" class="form-label">Model Name *</label>
                    <input type="text" class="form-control" id="add_name" name="name" maxlength="100" placeholder="Enter model name" required>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('models.index') }}" class="btn btn-secondary">Cancel</a>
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
    const nameRegex = /^[a-zA-Z0-9 \-]+$/;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="_token"]')?.value;

    async function checkDuplicate(brandId, name) {
        try {
            const response = await fetch('{{ route("models.checkDuplicate") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ _token: csrfToken, brand_id: brandId, name: name })
            });
            const data = await response.json();
            return data.exists;
        } catch (error) {
            console.error('Error checking duplicate:', error);
            return false;
        }
    }

    const addModelForm = document.getElementById('addModelForm');

    if (addModelForm) {
        addModelForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const brandId = document.getElementById('add_brand_id').value;
            const name = document.getElementById('add_name').value.trim();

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

            const isDuplicate = await checkDuplicate(brandId, name);
            if (isDuplicate) {
                alert('Duplicate model name of same brand will not be allowed');
                return;
            }

            alert('Model has been added successfully');
            HTMLFormElement.prototype.submit.call(addModelForm);
        });
    }
});
</script>
@endsection
