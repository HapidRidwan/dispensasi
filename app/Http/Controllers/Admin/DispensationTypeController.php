<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DispensationType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DispensationTypeController extends Controller
{
    public function index(Request $request)
    {
        $types = DispensationType::query()
            ->with('parent')
            ->when($request->filled('q'), function ($query) use ($request) {
                $search = $request->string('q')->trim()->toString();
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('category', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%')
                        ->orWhereHas('parent', fn ($parent) => $parent->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.dispensation-types.index', [
            'types' => $types,
            'activityParents' => DispensationType::query()
                ->where('category', DispensationType::CATEGORY_ACTIVITY)
                ->whereNull('parent_id')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:STUDENT,ACTIVITY,TEACHER'],
            'parent_id' => ['nullable', 'integer', Rule::exists('dispensation_types', 'id')->where('category', DispensationType::CATEGORY_ACTIVITY)->whereNull('parent_id')],
            'description' => ['nullable', 'string'],
        ]);

        if (filled($data['parent_id'] ?? null) && $data['category'] !== DispensationType::CATEGORY_ACTIVITY) {
            return back()->withErrors(['parent_id' => 'Subjenis hanya dapat dibuat di bawah kategori kegiatan.'])->withInput();
        }

        DispensationType::create($data + ['is_active' => true]);

        return back()->with('status', 'Jenis dispensasi dibuat.');
    }

    public function update(Request $request, DispensationType $dispensationType): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:STUDENT,ACTIVITY,TEACHER'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('dispensation_types', 'id')
                    ->where('category', DispensationType::CATEGORY_ACTIVITY)
                    ->whereNull('parent_id'),
            ],
            'description' => ['nullable', 'string'],
        ]);

        if (($dispensationType->parent_id !== null || filled($data['parent_id'] ?? null))
            && $data['category'] !== DispensationType::CATEGORY_ACTIVITY) {
            return back()->withErrors(['parent_id' => 'Subjenis hanya dapat dibuat di bawah kategori kegiatan.'])->withInput();
        }

        if ((int) ($data['parent_id'] ?? 0) === $dispensationType->id) {
            return back()->withErrors(['parent_id' => 'Jenis tidak dapat menjadi induk bagi dirinya sendiri.'])->withInput();
        }

        if ($dispensationType->children()->exists()
            && ($data['category'] !== DispensationType::CATEGORY_ACTIVITY || filled($data['parent_id'] ?? null))) {
            return back()->withErrors(['category' => 'Jenis yang memiliki subjenis tidak dapat dipindahkan atau diubah kategorinya.'])->withInput();
        }

        $dispensationType->update($data);

        return back()->with('status', 'Jenis dispensasi diperbarui.');
    }

    public function toggleActive(DispensationType $dispensationType): RedirectResponse
    {
        $dispensationType->update(['is_active' => ! $dispensationType->is_active]);

        return back()->with('status', 'Status diperbarui.');
    }
}
