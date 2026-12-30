<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FeatureStatus;
use App\Http\Controllers\Controller;
use App\Models\Feature;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FeatureController extends Controller
{
    public function index(): View
    {
        return view('admin.features', ['features' => Feature::query()->orderBy('sort_order')->get()]);
    }

    public function update(Request $request, Feature $feature): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(FeatureStatus::class)
            ->when(! $feature->is_built, fn ($rule) => $rule->except(FeatureStatus::Live))]]);
        $feature->update($data);

        return back()->with('done', "{$feature->name} updated.");
    }
}
