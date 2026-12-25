@php($button = 'inline-flex min-h-11 items-center justify-center rounded-full border border-zinc-300 bg-white px-4 text-sm font-semibold text-zinc-700')
<section id="data" class="admin-panel !rounded-[20px] !p-4 sm:!p-5">
    <h2 class="text-base font-semibold tracking-tight text-zinc-950">{{ __('admin.data.title') }}</h2>

    @if ($errors->data->any())
        <p role="alert" class="mt-3 text-sm font-semibold text-rose-700">{{ $errors->data->first() }}</p>
    @endif

    <div class="mt-4 grid gap-6 lg:grid-cols-2">
        <div class="min-w-0 space-y-3">
            <h3 class="text-sm font-semibold text-zinc-900">{{ __('admin.data.csv_title') }}</h3>
            <p class="text-sm leading-6 text-zinc-600">{{ __('admin.data.csv_help') }}</p>
            <a href="{{ route('admin.data.export') }}" class="{{ $button }}">{{ __('admin.data.export') }}</a>
            <form method="POST" action="{{ route('admin.data.import') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <label class="block space-y-1">
                    <span class="block text-xs font-semibold text-zinc-600">{{ __('admin.data.import.file') }}</span>
                    <input type="file" name="csv" accept=".csv,text/csv" required class="block w-full min-w-0 text-sm text-zinc-700">
                </label>
                <button type="submit" class="{{ $button }}">{{ __('admin.data.import.submit') }}</button>
            </form>
            @if (session('import_errors'))
                <ul class="list-disc space-y-1 pl-5 text-sm text-rose-700">
                    @foreach (session('import_errors') as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="min-w-0 space-y-3">
            <h3 class="text-sm font-semibold text-zinc-900">{{ __('admin.data.backups.title') }}</h3>
            <p class="text-sm leading-6 text-zinc-600">{{ __('admin.data.backups.help') }}</p>
            <form method="POST" action="{{ route('admin.data.backups.store') }}">
                @csrf
                <button type="submit" class="{{ $button }}">{{ __('admin.data.backups.create') }}</button>
            </form>

            <form method="POST" action="{{ route('admin.data.restore') }}" enctype="multipart/form-data" class="space-y-3 border-t border-zinc-200 pt-3">
                @csrf
                <input type="text" value="{{ auth()->user()?->login }}" autocomplete="username" class="hidden" tabindex="-1" aria-hidden="true" readonly>
                <label class="block space-y-1">
                    <span class="block text-xs font-semibold text-zinc-600">{{ __('admin.data.backups.password') }}</span>
                    <input type="password" name="data_password" required autocomplete="current-password" class="h-11 w-full min-w-0 rounded-lg border border-zinc-200 bg-zinc-50 px-3 text-sm text-zinc-950">
                </label>
                <ul class="space-y-2">
                    @forelse ($backups as $backup)
                        <li class="rounded-xl border border-zinc-200 p-3">
                            <p class="text-sm font-semibold text-zinc-900">{{ $backup['created_at']->isoFormat('LLL') }}</p>
                            <p class="text-xs text-zinc-500">{{ __('admin.data.backups.reasons.'.$backup['reason']) }} · {{ __('admin.data.backups.size', ['size' => max(1, (int) ceil($backup['size'] / 1024))]) }}</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <button type="submit" formnovalidate formaction="{{ route('admin.data.backups.download', $backup['filename']) }}" class="{{ $button }}">{{ __('admin.data.backups.download') }}</button>
                                <button type="submit" formnovalidate formaction="{{ route('admin.data.backups.restore', $backup['filename']) }}" onclick="return confirm(@js(__('admin.data.restore.confirm')))" class="{{ $button }}">{{ __('admin.data.restore.submit') }}</button>
                                <button type="submit" formnovalidate formaction="{{ route('admin.data.backups.delete', $backup['filename']) }}" onclick="return confirm(@js(__('admin.data.backups.confirm_delete')))" class="{{ $button }}">{{ __('admin.collection.actions.delete') }}</button>
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-zinc-600">{{ __('admin.data.backups.empty') }}</li>
                    @endforelse
                </ul>
                <label class="block space-y-1">
                    <span class="block text-xs font-semibold text-zinc-600">{{ __('admin.data.restore.file') }}</span>
                    <input type="file" name="archive" accept=".zip,application/zip" class="block w-full min-w-0 text-sm text-zinc-700">
                    <span class="block text-xs text-zinc-500">{{ __('admin.data.restore.limit', ['size' => ini_get('upload_max_filesize')]) }}</span>
                </label>
                <button type="submit" onclick="return confirm(@js(__('admin.data.restore.confirm')))" class="{{ $button }}">{{ __('admin.data.restore.upload') }}</button>
            </form>
        </div>
    </div>
</section>
