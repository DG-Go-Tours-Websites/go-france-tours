<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Models\AdminUser;
use App\Models\Package;
use App\Support\Versioning\Restorer;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Admin > History: who changed what and when, with side-by-side comparison. Administrators see everything and can
 * restore; Editors can read the entries of the areas they work in. Entries cannot be edited or deleted.
 */
class HistoryController extends AdminController
{
    /** What Editors may read: the content of their own areas, not settings, accounts or logins. */
    private const EDITOR_TYPES = ['Package', 'Tour type', 'Destination', 'Travel style', 'Page', 'Travel guide', 'Media'];

    public function index(Request $request)
    {
        $f = $request->validate([
            'user' => ['nullable', 'string', 'max:190'], 'action' => ['nullable', 'string', 'max:30'], 'area' => ['nullable', 'string', 'max:60'],
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date'], 'q' => ['nullable', 'string', 'max:100'],
        ]);
        $visible = fn () => ActivityLog::query()->when($request->user('admin')->isEditor(), fn ($q) => $q->whereIn('subject_type', self::EDITOR_TYPES));

        $logs = $visible()
            ->when($f['user'] ?? null, fn ($q, $v) => $q->where('user_email', $v))
            ->when($f['action'] ?? null, fn ($q, $v) => $q->where('action', $v))
            ->when($f['area'] ?? null, fn ($q, $v) => $q->where('subject_type', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', $v.' 00:00:00'))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->where('created_at', '<=', $v.' 23:59:59'))
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('summary', 'like', "%{$v}%")->orWhere('subject_label', 'like', "%{$v}%")))
            // the snapshots are large: only note whether there are any
            ->select(['id', 'user_name', 'user_email', 'action', 'subject_type', 'subject_label', 'summary', 'changes', 'ip', 'created_at'])
            ->selectRaw('(snapshot_before IS NOT NULL OR snapshot_after IS NOT NULL) AS has_versions')
            ->latest('created_at')->latest('id')
            ->paginate(10)->withQueryString();

        return view('admin.history', [
            'logs' => $logs,
            'users' => $visible()->whereNotNull('user_email')->distinct()->orderBy('user_email')->pluck('user_name', 'user_email'),
            'areas' => $visible()->whereNotNull('subject_type')->distinct()->orderBy('subject_type')->pluck('subject_type'),
        ]);
    }

    public function show(Request $request, ActivityLog $log)
    {
        $this->authorizeView($request->user('admin'), $log);
        abort_if($log->snapshot_before === null && $log->snapshot_after === null, 404);
        $version = $request->query('version');
        if (! in_array($version, ['before', 'after'], true)) {
            $version = $log->snapshot_before !== null ? 'before' : 'after';
        }

        return view('admin.history-show', ['log' => $log, 'r' => new Restorer($log, $version)]);
    }

    /** Step two: what exactly will change, with warnings. Nothing is saved yet. */
    public function confirm(Request $request, ActivityLog $log)
    {
        [$r, $fields] = $this->chosen($request, $log);
        if ($why = $r->unavailable()) {
            return $this->back($r, $why);
        }
        if (! $fields && ! $r->rebuilds() && ! $r->item?->deleted_at) {
            return $this->back($r, 'Choose at least one field that differs from the current version.');
        }

        return $this->confirmation($r, $fields);
    }

    public function restore(Request $request, ActivityLog $log)
    {
        [$r, $fields] = $this->chosen($request, $log);
        $new = $request->validate(['new_slug' => ['nullable', 'string', 'max:150']])['new_slug'] ?? null;

        try {
            [$changed, $warnings] = $r->apply($fields, $new);
        } catch (ValidationException $e) {
            if (isset($e->errors()['new_slug'])) {
                return $this->confirmation($r, $fields)->withErrors($e->errors());
            }

            return redirect()->route('admin.history.show', [$log, 'version' => $r->version])->withErrors($e->errors());
        }

        $message = $changed ? 'Restored. The restore is in the History, so it can be undone.' : 'Nothing to restore: the item already matches.';

        return redirect()->route('admin.history.index')->with('status', $message.($warnings ? ' Note: '.implode(' ', $warnings) : ''));
    }

    private function chosen(Request $request, ActivityLog $log): array
    {
        $d = $request->validate(['version' => ['required', 'in:before,after'], 'fields' => ['nullable', 'array'], 'fields.*' => ['string', 'max:60']]);
        $r = new Restorer($log, $d['version']);
        $fields = $r->rebuilds() ? $r->fields() : array_values(array_intersect($d['fields'] ?? [], $r->fields()));

        return [$r, $fields];
    }

    private function confirmation(Restorer $r, array $fields)
    {
        [$data, $warnings] = $r->merged($fields);
        $slugTaken = array_key_exists('slug', $data) && $r->slugTaken($data['slug']);

        return view('admin.history-confirm', ['log' => $r->log, 'r' => $r, 'fields' => $fields, 'warnings' => $warnings, 'slugTaken' => $slugTaken, 'slug' => $data['slug'] ?? null]);
    }

    private function back(Restorer $r, string $error)
    {
        return redirect()->route('admin.history.show', [$r->log, 'version' => $r->version])->withErrors(['restore' => $error]);
    }

    private function authorizeView(AdminUser $user, ActivityLog $log): void
    {
        abort_if($user->isEditor() && ! in_array($log->subject_type, self::EDITOR_TYPES, true), 403, 'Your role does not have access to this entry.');
    }
}
