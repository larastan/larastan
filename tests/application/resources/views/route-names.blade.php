{{ route('employees.index') }}
{{ route('employees.indx') }}
{{ route( "employees.new", ['department' => 2]) }}

{{-- {{ route('blade.comment') }}
     {{ route('blade.comment') }} --}}
<a href="{{ route('employees.lst') }}" onclick="router.route('javascript')">Employees</a>

{{ request()->route('employee') }}
{{ request()->routeIs('employees.*') }}
{{ route('employees.' . $page) }}
{{ route("employees.$page") }}

@if (Route::has('login'))
    <a href="{{ route('login') }}">Log in</a>
@endif
