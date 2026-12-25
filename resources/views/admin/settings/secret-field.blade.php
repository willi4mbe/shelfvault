@php($inputId = 'secret-'.$service.'-'.$field['key'])
<div
    class="block min-w-0 space-y-1 {{ $wrapperClass ?? '' }}"
    x-data="secretField({
        revealUrl: @js(route('admin.settings.external-services.secrets.reveal', [$service, $field['key']])),
        removeUrl: @js(route('admin.settings.external-services.secrets.destroy', [$service, $field['key']])),
        messages: @js([
            'wrongPassword' => __('admin.settings.secrets.wrong_password'),
            'tooMany' => __('admin.settings.secrets.too_many'),
            'failed' => __('admin.settings.secrets.failed'),
            'confirmRemove' => __('admin.settings.secrets.confirm_remove', ['field' => $field['label']]),
        ]),
    })"
>
    <label for="{{ $inputId }}" class="block truncate text-[0.66rem] font-semibold uppercase tracking-[0.14em] text-zinc-500">{{ $field['label'] }}</label>

    @if ($field['stored'])
        <div class="flex min-w-0 items-center gap-1.5" x-show="! removed">
            <input
                type="text"
                readonly
                x-ref="value"
                value="••••••••••••"
                x-bind:value="value === '' ? '••••••••••••' : value"
                aria-label="{{ __('admin.settings.secrets.saved_label', ['field' => $field['label']]) }}"
                autocomplete="off"
                spellcheck="false"
                class="h-10 w-full min-w-0 rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 font-mono text-sm text-zinc-950"
            >
            <button type="button" x-on:click="toggle()" x-bind:disabled="busy" x-bind:aria-pressed="(value !== '').toString()" class="admin-secret-button" title="{{ __('admin.settings.secrets.show') }}">
                <span x-show="value === ''">@include('admin.icon', ['name' => 'eye', 'class' => 'h-4 w-4'])</span>
                <span x-cloak x-show="value !== ''">@include('admin.icon', ['name' => 'eye_off', 'class' => 'h-4 w-4'])</span>
                <span class="sr-only" x-text="value === '' ? @js(__('admin.settings.secrets.show')) : @js(__('admin.settings.secrets.hide'))">{{ __('admin.settings.secrets.show') }}</span>
            </button>
        </div>
        <div x-cloak x-show="asking" class="flex min-w-0 items-center gap-1.5">
            <input
                type="password"
                x-ref="password"
                x-model="password"
                x-on:keydown.enter.prevent="reveal()"
                x-on:keydown.escape.prevent="hide()"
                autocomplete="current-password"
                placeholder="{{ __('admin.settings.secrets.password_placeholder') }}"
                aria-label="{{ __('admin.settings.secrets.password_placeholder') }}"
                class="h-10 w-full min-w-0 rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 text-sm text-zinc-950"
            >
            <button type="button" x-on:click="reveal()" x-bind:disabled="busy || password === ''" class="admin-secret-button px-3 text-sm font-semibold">{{ __('admin.settings.secrets.confirm') }}</button>
        </div>
        <div class="flex flex-wrap gap-x-4 text-xs font-semibold" x-show="! removed">
            <button type="button" x-cloak x-show="value !== ''" x-on:click="copy()" class="py-1 text-zinc-600 underline underline-offset-2" x-text="copied ? @js(__('admin.settings.secrets.copied')) : @js(__('admin.settings.secrets.copy'))"></button>
            <button type="button" x-on:click="remove()" x-bind:disabled="busy" class="py-1 text-zinc-600 underline underline-offset-2">{{ __('admin.settings.secrets.remove') }}</button>
        </div>
        <p x-cloak x-show="removed" role="status" class="text-xs font-medium text-zinc-600">{{ __('admin.settings.secrets.removed') }}</p>
        <p x-cloak x-show="error !== ''" x-text="error" role="alert" class="text-xs font-medium text-rose-700"></p>
    @elseif ($field['configured'])
        <p class="text-xs font-medium text-zinc-600">{{ __('admin.settings.secrets.from_env') }}</p>
    @endif

    <input
        id="{{ $inputId }}"
        type="password"
        name="settings[{{ $field['key'] }}]"
        value=""
        placeholder="{{ $field['configured'] ? __('admin.settings.secret_configured_placeholder') : $field['placeholder'] }}"
        autocomplete="new-password"
        x-bind:disabled="! providerEnabled"
        class="h-10 w-full min-w-0 rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 text-sm font-medium text-zinc-950 outline-none transition placeholder:text-zinc-400 focus:border-zinc-400 focus:bg-white focus:ring-4 focus:ring-zinc-100"
    >

    @error('settings.'.$field['key'])
        <span class="block text-xs font-medium text-rose-700">{{ $message }}</span>
    @enderror
</div>
