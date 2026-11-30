<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\UpdateLog;
use App\Services\Updater;
use Illuminate\Http\Request;

class UpdateController extends Controller
{
    private function pendingPath(): string
    {
        $dir = storage_path('app/updates');
        if (! is_dir($dir)) {
            mkdir($dir, 0700, true);
        }

        return $dir.'/pending.zip';
    }

    public function index(Updater $updater)
    {
        $pending = null;
        if (is_file($this->pendingPath())) {
            try {
                $pending = $updater->inspect($this->pendingPath());
            } catch (\Throwable $e) {
                @unlink($this->pendingPath());
            }
        }

        $backups = collect(glob(Updater::backupDir().'/*') ?: [])
            ->map(fn ($f) => ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)])
            ->sortByDesc('time')->values();

        return view('super.update', [
            'version' => $updater->currentVersion(),
            'pending' => $pending,
            'logs' => UpdateLog::with('user')->latest('id')->take(20)->get(),
            'backups' => $backups,
            'limits' => ['upload' => ini_get('upload_max_filesize'), 'post' => ini_get('post_max_size')],
            'obsolete' => ($m = app(\App\Services\Maintenance::class))->obsoleteFiles(),
            'hasList' => (bool) $m->releaseFiles(),
            'usage' => $m->usage(),
        ]);
    }

    /** Clear caches, old logs and leftover temporary files. */
    public function clearCache(\App\Services\Maintenance $m)
    {
        $r = $m->clearCaches();

        return back()->with('success', 'Cache cleared. '.implode(' ', $r['steps']).($r['freed'] > 1024 ? ' Freed '.number_format($r['freed'] / 1048576, 1).' MB.' : ''));
    }

    /** Remove code files left from earlier versions (a code backup is made first). */
    public function removeOldFiles(Request $request, \App\Services\Maintenance $m, Updater $updater)
    {
        $request->validate(['password' => ['required', 'current_password']], ['password.current_password' => 'Wrong password.']);
        if (! $m->obsoleteFiles()) {
            return back()->with('success', 'No old files found. Everything is clean.');
        }
        $backup = $updater->backupCode(false);
        $r = $m->removeObsolete();
        $m->clearCaches();
        UpdateLog::create(['action' => 'cleanup', 'from_version' => $updater->currentVersion(), 'to_version' => $updater->currentVersion(), 'status' => 'success',
            'message' => $r['files'].' old file(s) removed.', 'code_backup' => $backup, 'user_id' => $request->user()->id]);

        return back()->with('success', $r['files'].' old file(s) removed ('.number_format($r['bytes'] / 1024, 1).' KB). A code backup was saved first.');
    }

    /** Step 1: upload and check the package (nothing changes yet). */
    public function upload(Request $request, Updater $updater)
    {
        $request->validate([
            'package' => ['required', 'file', 'max:307200'],
            'password' => ['required', 'current_password'],
        ], [
            'package.uploaded' => 'The file could not be uploaded. It may be bigger than the server allows ('.ini_get('upload_max_filesize').'). Increase "upload_max_filesize" and "post_max_size" in hPanel → PHP Configuration → PHP options.',
            'password.current_password' => 'Wrong password.',
        ]);

        $request->file('package')->move(dirname($this->pendingPath()), basename($this->pendingPath()));
        try {
            $m = $updater->inspect($this->pendingPath());
        } catch (\Throwable $e) {
            @unlink($this->pendingPath());

            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('super.update')->with('success', "Package checked: version {$m['version']} with {$m['files']} files. Review below and click Update now.");
    }

    /**
     * Step 1 in small parts (1 MB each) so any server upload limit works. The browser sends part 0 with the password,
     * then the other parts; after the last part the file is put together and checked.
     */
    public function uploadChunk(Request $request, Updater $updater)
    {
        $data = $request->validate([
            'token' => ['required', 'regex:/^[a-f0-9]{32}$/'],
            'index' => ['required', 'integer', 'min:0'],
            'total' => ['required', 'integer', 'min:1', 'max:300'],
            'chunk' => ['required', 'file', 'max:2048'],
        ], ['chunk.uploaded' => 'A part of the file could not be uploaded. Please try again.']);
        $index = (int) $data['index'];
        $total = (int) $data['total'];
        abort_if($index >= $total, 422);

        if ($index === 0) {
            $request->validate(['password' => ['required', 'current_password']], ['password.current_password' => 'Wrong password.']);
            $request->session()->put('update_upload_token', $data['token']);
        } elseif ($request->session()->get('update_upload_token') !== $data['token']) {
            return response()->json(['message' => 'Upload expired. Please choose the file again.'], 422);
        }

        $dir = dirname($this->pendingPath()).'/chunks/'.$data['token'];
        if (! is_dir($dir)) {
            mkdir($dir, 0700, true);
        }
        $request->file('chunk')->move($dir, (string) $index);

        if ($index < $total - 1) {
            return response()->json(['ok' => true]);
        }

        // last part: put the file together
        $out = fopen($this->pendingPath(), 'wb');
        for ($i = 0; $i < $total; $i++) {
            $part = $dir.'/'.$i;
            if (! is_file($part)) {
                fclose($out);
                @unlink($this->pendingPath());
                $this->removeDir($dir);

                return response()->json(['message' => 'A part of the file is missing. Please try again.'], 422);
            }
            $in = fopen($part, 'rb');
            stream_copy_to_stream($in, $out);
            fclose($in);
        }
        fclose($out);
        $this->removeDir($dir);
        $request->session()->forget('update_upload_token');

        try {
            $m = $updater->inspect($this->pendingPath());
        } catch (\Throwable $e) {
            @unlink($this->pendingPath());

            return response()->json(['message' => $e->getMessage()], 422);
        }
        $request->session()->flash('success', "Package checked: version {$m['version']} with {$m['files']} files. Review below and click Update now.");

        return response()->json(['done' => true, 'redirect' => route('super.update')]);
    }

    private function removeDir(string $dir): void
    {
        foreach (glob($dir.'/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($dir);
    }

    /** Step 2: apply the checked package. */
    public function apply(Request $request, Updater $updater)
    {
        abort_unless(is_file($this->pendingPath()), 404);

        try {
            $log = $updater->apply($this->pendingPath(), $request->user()->id);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('super.update')->with('error', $e->getMessage());
        } finally {
            @unlink($this->pendingPath());
        }

        return redirect()->route('super.update')->with('success', "Updated from {$log->from_version} to {$log->to_version}. Backups were saved first.");
    }

    public function cancel()
    {
        @unlink($this->pendingPath());

        return back()->with('success', 'Pending update removed.');
    }

    public function rollback(Request $request, UpdateLog $log, Updater $updater)
    {
        $request->validate(['password' => ['required', 'current_password']], ['password.current_password' => 'Wrong password.']);
        try {
            $r = $updater->rollback($log, $request->user()->id);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Code restored to version {$r->to_version}.");
    }

    public function download(string $file)
    {
        $path = Updater::backupDir().'/'.basename($file);
        abort_unless(is_file($path), 404);

        return response()->download($path);
    }
}
