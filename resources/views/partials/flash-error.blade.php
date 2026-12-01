@if (session('error'))
    <div role="alert" style="max-width: 1040px; margin: 24px auto 0; padding: 12px 16px; border: 1px solid #fecaca; border-radius: 10px; background: #fef2f2; color: #991b1b; font-weight: 600;">
        {{ session('error') }}
    </div>
@endif
