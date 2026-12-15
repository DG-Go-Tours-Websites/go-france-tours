<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SyncEnquiryToGhl;
use App\Models\Enquiry;
use App\Services\Ghl\GhlClient;
use Illuminate\Http\Request;

class EnquiryController extends Controller
{
    /** @return string[] */
    private function formsWanted(Request $request): array
    {
        return $request->filled('only') ? [(string) $request->input('only')] : array_values(array_filter((array) $request->input('form')));
    }

    private function filtered(Request $request)
    {
        return Enquiry::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $request->input('q')).'%';
                $q->where(fn ($w) => $w->where('first_name', 'like', $term)->orWhere('last_name', 'like', $term)
                    ->orWhere('email', 'like', $term)->orWhere('phone_e164', 'like', $term)->orWhere('package_name', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('source'), fn ($q) => $q->where('source', $request->input('source')))
            // "only" = the Export CSV button of one form in the export panel; otherwise the form filter of the list
            ->when($this->formsWanted($request), fn ($q, $forms) => $q->whereIn('form_name', $forms))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->input('to')))
            ->latest();
    }

    public function index(Request $request)
    {
        return view('admin.enquiries.index', [
            'enquiries' => $this->filtered($request)->paginate(25)->withQueryString(),
            'sources' => Enquiry::whereNotNull('source')->distinct()->orderBy('source')->pluck('source'),
            'forms' => $this->formOptions(),
            // export panel: how many enquiries each form has under the filters now applied
            'formCounts' => $this->filtered($request)->reorder()->selectRaw('form_name, count(*) AS c')->groupBy('form_name')->pluck('c', 'form_name'),
        ]);
    }

    public function show(Enquiry $enquiry, GhlClient $ghl)
    {
        return view('admin.enquiries.show', ['e' => $enquiry->load('package'), 'ghlOn' => $ghl->enabled()]);
    }

    public function update(Request $request, Enquiry $enquiry)
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(config('gofrance.statuses')))],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $enquiry->update($data);

        return back()->with('status', 'Enquiry updated.');
    }

    public function destroy(Enquiry $enquiry)
    {
        $enquiry->delete();

        return redirect()->route('admin.enquiries.index')->with('status', 'Enquiry deleted.');
    }

    public function retryGhl(Enquiry $enquiry, GhlClient $ghl)
    {
        if (! $ghl->enabled()) {
            return back()->withErrors(['ghl' => 'GoHighLevel is switched off: GHL_API_TOKEN / GHL_LOCATION_ID are empty in .env.']);
        }
        $enquiry->update(['ghl_status' => 'pending', 'ghl_error' => null]);
        try {
            SyncEnquiryToGhl::dispatch($enquiry->id);
        } catch (\Throwable $e) {
            // The job records its own failure on the enquiry.
        }

        return back()->with('status', 'GoHighLevel sync queued. Refresh in a moment to see the result.');
    }

    /** Sends this enquiry to the Google Sheet right now (synchronously) so the result shows straight away. */
    public function retrySheet(Enquiry $enquiry, \App\Services\SheetsService $sheets)
    {
        if (! $sheets->enabled()) {
            return back()->withErrors(['sheet' => 'Google Sheets is off or has no URL saved. Check Admin > Google Sheets.']);
        }
        try {
            $sheets->send($sheets->row($enquiry), \App\Services\SheetsService::tabFor($enquiry->form_name));
            $enquiry->update(['sheet_status' => 'synced', 'sheet_error' => null, 'sheet_synced_at' => now()]);
        } catch (\Throwable $e) {
            $enquiry->update(['sheet_status' => 'failed', 'sheet_error' => mb_substr($e->getMessage(), 0, 500)]);

            return back()->withErrors(['sheet' => $e->getMessage()]);
        }

        return back()->with('status', 'Row added to the Google Sheet.');
    }

    /** form_name => label, for every form that is configured or already has enquiries. */
    private function formOptions(): array
    {
        $forms = config('gofrance.form_names');
        foreach (Enquiry::query()->distinct()->pluck('form_name') as $name) {
            $forms[$name] ??= $name;
        }

        return $forms;
    }

    public function export(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from'],
            'form' => ['nullable', 'array'], 'form.*' => ['string', 'max:60'], 'only' => ['nullable', 'string', 'max:60'],
            'status' => ['nullable', 'string', 'max:30'], 'source' => ['nullable', 'string', 'max:100'], 'q' => ['nullable', 'string', 'max:100'],
        ], ['to.after_or_equal' => 'The end date must be on or after the start date.']);

        if (! $this->filtered($request)->exists()) {
            return back()->withInput()->with('export_error', 'No enquiries match those dates and forms, so there is nothing to export.');
        }

        $range = ($request->filled('from') ? '-from-'.$request->input('from') : '').($request->filled('to') ? '-to-'.$request->input('to') : '');
        $only = $request->filled('only') ? '-'.preg_replace('/[^a-z0-9_]+/i', '', (string) $request->input('only')) : '';
        $cols = ['id', 'created_at', 'status', 'form_name', 'first_name', 'last_name', 'email', 'phone_e164', 'package_name', 'travel_date',
            'time_of_year', 'group_size', 'nights', 'second_quote', 'special_request', 'source', 'ghl_status', 'consent_given', 'consented_at', 'terms_version', 'ip_address', 'page_url'];
        $always = ['id', 'created_at', 'status', 'form_name', 'first_name', 'last_name', 'email', 'phone_e164']; // kept even if a file has them all empty
        $touch = ['utm_source_last' => 'utm_source', 'utm_campaign_last' => 'utm_campaign', 'gclid_last' => 'gclid'];
        $safe = fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v; // stop spreadsheet formula injection
        $value = fn ($e, $c) => is_bool($e->$c) ? ($e->$c ? 'yes' : 'no') : (string) $e->$c;

        // Each file has only the columns its form(s) fill in: one pass finds the columns that have a value
        // (every quiz answer becomes its own column), the second pass writes the file.
        $filled = [];
        $quizKeys = [];
        $this->filtered($request)->reorder()->chunk(500, function ($rows) use (&$filled, &$quizKeys, $cols, $touch, $value) {
            foreach ($rows as $e) {
                foreach ($cols as $c) {
                    if ($value($e, $c) !== '' && $value($e, $c) !== 'no') {
                        $filled[$c] = true;
                    }
                }
                foreach (($e->quiz_answers ?: []) as $k => $a) {
                    $quizKeys[$k] = true;
                }
                foreach ($touch as $h => $key) {
                    if (filled($e->last_touch[$key] ?? null)) {
                        $filled[$h] = true;
                    }
                }
            }
        });
        $keep = array_values(array_filter($cols, fn ($c) => isset($filled[$c]) || in_array($c, $always, true)));
        $keepTouch = array_filter($touch, fn ($key, $h) => isset($filled[$h]), ARRAY_FILTER_USE_BOTH);
        $quiz = array_keys($quizKeys);
        $query = $this->filtered($request);

        return response()->streamDownload(function () use ($query, $keep, $keepTouch, $quiz, $safe, $value) {
            $out = fopen('php://output', 'w');
            fputcsv($out, array_merge($keep, array_map(fn ($k) => 'quiz_'.$k, $quiz), array_keys($keepTouch)));
            $query->chunk(500, function ($rows) use ($out, $keep, $keepTouch, $quiz, $safe, $value) {
                foreach ($rows as $e) {
                    $line = array_map(fn ($c) => $safe($value($e, $c)), $keep);
                    foreach ($quiz as $k) {
                        $line[] = $safe((string) ($e->quiz_answers[$k] ?? ''));
                    }
                    foreach ($keepTouch as $key) {
                        $line[] = $safe((string) ($e->last_touch[$key] ?? ''));
                    }
                    fputcsv($out, $line);
                }
            });
            fclose($out);
        }, 'enquiries-'.now()->format('Y-m-d').$only.$range.'.csv', ['Content-Type' => 'text/csv']);
    }
}
