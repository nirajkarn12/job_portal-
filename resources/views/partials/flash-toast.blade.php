@if (session('status'))
    <div hidden data-app-toast data-toast-type="success" data-toast-message="{{ session('status') }}"></div>
@elseif (session('error'))
    <div hidden data-app-toast data-toast-type="error" data-toast-message="{{ session('error') }}"></div>
@elseif ($errors->any())
    <div hidden data-app-toast data-toast-type="error" data-toast-message="{{ $errors->first() }}"></div>
@endif
