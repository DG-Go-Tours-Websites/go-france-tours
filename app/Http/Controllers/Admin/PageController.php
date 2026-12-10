<?php

namespace App\Http\Controllers\Admin;

use App\Models\Page;
use Illuminate\Http\Request;

class PageController extends AdminController
{
    /** Editable home page text (key => [label, default shown when blank]). */
    public const HOME_TEXT = [
        'hero_h1' => ['Hero headline (H1). Put *stars* around the words to highlight in the red box', 'Find the best value vacation *Trip to France*'],
        'hero_sub' => ['Line above the hero survey', 'Complete the Survey Below for Exclusive Access to Our Top Package Deals'],
        'tours_title' => ['Tour types title', 'The Perfect Way to Explore France'],
        'tours_intro' => ['Tour types intro', 'At Go France Tours, we offer three carefully designed ways to experience France, giving you the freedom to travel in the style that suits you best.'],
        'featured_title' => ['Packages title', 'Top All-Inclusive Tours You’ll Love'],
        'featured_intro' => ['Packages intro', 'Our France tours include accommodations, select meals, transfers, and experiences — designed for comfort, ease, and memorable moments.'],
    ];

    public function index()
    {
        return view('admin.pages.index', ['pages' => Page::whereNot('key', 'thank-you')->orderBy('id')->get()]);
    }

    public function edit(Page $page)
    {
        return view('admin.pages.edit', ['page' => $page, 'homeText' => self::HOME_TEXT]);
    }

    public function update(Request $request, Page $page)
    {
        $this->stripBrandFromSeoTitle($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'content' => ['nullable', 'string', 'max:100000'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'text' => ['nullable', 'array'],
            'text.*' => ['nullable', 'string', 'max:500'],
        ] + $this->imageRules('hero'));

        $pageData = $page->data ?? [];
        if ($page->key === 'home') {
            foreach (array_keys(self::HOME_TEXT) as $k) {
                $pageData[$k] = $data['text'][$k] ?? '';
            }
            $pageData['hero_image'] = $this->handleImage($request, 'hero', $pageData['hero_image'] ?? null);
        }

        $page->update([
            'title' => $data['title'],
            'content' => $page->key === 'home' ? null : $this->clean($data['content'] ?? null),
            'data' => $pageData,
            'seo_title' => $data['seo_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'noindex' => $request->boolean('noindex'),
        ]);

        return redirect()->route('admin.pages.edit', $page)->with('status', 'Page saved.');
    }
}
