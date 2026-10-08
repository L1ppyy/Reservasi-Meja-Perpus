@if(session('success'))
    <div class="alert ok" role="status"><x-icon name="check" :size="18"/><div>{{ session('success') }}</div></div>
@endif
@if($errors->any())
    <div class="alert err" role="alert">
        <x-icon name="alert" :size="18"/>
        <div>
            @if($errors->count() === 1)
                {{ $errors->first() }}
            @else
                <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            @endif
        </div>
    </div>
@endif
