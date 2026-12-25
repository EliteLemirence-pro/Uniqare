@extends('layouts.app')

@section('title', $isEdit ? 'Edit Medicine' : 'Add Medicine')

@section('content')
    @php $existingImageUrl = $medication->imageUrl(); @endphp

    <div class="max-w-xl mx-auto space-y-5">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold text-slate-900">{{ $isEdit ? 'Edit Medicine' : 'Add New Medicine' }}</h1>
            <a href="{{ route('pharmacy.index', ['tab' => 'inventory']) }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900">
                ← Back
            </a>
        </div>

        <form method="POST" enctype="multipart/form-data"
            action="{{ $isEdit ? route('pharmacy.admin.medications.update', $medication) : route('pharmacy.admin.medications.store') }}"
            class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-4">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            <!-- Product Image Upload + Live Preview -->
            <div class="space-y-2">
                <label class="block text-sm font-semibold text-slate-700">
                    Product Photo <span class="font-normal text-slate-400">(optional, JPG/PNG/WEBP, max 2 MB)</span>
                </label>

                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 p-4 rounded-2xl border border-dashed border-slate-300 bg-slate-50/70">
                    <div class="w-24 h-24 rounded-2xl bg-white border border-slate-200 overflow-hidden flex items-center justify-center shrink-0">
                        <img id="image-preview-img"
                            src="{{ $existingImageUrl ?? '' }}"
                            alt="Preview"
                            class="w-full h-full object-contain p-1 {{ $existingImageUrl ? '' : 'hidden' }}">
                        <span id="image-preview-empty"
                            class="text-[10px] font-semibold uppercase tracking-wide text-slate-400 text-center px-2 {{ $existingImageUrl ? 'hidden' : '' }}">
                            No Photo
                        </span>
                    </div>

                    <div class="flex-1 space-y-2 w-full">
                        <input type="file" name="image" id="med-image-input"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-900 file:text-white hover:file:bg-slate-800 cursor-pointer">
                        <p class="text-[11px] text-slate-500">
                            Saved locally in <code class="bg-slate-200/70 px-1 rounded">public/images/medications/</code>. Uploading a new image replaces the old one automatically.
                        </p>

                        @if ($isEdit && $existingImageUrl)
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-rose-700 cursor-pointer">
                                <input type="checkbox" name="remove_image" id="remove-image-checkbox" value="1" class="accent-rose-600">
                                <span>Remove current photo</span>
                            </label>
                        @endif

                        @error('image')
                            <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Medicine / Product Name</label>
                <input type="text" name="name" value="{{ old('name', $medication->name) }}" required maxlength="150"
                    placeholder="e.g. Cetirizine 10mg (10s)"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm">
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Category</label>
                <input type="text" name="category" list="cat-list" value="{{ old('category', $medication->category) }}" required maxlength="100"
                    placeholder="e.g. Allergy & Cold"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm">
                <datalist id="cat-list">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}"></option>
                    @endforeach
                </datalist>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Unit Price (RM)</label>
                    <input type="number" step="0.01" min="0.10" name="price" value="{{ old('price', $medication->price) }}" required
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Stock Quantity</label>
                    <input type="number" min="0" name="stock_qty" value="{{ old('stock_qty', $medication->stock_qty) }}" required
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm">
                </div>
            </div>

            <label class="flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer pt-1">
                <input type="checkbox" name="requires_prescription" value="1"
                    @checked(old('requires_prescription', $medication->requires_prescription))
                    class="accent-slate-900">
                <span>Requires Prescription (Rx) pharmacist verification</span>
            </label>

            <div class="pt-2 flex justify-end gap-2">
                <a href="{{ route('pharmacy.index', ['tab' => 'inventory']) }}"
                    class="px-4 py-2.5 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100">Cancel</a>
                <button type="submit"
                    class="px-6 py-2.5 rounded-xl text-sm font-semibold bg-slate-900 text-white hover:bg-slate-800">
                    {{ $isEdit ? 'Save Changes' : 'Add to Catalog' }}
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const input = document.getElementById('med-image-input');
        const previewImg = document.getElementById('image-preview-img');
        const previewEmpty = document.getElementById('image-preview-empty');
        const removeBox = document.getElementById('remove-image-checkbox');
        const originalUrl = @json($existingImageUrl);
        let objectUrl = null;

        function showUrl(url) {
            if (url) {
                previewImg.src = url;
                previewImg.classList.remove('hidden');
                previewEmpty.classList.add('hidden');
            } else {
                previewImg.src = '';
                previewImg.classList.add('hidden');
                previewEmpty.classList.remove('hidden');
            }
        }

        if (input) {
            input.addEventListener('change', function () {
                if (objectUrl) {
                    URL.revokeObjectURL(objectUrl);
                    objectUrl = null;
                }
                const file = this.files && this.files[0];
                if (file) {
                    if (removeBox) removeBox.checked = false;
                    objectUrl = URL.createObjectURL(file);
                    showUrl(objectUrl);
                } else {
                    showUrl(removeBox && removeBox.checked ? null : originalUrl);
                }
            });
        }

        if (removeBox) {
            removeBox.addEventListener('change', function () {
                if (this.checked) {
                    if (input) input.value = '';
                    if (objectUrl) {
                        URL.revokeObjectURL(objectUrl);
                        objectUrl = null;
                    }
                    showUrl(null);
                } else {
                    showUrl(originalUrl);
                }
            });
        }
    })();
</script>
@endpush