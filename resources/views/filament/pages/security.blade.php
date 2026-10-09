<x-filament-panels::page>
    @php($u = auth()->user())
    <x-filament::section>
        <x-slot name="heading">Two-factor authentication</x-slot>
        @if($u->hasTwoFactor())
            <p>✅ Enabled since {{ $u->two_factor_confirmed_at->format('j M Y') }}. You have {{ count($u->two_factor_recovery_codes ?? []) }} recovery codes left.</p>
        @else
            <p>⚠️ Not enabled. <a class="underline" href="{{ route('admin.2fa.setup') }}">Set it up now</a>.</p>
        @endif
        <p class="mt-3 text-sm text-gray-500">To change your password or email use your profile page (top-right menu). If you lose your phone, ask the owner to “Reset 2FA” for you in Team &amp; roles.</p>
    </x-filament::section>
</x-filament-panels::page>
