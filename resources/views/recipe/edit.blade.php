<x-app-layout>
    <div x-data="recipeEditManager({{ $ingredients->toJson() }}, {{ json_encode($recipe->items) }})" class="pb-24">
        <div class="px-3 pt-4 pb-4 flex justify-between items-center sticky top-0 md:top-16 z-30 bg-white/90 dark:bg-[#141719]/95 backdrop-blur-md mb-4 shadow-sm dark:shadow-none border-b border-gray-100 dark:border-[#242a2e]">
            <div class="flex items-center space-x-3">
                <a href="{{ route('recipe.index') }}" class="bg-gray-100 dark:bg-[#1c2023] p-2 rounded-full text-gray-500 dark:text-slate-300 hover:bg-gray-200 dark:hover:bg-[#242a2e]">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" /></svg>
                </a>
                <div>
                    <h2 class="text-xl font-extrabold text-gray-900 dark:text-slate-100 tracking-tight">Edit Detail Kemasan</h2>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">{{ $recipe->name }}</p>
                </div>
            </div>
        </div>

        <div class="px-3">
            <form id="recipe-edit-form" action="{{ route('recipe.update', $recipe) }}" method="POST" class="bg-white dark:bg-[#141719] rounded-3xl shadow-sm dark:shadow-none border border-gray-100 dark:border-[#242a2e] overflow-hidden">
                @csrf
                @method('PUT')
                <input type="hidden" name="ingredients" :value="JSON.stringify(selectedIngredients)">
                
                <div class="p-4">
                    <!-- 1. Identitas Menu -->
                    <div class="mb-5">
                        <h4 class="text-xs font-bold text-indigo-600 dark:text-emerald-400 uppercase tracking-wider mb-3">1. Identitas Produk</h4>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 dark:text-slate-400 uppercase mb-1">Nama Menu</label>
                                <input type="text" name="name" required value="{{ $recipe->menuItem ? $recipe->menuItem->name : $recipe->name }}" class="w-full text-sm border-gray-200 dark:border-[#242a2e] bg-gray-50 dark:bg-[#1c2023] text-gray-900 dark:text-slate-100 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 font-bold p-2.5">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 dark:text-slate-400 uppercase mb-1">Kategori</label>
                                @php $curCat = $recipe->menuItem?->category ?? ''; @endphp
                                <select name="category" required class="w-full text-sm border-gray-200 dark:border-[#242a2e] bg-gray-50 dark:bg-[#1c2023] rounded-xl focus:ring-indigo-500 focus:border-indigo-500 font-semibold text-gray-700 dark:text-slate-100 p-2.5">
                                    <option value="Hasil Bumi & Bumbu" {{ $curCat === 'Hasil Bumi & Bumbu' ? 'selected' : '' }}>Hasil Bumi &amp; Bumbu</option>
                                    <option value="Sembako Pokok" {{ $curCat === 'Sembako Pokok' ? 'selected' : '' }}>Sembako Pokok</option>
                                    <option value="Telur & Olahan" {{ $curCat === 'Telur & Olahan' ? 'selected' : '' }}>Telur &amp; Olahan</option>
                                    <option value="Minuman & Kemasan" {{ $curCat === 'Minuman & Kemasan' ? 'selected' : '' }}>Minuman &amp; Kemasan</option>
                                    <option value="Kebutuhan Rumah Tangga" {{ $curCat === 'Kebutuhan Rumah Tangga' ? 'selected' : '' }}>Kebutuhan Rumah Tangga</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Konversi Kemasan (Bahan Baku) -->
                    <div class="mb-5">
                        <h4 class="text-xs font-bold text-indigo-600 dark:text-emerald-400 uppercase tracking-wider mb-3 flex justify-between items-center">
                            2. Komposisi Barang Gudang
                            <button type="button" @click="addIngredientRow" class="text-[10px] bg-indigo-100 dark:bg-[#1c2023] text-indigo-700 dark:text-emerald-400 border border-transparent dark:border-[#242a2e] px-2 py-1 rounded-md hover:bg-indigo-200">+ Tambah Barang</button>
                        </h4>
                        
                        <div class="space-y-3">
                            <template x-for="(ing, index) in selectedIngredients" :key="index">
                                <div class="bg-gray-50 dark:bg-[#1c2023] p-3 rounded-xl border border-gray-100 dark:border-[#242a2e] relative">
                                    <button type="button" @click="removeIngredientRow(index)" class="absolute -top-2 -right-2 bg-red-100 dark:bg-rose-950 text-red-600 dark:text-rose-300 rounded-full w-5 h-5 flex items-center justify-center font-bold text-xs hover:bg-red-200">&times;</button>
                                    
                                    <div class="mb-2">
                                        <label class="block text-[9px] font-bold text-gray-400 uppercase mb-0.5">Pilih Barang (Dari Gudang)</label>
                                        <select x-model="ing.ingredient_id" @change="updateIngredientDetails(index)" class="w-full text-xs border-gray-200 dark:border-[#242a2e] bg-white dark:bg-[#141719] text-gray-900 dark:text-slate-100 rounded-lg p-2 font-semibold">
                                            <option value="">-- Buat Barang Baru --</option>
                                            @foreach($ingredients as $dbIng)
                                                <option value="{{ $dbIng->id }}">{{ $dbIng->name }} ({{ $dbIng->unit }})</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- Jika Bahan Baru -->
                                    <div x-show="!ing.ingredient_id" class="grid grid-cols-2 gap-2 mb-2 p-2 bg-white dark:bg-[#141719] rounded-lg border border-amber-100 dark:border-[#242a2e]">
                                        <div class="col-span-2">
                                            <label class="block text-[9px] font-bold text-amber-500 uppercase mb-0.5">Nama Barang Baru</label>
                                            <input type="text" x-model="ing.name" class="w-full text-xs border-gray-200 dark:border-[#242a2e] bg-white dark:bg-[#1c2023] text-gray-900 dark:text-slate-100 rounded p-1.5" placeholder="Cth: Bawang Merah">
                                        </div>
                                        <div>
                                            <label class="block text-[9px] font-bold text-amber-500 uppercase mb-0.5">Satuan</label>
                                            <input type="text" x-model="ing.unit" class="w-full text-xs border-gray-200 dark:border-[#242a2e] bg-white dark:bg-[#1c2023] text-gray-900 dark:text-slate-100 rounded p-1.5" placeholder="Cth: kg">
                                        </div>
                                        <div>
                                            <label class="block text-[9px] font-bold text-amber-500 uppercase mb-0.5">Harga / Satuan</label>
                                            <input type="number" min="0" x-model="ing.cost_per_unit" class="w-full text-xs border-gray-200 dark:border-[#242a2e] bg-white dark:bg-[#1c2023] text-gray-900 dark:text-slate-100 rounded p-1.5" placeholder="Cth: 35000">
                                        </div>
                                    </div>

                                    <!-- Kuantitas Konversi -->
                                    <div>
                                        <label class="block text-[9px] font-bold text-gray-500 dark:text-slate-400 uppercase mb-0.5">Rasio Konversi Per 1 Satuan Jual <span x-text="ing.unit ? '('+ing.unit+')' : ''"></span></label>
                                        <input type="number" step="0.001" min="0.001" x-model="ing.quantity" class="w-full text-xs border-gray-300 dark:border-[#242a2e] bg-white dark:bg-[#141719] rounded-lg p-2 font-bold text-indigo-600 dark:text-emerald-400" placeholder="Contoh: 0.1">
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- 3. Biaya Operasional -->
                    <div class="mb-5">
                        <h4 class="text-xs font-bold text-indigo-600 dark:text-emerald-400 uppercase tracking-wider mb-3">3. Biaya Kemasan Per Satuan Jual (Rp)</h4>
                        <div class="flex space-x-3">
                            <div class="flex-1">
                                <label class="block text-[10px] font-bold text-gray-500 dark:text-slate-400 uppercase mb-1">Kemasan (Dus/Plastik)</label>
                                <input type="number" min="0" name="packaging_cost" required x-model.number="packaging_cost" class="w-full text-sm border-gray-200 dark:border-[#242a2e] bg-gray-50 dark:bg-[#1c2023] text-gray-900 dark:text-slate-100 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 p-2.5 font-bold">
                            </div>
                            <div class="flex-1">
                                <label class="block text-[10px] font-bold text-gray-500 dark:text-slate-400 uppercase mb-1">Overhead (Gas/Listrik)</label>
                                <input type="number" min="0" name="overhead_cost" required x-model.number="overhead_cost" class="w-full text-sm border-gray-200 dark:border-[#242a2e] bg-gray-50 dark:bg-[#1c2023] text-gray-900 dark:text-slate-100 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 p-2.5 font-bold">
                            </div>
                        </div>
                    </div>

                    <!-- 4. Target Harga Jual -->
                    <div class="mb-5">
                        <h4 class="text-xs font-bold text-indigo-600 dark:text-emerald-400 uppercase tracking-wider mb-3">4. Target Harga Jual (Rp)</h4>
                        <div class="space-y-3">
                            <div class="flex items-center space-x-3">
                                <label class="w-20 text-[10px] font-bold text-gray-500 dark:text-slate-400 uppercase">Eceran</label>
                                <input type="number" min="0" name="price_eceran" required value="{{ $recipe->menuItem ? $recipe->menuItem->price_eceran : 0 }}" class="flex-1 text-sm border-gray-200 dark:border-[#242a2e] bg-emerald-50 dark:bg-[#1c2023] rounded-xl focus:ring-emerald-500 focus:border-emerald-500 font-bold p-2 text-emerald-700 dark:text-emerald-400">
                            </div>
                            <div class="flex items-center space-x-3">
                                <label class="w-20 text-[10px] font-bold text-gray-500 dark:text-slate-400 uppercase">Reseller</label>
                                <input type="number" min="0" name="price_reseller" required value="{{ $recipe->menuItem ? $recipe->menuItem->price_reseller : 0 }}" class="flex-1 text-sm border-gray-200 dark:border-[#242a2e] bg-blue-50 dark:bg-[#1c2023] rounded-xl focus:ring-blue-500 focus:border-blue-500 font-bold p-2 text-blue-700 dark:text-blue-400">
                            </div>
                            <div class="flex items-center space-x-3">
                                <label class="w-20 text-[10px] font-bold text-gray-500 dark:text-slate-400 uppercase">Agen</label>
                                <input type="number" min="0" name="price_agen" required value="{{ $recipe->menuItem ? $recipe->menuItem->price_agen : 0 }}" class="flex-1 text-sm border-gray-200 dark:border-[#242a2e] bg-amber-50 dark:bg-[#1c2023] rounded-xl focus:ring-amber-500 focus:border-amber-500 font-bold p-2 text-amber-700 dark:text-amber-400">
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="p-4 border-t border-gray-100 dark:border-[#242a2e] bg-gray-50 dark:bg-[#141719] rounded-b-3xl shrink-0 space-y-3">
                    <div class="flex justify-between items-center bg-gray-900 dark:bg-[#0b0d0e] border border-transparent dark:border-[#242a2e] p-4 rounded-xl shadow-inner">
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Estimasi Modal (HPP)</span>
                        <span class="text-base font-black text-emerald-400" x-text="'Rp' + new Intl.NumberFormat('id-ID').format(calculateTotalModal())"></span>
                    </div>
                    <button type="button" @click="submitForm" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-black py-3.5 rounded-xl shadow-lg shadow-indigo-200 dark:shadow-none active:scale-95 transition-transform">
                        SIMPAN PERUBAHAN
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('recipeEditManager', (ingredientsData, existingItems) => ({
                dbIngredients: ingredientsData,
                selectedIngredients: [],
                packaging_cost: {{ $recipe->packaging_cost }},
                overhead_cost: {{ $recipe->overhead_cost }},

                init() {
                    // Populate existing ingredients
                    if (existingItems && existingItems.length > 0) {
                        this.selectedIngredients = existingItems.map(item => {
                            const dbIng = this.dbIngredients.find(i => i.id == item.ingredient_id);
                            return {
                                ingredient_id: item.ingredient_id ? String(item.ingredient_id) : '',
                                name: dbIng ? dbIng.name : '',
                                unit: dbIng ? dbIng.unit : '',
                                cost_per_unit: dbIng ? dbIng.cost_per_unit : 0,
                                quantity: parseFloat(item.quantity)
                            };
                        });
                    } else {
                        this.addIngredientRow();
                    }
                },

                addIngredientRow() {
                    this.selectedIngredients.push({
                        ingredient_id: '',
                        name: '',
                        unit: '',
                        cost_per_unit: 0,
                        quantity: 1
                    });
                },

                removeIngredientRow(index) {
                    this.selectedIngredients.splice(index, 1);
                },

                updateIngredientDetails(index) {
                    const row = this.selectedIngredients[index];
                    if (row.ingredient_id) {
                        const dbIng = this.dbIngredients.find(i => i.id == row.ingredient_id);
                        if (dbIng) {
                            row.name = dbIng.name;
                            row.unit = dbIng.unit;
                            row.cost_per_unit = dbIng.cost_per_unit;
                        }
                    } else {
                        row.name = '';
                        row.unit = '';
                        row.cost_per_unit = 0;
                    }
                },

                calculateTotalModal() {
                    let total = 0;
                    this.selectedIngredients.forEach(ing => {
                        const qty = parseFloat(ing.quantity) || 0;
                        const cost = parseFloat(ing.cost_per_unit) || 0;
                        total += qty * cost;
                    });
                    total += parseFloat(this.packaging_cost) || 0;
                    total += parseFloat(this.overhead_cost) || 0;
                    return Math.round(total * 100) / 100;
                },

                submitForm() {
                    if(this.selectedIngredients.length === 0) {
                        alert('Detail kemasan harus memiliki minimal 1 komoditas gudang!');
                        return;
                    }
                    document.getElementById('recipe-edit-form').submit();
                }
            }));
        });
    </script>
</x-app-layout>
