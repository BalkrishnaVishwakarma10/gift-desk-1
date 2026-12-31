@extends('layouts.guest')

@section('page_title', 'Login')
@section('page_subtitle', 'Choose the desk you want to access and sign in')

@section('content')
    @php
        $selectedDesk = old('desk', request('desk', 'gift_desk'));
        if (! in_array($selectedDesk, ['gift_desk', 'rental_desk'], true)) {
            $selectedDesk = 'gift_desk';
        }
    @endphp

    <form method="POST" action="{{ route('login') }}" class="form-grid" id="login-form">
        @csrf
        <input type="hidden" name="desk" id="desk-input" value="{{ $selectedDesk }}">

        <div class="desk-selector-wrap">
            <div class="desk-pill-switcher" role="group" aria-label="Select workspace">
                <button type="button"
                        class="desk-pill-btn {{ $selectedDesk === 'gift_desk' ? 'is-active' : '' }}"
                        data-desk="gift_desk"
                        onclick="selectDesk('gift_desk')">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8 12 3 3 8v8l9 5 9-5V8Z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/></svg>
                    <span>Gift Desk</span>
                </button>
                <button type="button"
                        class="desk-pill-btn {{ $selectedDesk === 'rental_desk' ? 'is-active' : '' }}"
                        data-desk="rental_desk"
                        onclick="selectDesk('rental_desk')">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22V12"/><path d="M12 12C12 7 7 5 3 6c0 4 3 7 9 6Z"/><path d="M12 12c0-5 5-7 9-6 0 4-3 7-9 6Z"/></svg>
                    <span>Rental Desk</span>
                </button>
            </div>
            <small id="desk-hint" class="desk-hint">
                {{ $selectedDesk === 'rental_desk' ? 'Office sites & visits (Field staff auto-open mobile view)' : 'Orders, projects, shipments, manifests & fulfillment' }}
            </small>
            @error('desk')<small class="muted" style="color:#b3261e;">{{ $message }}</small>@enderror
        </div>

        <label>
            <span>Email</span>
            <input class="@error('email') field-invalid @enderror" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" inputmode="email">
            @error('email')<small class="muted">{{ $message }}</small>@enderror
        </label>

        <label>
            <span>Password</span>
            <input class="@error('password') field-invalid @enderror" type="password" name="password" required autocomplete="current-password">
            @error('password')<small class="muted">{{ $message }}</small>@enderror
        </label>

        <div class="toolbar">
            <button class="btn btn-primary" type="submit" id="login-submit-btn">
                Login to {{ $selectedDesk === 'rental_desk' ? 'Rental Desk' : 'Gift Desk' }}
            </button>
        </div>
    </form>

    <style>
        .desk-selector-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            margin-bottom: 2px;
        }
        .desk-pill-switcher {
            display: inline-grid;
            grid-template-columns: 1fr 1fr;
            align-items: center;
            width: 100%;
            max-width: 268px;
            padding: 4px;
            gap: 3px;
            border-radius: 9999px;
            background: #1b2432;
            border: 1px solid rgba(255, 255, 255, 0.10);
            box-shadow: 0 4px 12px rgba(16, 24, 38, 0.14);
        }
        .desk-pill-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 32px;
            padding: 0 12px;
            border-radius: 9999px;
            border: none;
            background: transparent;
            color: rgba(255, 255, 255, 0.68);
            font-size: 0.85rem;
            font-weight: 600;
            white-space: nowrap;
            cursor: pointer;
            font-family: inherit;
            transition: all 150ms ease;
        }
        .desk-pill-btn:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.08);
        }
        .desk-pill-btn.is-active {
            background: #2f6d4f;
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(47, 109, 79, 0.5);
        }
        .desk-hint {
            font-size: 0.78rem;
            color: var(--color-muted, #5b6b7c);
            text-align: center;
        }
    </style>

    <script>
        function selectDesk(desk) {
            document.getElementById('desk-input').value = desk;
            document.querySelectorAll('.desk-pill-btn').forEach(btn => {
                btn.classList.toggle('is-active', btn.dataset.desk === desk);
            });
            const hint = document.getElementById('desk-hint');
            const submit = document.getElementById('login-submit-btn');
            if (desk === 'rental_desk') {
                hint.textContent = 'Office sites & visits (Field staff auto-open mobile view)';
                submit.textContent = 'Login to Rental Desk';
            } else {
                hint.textContent = 'Orders, projects, shipments, manifests & fulfillment';
                submit.textContent = 'Login to Gift Desk';
            }
        }
    </script>
@endsection
