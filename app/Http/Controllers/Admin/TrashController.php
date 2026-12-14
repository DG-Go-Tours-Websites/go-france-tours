<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Support\Versioning\History;
use App\Support\Versioning\Trash;
use Illuminate\Http\Request;

/** Admin > Trash (Administrators only): put deleted content back, or delete it for good after re-entering the password. */
class TrashController extends AdminController
{
    public function index()
    {
        $items = collect();
        foreach (Trash::TYPES as $type => $class) {
            foreach (Trash::query($type)->orderByDesc('deleted_at')->get() as $item) {
                $items->push([
                    'type' => $type, 'area' => ActivityLog::TYPES[$class], 'id' => $item->getKey(), 'label' => Trash::label($item),
                    'deleted_at' => $item->deleted_at, 'purge_at' => $item->deleted_at->copy()->addDays(Trash::KEEP_DAYS),
                ]);
            }
        }

        return view('admin.trash', ['items' => $items->sortByDesc('deleted_at')->values()]);
    }

    public function restore(string $type, int $id)
    {
        $item = Trash::find($type, $id);
        $warnings = History::track($item, fn () => Trash::restore($item));

        return back()->with('status', '"'.Trash::label($item).'" restored.'.($warnings ? ' Warning: '.implode(' ', $warnings) : ''));
    }

    public function destroy(Request $request, string $type, int $id)
    {
        // no passkeys or two-factor in this project: the password is asked again
        $request->validate(['password' => ['required', 'string', 'current_password:admin']], ['password.current_password' => 'That password is not correct. Nothing was deleted.']);
        $item = Trash::find($type, $id);
        if ($why = Trash::blocker($item)) {
            return back()->withErrors(['delete' => '"'.Trash::label($item).'" cannot be deleted yet. '.$why]);
        }
        History::track($item, fn () => Trash::destroy($item));

        return back()->with('status', '"'.Trash::label($item).'" deleted permanently.');
    }
}
