<dialog id="success-message" class="success-dialog" aria-labelledby="success-message-title" aria-describedby="success-message-text">
    <div class="success-dialog-content">
        <div class="success-dialog-mark" aria-hidden="true">✓</div>
        <h2 id="success-message-title">Tudo certo!</h2>
        <p id="success-message-text">{{ $message }}</p>
        <form method="dialog"><button class="success-dialog-button" type="submit" autofocus><svg viewBox="0 0 24 24" aria-hidden="true"><ellipse cx="5" cy="8" rx="2.3" ry="3" transform="rotate(-25 5 8)"/><ellipse cx="10" cy="5" rx="2.3" ry="3"/><ellipse cx="16" cy="6" rx="2.3" ry="3" transform="rotate(20 16 6)"/><ellipse cx="20" cy="11" rx="2" ry="2.7" transform="rotate(35 20 11)"/><path d="M5 18c0-3 4-7 7-7s6 4 6 7-3 3-6 2-7 2-7-2Z"/></svg>OK</button></form>
    </div>
</dialog>
<noscript><div class="container mt-3"><div class="alert alert-success" role="status">{{ $message }}</div></div></noscript>
@push('scripts')
<script src="{{ asset('js/notifications.js') }}?v={{ filemtime(public_path('js/notifications.js')) }}" defer></script>
@endpush
