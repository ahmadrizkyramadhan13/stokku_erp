<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use App\Models\Recipe;

class RecipeController extends Controller
{
    /**
     * Decode dan validasi ketat struktur JSON komposisi bahan baku resep.
     */
    protected function validateIngredientsPayload(string $rawJson): array
    {
        $decoded = json_decode($rawJson, true);
        if (! is_array($decoded) || count($decoded) === 0 || ! array_is_list($decoded)) {
            throw ValidationException::withMessages([
                'ingredients' => ['Komposisi bahan baku harus berupa daftar JSON minimal 1 item yang valid.'],
            ]);
        }

        $validator = Validator::make(['items' => $decoded], [
            'items'                 => ['required', 'array', 'min:1'],
            'items.*.ingredient_id' => ['nullable', 'integer', 'exists:ingredients,id'],
            'items.*.name'          => ['required_without:items.*.ingredient_id', 'nullable', 'string', 'max:255'],
            'items.*.unit'          => ['required_without:items.*.ingredient_id', 'nullable', 'string', 'max:30'],
            'items.*.cost_per_unit' => ['required_without:items.*.ingredient_id', 'nullable', 'numeric', 'min:0'],
            'items.*.quantity'      => ['required', 'numeric', 'gt:0'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated()['items'];
    }

    public function index(Request $request)
    {
        abort_unless($request->user()?->isOwner(), 403, 'Hanya Owner yang dapat mengelola konversi resep dan HPP.');

        $recipes = Recipe::with('items.ingredient')->get();
        $ingredients = \App\Models\Ingredient::orderBy('name')->get();
        return view('recipe.index', compact('recipes', 'ingredients'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->isOwner(), 403, 'Hanya Owner yang dapat menambah konversi resep.');

        $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string',
            'price_eceran' => 'required|numeric|min:0',
            'price_reseller' => 'required|numeric|min:0',
            'price_agen' => 'required|numeric|min:0',
            'packaging_cost' => 'required|numeric|min:0',
            'overhead_cost' => 'required|numeric|min:0',
            'ingredients' => 'required|json',
        ]);

        $ingredientsData = $this->validateIngredientsPayload((string) $request->ingredients);

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $ingredientsData) {
            // 1. Buat Konversi Kemasan Baru
            $recipe = Recipe::create([
                'name' => 'Kemas Ulang ' . $request->name,
                'packaging_cost' => $request->packaging_cost,
                'overhead_cost' => $request->overhead_cost,
            ]);

            foreach ($ingredientsData as $item) {
                // Jika ingredient_id kosong, berarti bahan baru (diketik manual)
                if (empty($item['ingredient_id'])) {
                    $ingredient = \App\Models\Ingredient::create([
                        'name' => $item['name'],
                        'unit' => $item['unit'],
                        'min_stock' => 50, // default
                        'current_stock' => 0, // stok awal 0
                        'cost_per_unit' => $item['cost_per_unit'],
                    ]);
                    $ingredientId = $ingredient->id;
                } else {
                    $ingredientId = $item['ingredient_id'];
                }

                \App\Models\RecipeItem::create([
                    'recipe_id' => $recipe->id,
                    'ingredient_id' => $ingredientId,
                    'quantity' => $item['quantity'],
                ]);
            }

            // 2. Buat Menu Item Baru (Produk Jadi)
            $menu = \App\Models\MenuItem::create([
                'recipe_id' => $recipe->id,
                'name' => $request->name,
                'category' => $request->category,
                'price_eceran' => $request->price_eceran,
                'price_reseller' => $request->price_reseller,
                'price_agen' => $request->price_agen,
                'current_stock' => 0,
                'is_active' => true,
            ]);

            // Hitung HPP Otomatis
            $menu->syncHpp();
        });

        return redirect()->back()->with('success', 'Detail Kemasan dan Komoditas Baru berhasil ditambahkan! Stok otomatis tercatat di gudang.');
    }

    public function edit(Request $request, Recipe $recipe)
    {
        abort_unless($request->user()?->isOwner(), 403, 'Hanya Owner yang dapat mengubah konversi resep.');

        $recipe->load('items.ingredient', 'menuItem');
        $ingredients = \App\Models\Ingredient::orderBy('name')->get();
        return view('recipe.edit', compact('recipe', 'ingredients'));
    }

    public function update(Request $request, Recipe $recipe)
    {
        abort_unless($request->user()?->isOwner(), 403, 'Hanya Owner yang dapat memperbarui konversi resep.');

        $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string',
            'price_eceran' => 'required|numeric|min:0',
            'price_reseller' => 'required|numeric|min:0',
            'price_agen' => 'required|numeric|min:0',
            'packaging_cost' => 'required|numeric|min:0',
            'overhead_cost' => 'required|numeric|min:0',
            'ingredients' => 'required|json',
        ]);

        $ingredientsData = $this->validateIngredientsPayload((string) $request->ingredients);

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $recipe, $ingredientsData) {
            $recipe->update([
                'name' => 'Kemas Ulang ' . $request->name,
                'packaging_cost' => $request->packaging_cost,
                'overhead_cost' => $request->overhead_cost,
            ]);

            // Clear old items
            $recipe->items()->delete();

            foreach ($ingredientsData as $item) {
                if (empty($item['ingredient_id'])) {
                    $ingredient = \App\Models\Ingredient::create([
                        'name' => $item['name'],
                        'unit' => $item['unit'],
                        'min_stock' => 50,
                        'current_stock' => 0,
                        'cost_per_unit' => $item['cost_per_unit'],
                    ]);
                    $ingredientId = $ingredient->id;
                } else {
                    $ingredientId = $item['ingredient_id'];
                }

                \App\Models\RecipeItem::create([
                    'recipe_id' => $recipe->id,
                    'ingredient_id' => $ingredientId,
                    'quantity' => $item['quantity'],
                ]);
            }

            // Update menu item
            $menu = $recipe->menuItem;
            if ($menu) {
                $menu->update([
                    'name' => $request->name,
                    'category' => $request->category,
                    'price_eceran' => $request->price_eceran,
                    'price_reseller' => $request->price_reseller,
                    'price_agen' => $request->price_agen,
                ]);
                $menu->syncHpp();
            }
        });

        return redirect()->route('recipe.index')->with('success', 'Detail kemasan berhasil diperbarui!');
    }

    public function destroy(Request $request, Recipe $recipe)
    {
        abort_unless($request->user()?->isOwner(), 403, 'Hanya Owner yang dapat menghapus konversi resep.');

        $recipe->delete();
        return redirect()->route('recipe.index')->with('success', 'Detail kemasan berhasil dihapus.');
    }
}
