@if (session('success'))
    <div class="bh-alert bh-alert--success" role="status">{{ session('success') }}</div>
@endif

@if (session('error'))
    <div class="bh-alert bh-alert--error" role="alert">{{ session('error') }}</div>
@endif

@if ($errors->any())
    <div class="bh-alert bh-alert--error" role="alert">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
