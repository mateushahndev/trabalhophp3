@php($flash = flash('success'))
@php($flashError = flash('error'))

@if ($flash !== null)
    <div class="flash flash-success" data-autohide="8000">
        <span class="flash-icon">✓</span>
        {{ $flash }}
    </div>
@endif

@if ($flashError !== null)
    <div class="flash flash-error" data-autohide="8000">
        <span class="flash-icon">✗</span>
        {{ $flashError }}
    </div>
@endif
