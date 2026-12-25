<button
    type="button"
    class="theme-switch"
    x-data="{ choice: document.documentElement.dataset.themeChoice, labels: @js(__('library.theme')) }"
    x-on:click="choice = nextTheme(); $dispatch('theme-changed', choice)"
    x-on:theme-changed.window="choice = $event.detail"
    x-bind:aria-label="labels[choice]"
    x-bind:title="labels[choice]"
>
    @foreach (['auto' => 'theme-auto', 'light' => 'sun', 'dark' => 'moon'] as $choice => $icon)
        <span class="theme-switch-{{ $choice }}">@include('admin.icon', ['name' => $icon, 'class' => 'h-5 w-5'])</span>
    @endforeach
    @isset($withLabel)
        <span x-text="labels[choice]"></span>
    @endisset
</button>
