@if ($errors->any())
    <div role="alert" class="mb-6 rounded-xl border border-critical bg-critical/10 p-4">
        <ul class="grid gap-1">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif
