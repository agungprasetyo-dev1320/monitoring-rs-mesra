{{--
    Komponen: x-flash-toast
    Render session flash messages sebagai toast.
    Dipakai di layouts/shell.blade.php setelah setiap redirect tulis.
    Auto-hide dikelola oleh web.js.
--}}
<div id="toast-container" class="fixed bottom-5 right-5 z-50 space-y-2 pointer-events-none">

    @if (session('flash_success'))
        <div class="toast toast-success pointer-events-all">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('flash_success') }}</span>
        </div>
    @endif

    @if (session('flash_error'))
        <div class="toast toast-error pointer-events-all">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
            <span>{{ session('flash_error') }}</span>
        </div>
    @endif

</div>
