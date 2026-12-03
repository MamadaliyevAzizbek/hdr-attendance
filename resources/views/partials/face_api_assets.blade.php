{{-- Yuz modellari va face-api — bir xil domen (CORS yo'q). @once — sahifada bir marta. --}}
@once
@push('scripts')
<script>
window.HDR_FACE_MODEL_URL = @json(rtrim(url('/vendor/face-api-weights'), '/'));
</script>
<script src="{{ asset('vendor/face-api.min.js') }}"></script>
@endpush
@endonce
