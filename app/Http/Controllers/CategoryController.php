<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('category', [
            'name' => [
                'required',
                'string',
                'max:60',
                Rule::unique('categories', 'name')->where('user_id', $request->user()->id),
            ],
            'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $request->user()->categories()->create($data);

        return back()->with('status', 'Category added.');
    }

    /**
     * Tasks keep existing; their category_id becomes NULL (ON DELETE SET NULL).
     */
    public function destroy(Category $category): RedirectResponse
    {
        $this->authorizeOwner($category);

        $category->delete();

        return back()->with('status', 'Category removed.');
    }
}
