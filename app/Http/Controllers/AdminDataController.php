<?php

namespace App\Http\Controllers;

use App\Services\Backups\BackupService;
use App\Services\Backups\RestoreService;
use App\Services\Library\CollectionCsv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AdminDataController extends Controller
{
    public function export(CollectionCsv $csv): StreamedResponse
    {
        // French spreadsheets expect semicolons, English ones commas.
        $delimiter = app()->getLocale() === 'fr' ? ';' : ',';

        return response()->streamDownload(function () use ($csv, $delimiter): void {
            $csv->export(fopen('php://output', 'w'), $delimiter);
        }, 'shelfvault-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request, CollectionCsv $csv): RedirectResponse
    {
        $request->validateWithBag('data', ['csv' => ['required', 'file', 'extensions:csv,txt', 'max:10240']], [], ['csv' => __('admin.data.import.file')]);
        set_time_limit(0);

        try {
            $report = $csv->import($request->file('csv')->getRealPath());
        } catch (RuntimeException $exception) {
            return $this->back('settings_error', $exception->getMessage());
        }

        return $this->back('status', __('admin.data.import.done', Arr::except($report, 'errors')))->with('import_errors', $report['errors']);
    }

    public function createBackup(BackupService $backups): RedirectResponse
    {
        set_time_limit(0);

        try {
            $backups->create('manual');
        } catch (Throwable $exception) {
            report($exception);

            return $this->back('settings_error', __('admin.data.backups.failed'));
        }

        return $this->back('status', __('admin.data.backups.created'));
    }

    /** A backup holds the configuration and every key, so leaving the server always needs the password. */
    public function downloadBackup(Request $request, BackupService $backups, string $filename): BinaryFileResponse
    {
        $this->confirmPassword($request);

        return response()->download($this->backupPath($backups, $filename), $filename, ['Cache-Control' => 'no-store, private']);
    }

    public function deleteBackup(Request $request, BackupService $backups, string $filename): RedirectResponse
    {
        $this->confirmPassword($request);
        unlink($this->backupPath($backups, $filename));

        return $this->back('status', __('admin.data.backups.deleted'));
    }

    public function restoreBackup(Request $request, BackupService $backups, RestoreService $restore, string $filename): RedirectResponse
    {
        $this->confirmPassword($request);

        return $this->runRestore($restore, $this->backupPath($backups, $filename));
    }

    public function restoreUpload(Request $request, RestoreService $restore): RedirectResponse
    {
        $this->confirmPassword($request);
        $request->validateWithBag('data', ['archive' => ['required', 'file', 'extensions:zip']], [], ['archive' => __('admin.data.restore.file')]);

        return $this->runRestore($restore, $request->file('archive')->getRealPath());
    }

    private function runRestore(RestoreService $restore, string $path): RedirectResponse
    {
        set_time_limit(0);

        try {
            $report = $restore->restore($path);
        } catch (RuntimeException $exception) {
            return $this->back('settings_error', $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);

            return $this->back('settings_error', __('admin.data.restore.failed'));
        }

        return $this->back('status', __('admin.data.restore.done', $report).($report['skipped_secrets'] > 0 ? ' '.__('admin.data.restore.secrets') : ''));
    }

    private function confirmPassword(Request $request): void
    {
        $request->validateWithBag('data', ['data_password' => ['required', 'string', 'current_password']], [], ['data_password' => __('admin.auth.password_label')]);
    }

    private function backupPath(BackupService $backups, string $filename): string
    {
        $path = $backups->path($filename);

        abort_if($path === null, 404);

        return $path;
    }

    private function back(string $key, string $message): RedirectResponse
    {
        return redirect()->to(route('admin.settings.index').'#data')->with($key, $message);
    }
}
