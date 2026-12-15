<section class="gr-content pm">
    <div class="pm-back-row">@include('partials.back-button')</div>
    <div class="pm-hero">
        <div>
            <div class="pm-crumb"><a href="{{ route('control.masters') }}">Masters</a> · Product Masters</div>
            <h1>Categories, subcategories &amp; products</h1>
            <p>Set the product hierarchy once. Category → subcategory → product.</p>
        </div>
    </div>

    <div class="pm-tabs">
        <button type="button" class="pm-tab {{ $tab === 'categories' ? 'active' : '' }}" wire:click="openTab('categories')">
            Categories <span>{{ $categoryCount }}</span>
        </button>
        <button type="button" class="pm-tab {{ $tab === 'subcategories' ? 'active' : '' }}" wire:click="openTab('subcategories')">
            Subcategories <span>{{ $subcategoryCount }}</span>
        </button>
        <button type="button" class="pm-tab {{ $tab === 'products' ? 'active' : '' }}" wire:click="openTab('products')">
            Products <span>{{ $productCount }}</span>
        </button>
    </div>

    <div class="pm-panel">
        @if ($flash)
            <div class="gr-flash {{ $flashTone === 'bad' ? 'is-bad' : '' }}">{{ $flash }}</div>
        @endif

        @if ($tab === 'categories')
            <div class="pm-head">
                <div>
                    <h2>Categories</h2>
                    <p>Top-level groupings. The code prefix drives item codes.</p>
                </div>
                <label class="pm-search">
                    <i data-lucide="search"></i>
                    <input class="gr-input" type="search" wire:model.live.debounce.250ms="search" placeholder="Search categories…">
                </label>
            </div>

            @can('create', App\Models\Category::class)
                <form wire:submit="saveCategory" class="pm-add pm-add-simple">
                    <input class="gr-input" wire:model="categoryForm.name" placeholder="Add category · e.g. Solvents" autocomplete="off">
                    <input class="gr-input" wire:model="categoryForm.code_prefix" placeholder="Prefix · SOL" autocomplete="off">
                    <button type="submit" class="gr-btn primary">{{ $editingCategoryId ? 'Save category' : 'Add category' }}</button>
                    @if ($editingCategoryId)
                        <button type="button" class="gr-btn" wire:click="cancelCategory">Cancel</button>
                    @endif
                </form>
                @error('categoryForm.name') <div class="gr-error">{{ $message }}</div> @enderror
                @error('categoryForm.code_prefix') <div class="gr-error">{{ $message }}</div> @enderror
            @endcan

            @if ($categories->isEmpty())
                <div class="pm-empty"><b>No categories found.</b><p>Add the first category above.</p></div>
            @else
                <div class="pm-category-grid">
                    @foreach ($categories as $category)
                        <article class="pm-category-card" wire:key="category-{{ $category->id }}">
                            <div class="pm-category-top">
                                <div>
                                    <div class="pm-name">{{ $category->name }}</div>
                                    <div class="pm-prefix">{{ $category->code_prefix }}</div>
                                </div>
                                <div class="pm-stats">
                                    <span>{{ $category->children_count }} subcategor{{ $category->children_count === 1 ? 'y' : 'ies' }}</span>
                                    <span>{{ $category->products_count }} product{{ $category->products_count === 1 ? '' : 's' }}</span>
                                </div>
                            </div>
                            <div class="pm-actions">
                                @can('update', $category)
                                    <button type="button" class="gr-btn" wire:click="editCategory({{ $category->id }})">Edit</button>
                                @endcan
                                @can('delete', $category)
                                    <button type="button" class="gr-btn danger" wire:click="deleteCategory({{ $category->id }})" wire:confirm="Delete this category?" @disabled($category->children_count > 0 || $category->products_count > 0)>Delete</button>
                                @endcan
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        @elseif ($tab === 'subcategories')
            <div class="pm-head">
                <div>
                    <h2>Subcategories</h2>
                    <p>HSN, GST and unit of measure live here. Packing size is set on the product.</p>
                </div>
                <label class="pm-search">
                    <i data-lucide="search"></i>
                    <input class="gr-input" type="search" wire:model.live.debounce.250ms="search" placeholder="Search subcategories…">
                </label>
            </div>

            @can('create', App\Models\Category::class)
                <form wire:submit="saveSubcategory" class="pm-subform">
                    <div class="pm-add pm-add-sub">
                        <select class="gr-input" wire:model="subcategoryForm.parent_id">
                            <option value="">Select category…</option>
                            @foreach ($allCategories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <input class="gr-input" wire:model="subcategoryForm.name" placeholder="Subcategory · e.g. Mineral spirits" autocomplete="off">
                        <input class="gr-input" wire:model="subcategoryForm.hsn_code" placeholder="HSN code" autocomplete="off">
                        <input class="gr-input" type="number" step="0.01" min="0" wire:model="subcategoryForm.gst_rate_pct" placeholder="GST %">
                        <select class="gr-input" wire:model="subcategoryForm.uom_id">
                            <option value="">Unit…</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->code }} — {{ $unit->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="gr-btn primary">{{ $editingSubcategoryId ? 'Save subcategory' : 'Add subcategory' }}</button>
                        @if ($editingSubcategoryId)
                            <button type="button" class="gr-btn" wire:click="cancelSubcategory">Cancel</button>
                        @endif
                    </div>
                </form>
                @error('subcategoryForm.parent_id') <div class="gr-error">{{ $message }}</div> @enderror
                @error('subcategoryForm.name') <div class="gr-error">{{ $message }}</div> @enderror
                @error('subcategoryForm.hsn_code') <div class="gr-error">{{ $message }}</div> @enderror
                @error('subcategoryForm.gst_rate_pct') <div class="gr-error">{{ $message }}</div> @enderror
                @error('subcategoryForm.uom_id') <div class="gr-error">{{ $message }}</div> @enderror
            @endcan

            @if ($allCategories->isEmpty())
                <div class="pm-empty"><b>No categories yet.</b><p>Add a category first, then add subcategories under it.</p></div>
            @else
                <div class="pm-pills">
                    <button type="button" class="pm-pill {{ $categoryFilter ? '' : 'active' }}" wire:click="filterCategory">All categories</button>
                    @foreach ($allCategories as $category)
                        <button type="button" class="pm-pill {{ (int) $categoryFilter === $category->id ? 'active' : '' }}" wire:click="filterCategory({{ $category->id }})">
                            {{ $category->name }} <span>{{ $category->children_count }}</span>
                        </button>
                    @endforeach
                </div>

                @if ($groups->isEmpty())
                    <div class="pm-empty"><b>No subcategories found.</b><p>Try another category, or add one above.</p></div>
                @else
                    <div class="pm-groups">
                        @foreach ($groups as $category)
                            <section class="pm-group" wire:key="group-{{ $category->id }}">
                                <div class="pm-group-head">
                                    <div>
                                        <h3>{{ $category->name }}</h3>
                                        <p>{{ $category->children->count() }} subcategor{{ $category->children->count() === 1 ? 'y' : 'ies' }}</p>
                                    </div>
                                    @if (! $categoryFilter)
                                        <button type="button" class="gr-btn" wire:click="filterCategory({{ $category->id }})">View only</button>
                                    @endif
                                </div>
                                @if ($category->children->isEmpty())
                                    <div class="pm-group-empty">No subcategories yet for {{ $category->name }}.</div>
                                @else
                                    <div class="pm-chip-grid">
                                        @foreach ($category->children as $subcategory)
                                            <article class="pm-chip" wire:key="sub-{{ $subcategory->id }}">
                                                <div>
                                                    <div class="pm-name">{{ $subcategory->name }}</div>
                                                    <div class="pm-chip-meta">
                                                        HSN {{ $subcategory->hsn_code ?: '—' }}
                                                        · GST {{ $subcategory->gst_rate_pct !== null ? rtrim(rtrim(number_format((float) $subcategory->gst_rate_pct, 2), '0'), '.') : '—' }}%
                                                        · {{ $subcategory->defaultUnit?->code ?: 'No unit' }}
                                                    </div>
                                                    <div class="pm-chip-meta">{{ $subcategory->sub_products_count }} product{{ $subcategory->sub_products_count === 1 ? '' : 's' }}</div>
                                                </div>
                                                <div class="pm-actions">
                                                    @can('update', $subcategory)
                                                        <button type="button" class="gr-btn" wire:click="editSubcategory({{ $subcategory->id }})">Edit</button>
                                                    @endcan
                                                    @can('delete', $subcategory)
                                                        <button type="button" class="gr-btn danger" wire:click="deleteSubcategory({{ $subcategory->id }})" wire:confirm="Delete this subcategory?" @disabled($subcategory->sub_products_count > 0)>Delete</button>
                                                    @endcan
                                                </div>
                                            </article>
                                        @endforeach
                                    </div>
                                @endif
                            </section>
                        @endforeach
                    </div>
                @endif
            @endif
        @else
            <div class="pm-head">
                <div>
                    <h2>Products</h2>
                    <p>Pick a category and subcategory, then fill in the product.</p>
                </div>
                <div class="pm-head-tools">
                    <label class="pm-search">
                        <i data-lucide="search"></i>
                        <input class="gr-input" type="search" wire:model.live.debounce.250ms="search" placeholder="Search products…">
                    </label>
                    @can('create', App\Models\Product::class)
                        <button type="button" class="gr-btn primary" wire:click="openProductForm">Add product</button>
                    @endcan
                </div>
            </div>

            <div class="pm-pills">
                <button type="button" class="pm-pill {{ $categoryFilter ? '' : 'active' }}" wire:click="filterCategory">All categories</button>
                @foreach ($allCategories as $category)
                    <button type="button" class="pm-pill {{ (int) $categoryFilter === $category->id ? 'active' : '' }}" wire:click="filterCategory({{ $category->id }})">
                        {{ $category->name }} <span>{{ $category->products_count }}</span>
                    </button>
                @endforeach
            </div>

            @if ($showProductForm)
                <form wire:submit="saveProduct" class="pm-product-form">
                    <h3 class="gr-section-title">Identity</h3>
                    <div class="pm-product-grid">
                        <div>
                            <label class="gr-label">Product name</label>
                            <input class="gr-input" wire:model="productForm.name" placeholder="Product name">
                            @error('productForm.name') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Internal reference</label>
                            <input class="gr-input" wire:model="productForm.internal_reference">
                            @error('productForm.internal_reference') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Description</label>
                            <input class="gr-input" wire:model="productForm.description">
                        </div>
                        <div>
                            <label class="gr-label">Category</label>
                            <select class="gr-input" wire:model.live="productForm.category_id">
                                <option value="">Select…</option>
                                @foreach ($allCategories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('productForm.category_id') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Subcategory</label>
                            <select class="gr-input" wire:model.live="productForm.sub_category_id">
                                <option value="">Select…</option>
                                @foreach ($productSubs as $subcategory)
                                    <option value="{{ $subcategory->id }}">{{ $subcategory->name }}</option>
                                @endforeach
                            </select>
                            @error('productForm.sub_category_id') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Item code</label>
                            <input class="gr-input" wire:model="productForm.item_code" readonly placeholder="Choose a category">
                            @error('productForm.item_code') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <h3 class="gr-section-title">Classification</h3>
                    <div class="pm-product-grid">
                        <div>
                            <label class="gr-label">Chemical group</label>
                            <select class="gr-input" wire:model="productForm.chemical_group_id">
                                <option value="">—</option>
                                @foreach ($groupsChemical as $group)
                                    <option value="{{ $group->id }}">{{ $group->name }}</option>
                                @endforeach
                            </select>
                            @error('productForm.chemical_group_id') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Product family</label>
                            <input class="gr-input" wire:model="productForm.product_family">
                        </div>
                        <div>
                            <label class="gr-label">HSN code</label>
                            <input class="gr-input" wire:model="productForm.hsn_code">
                            @error('productForm.hsn_code') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">GST rate</label>
                            <input class="gr-input" type="number" step="0.01" min="0" wire:model="productForm.gst_rate_pct">
                            @error('productForm.gst_rate_pct') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Unit of measure</label>
                            <select class="gr-input" wire:model="productForm.uom_id">
                                <option value="">Select…</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->code }} — {{ $unit->name }}</option>
                                @endforeach
                            </select>
                            @error('productForm.uom_id') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <h3 class="gr-section-title">Packing size</h3>
                    <div class="pm-pack-presets">
                        @foreach ([['5 kg', 5, 'KG'], ['20 kg', 20, 'KG'], ['25 kg', 25, 'KG'], ['150 kg', 150, 'KG']] as [$label, $qty, $unit])
                            <button type="button" class="pm-pill {{ collect($packs)->contains('label', $label) ? 'active' : '' }}" wire:click="togglePreset('{{ $label }}', {{ $qty }}, '{{ $unit }}')">{{ $label }}</button>
                        @endforeach
                        @foreach ($packs as $index => $pack)
                            @if (! in_array($pack['label'], ['5 kg', '20 kg', '25 kg', '150 kg'], true) && filled($pack['label'] ?? null))
                                <button type="button" class="pm-pill active" wire:key="custom-pack-{{ $index }}" wire:click="removePack({{ $index }})">{{ $pack['label'] }}</button>
                            @endif
                        @endforeach
                        <button type="button" class="pm-pill {{ $showCustomPack ? 'active' : '' }}" wire:click="addPack">Custom</button>
                        @if ($showCustomPack)
                            <input class="gr-input pm-pack-custom" wire:model="customPack" wire:keydown.enter.prevent="commitCustomPack" placeholder="e.g. 10 kg">
                            <button type="button" class="gr-btn" wire:click="commitCustomPack">Add</button>
                        @endif
                    </div>
                    @error('packs') <div class="gr-error">{{ $message }}</div> @enderror

                    <h3 class="gr-section-title">Pricing</h3>
                    <div class="pm-product-grid">
                        <div>
                            <label class="gr-label">Standard selling price</label>
                            <input class="gr-input" type="number" step="0.01" min="0" wire:model="productForm.standard_price">
                            @error('productForm.standard_price') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Floor price</label>
                            <input class="gr-input" type="number" step="0.01" min="0" wire:model="productForm.floor_price">
                            @error('productForm.floor_price') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Purchase / landed cost</label>
                            <input class="gr-input" type="number" step="0.01" min="0" wire:model="productForm.landed_cost">
                            @error('productForm.landed_cost') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <h3 class="gr-section-title">Stock and safety</h3>
                    <div class="pm-product-grid">
                        <div>
                            <label class="gr-label">Reorder level</label>
                            <input class="gr-input" type="number" step="0.001" min="0" wire:model="productForm.reorder_level">
                            @error('productForm.reorder_level') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Shelf life (days)</label>
                            <input class="gr-input" type="number" min="1" wire:model="productForm.shelf_life_days">
                            @error('productForm.shelf_life_days') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Hazard classification</label>
                            <select class="gr-input" wire:model="productForm.hazard_class">
                                @foreach ($hazards as $hazard)
                                    <option value="{{ $hazard->value }}">{{ ucfirst(strtolower($hazard->value)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="gr-label">Batch tracking</label>
                            <label class="gr-row" style="height:42px"><input type="checkbox" class="gr-check" wire:model="productForm.batch_tracked"> Track batches</label>
                        </div>
                        <div>
                            <label class="gr-label">Status</label>
                            <select class="gr-input" wire:model="productForm.status">
                                <option value="active">Active</option>
                                <option value="discontinued">Discontinued</option>
                            </select>
                        </div>
                        <div>
                            <label class="gr-label">Product image</label>
                            <input class="gr-input" type="file" accept="image/*" wire:model="image">
                            @error('image') <div class="gr-error">{{ $message }}</div> @enderror
                            @if ($existingImagePath)
                                <div class="pm-chip-meta">Current image saved</div>
                            @endif
                        </div>
                    </div>

                    @if ($editingProductId)
                        <h3 class="gr-section-title">Price history</h3>
                        <div class="gr-table-wrap">
                            <table class="gr-table">
                                <thead><tr><th>Effective from</th><th>Standard</th><th>Floor</th><th>Landed</th><th>Changed by</th></tr></thead>
                                <tbody>
                                    @forelse ($priceHistory as $row)
                                        <tr>
                                            <td>{{ $row->effective_from?->timezone('Asia/Kolkata')->format('d M Y') }}</td>
                                            <td>{{ format_inr($row->standard_price) }}</td>
                                            <td>{{ format_inr($row->floor_price) }}</td>
                                            <td>{{ $row->landed_cost !== null ? format_inr($row->landed_cost) : '—' }}</td>
                                            <td>{{ $row->changedBy?->name ?? '—' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="gr-muted">No price changes yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <div class="pm-form-actions">
                        <button type="submit" class="gr-btn primary">{{ $editingProductId ? 'Save product' : 'Add product' }}</button>
                        <button type="button" class="gr-btn" wire:click="cancelProduct">Cancel</button>
                    </div>
                </form>
            @endif

            @if ($products->isEmpty())
                <div class="pm-empty"><b>No products found.</b><p>Add a product once its category and subcategory exist.</p></div>
            @else
                <div class="gr-table-wrap">
                    <table class="gr-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Subcategory</th>
                                <th>Packing</th>
                                <th>Floor</th>
                                <th>Reorder</th>
                                <th>Shelf life</th>
                                <th>Hazard</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $product)
                                <tr wire:key="product-{{ $product->id }}">
                                    <td class="gr-mono">{{ $product->item_code }}</td>
                                    <td style="font-weight:600">{{ $product->name }}</td>
                                    <td class="gr-muted">{{ $product->category?->name ?: '—' }}</td>
                                    <td class="gr-muted">{{ $product->subCategory?->name ?: '—' }}</td>
                                    <td class="gr-muted">{{ $product->packSizes->pluck('label')->implode(', ') ?: ($product->pack_size ?: '—') }}</td>
                                    <td>{{ format_inr($product->floor_price) }}</td>
                                    <td>{{ $product->reorder_level }}</td>
                                    <td>{{ $product->shelf_life_days ? $product->shelf_life_days.' d' : '—' }}</td>
                                    <td>{{ ucfirst(strtolower($product->hazard_class?->value ?? 'none')) }}</td>
                                    <td><span class="gr-pill {{ $product->is_active ? '' : 'danger' }}">{{ $product->is_active ? 'Active' : 'Discontinued' }}</span></td>
                                    <td>
                                        <div class="pm-actions">
                                            @can('update', $product)
                                                <button type="button" class="gr-btn" wire:click="editProduct({{ $product->id }})">Edit</button>
                                            @endcan
                                            @can('delete', $product)
                                                @if ($product->is_active)
                                                    <button type="button" class="gr-btn danger" wire:click="discontinueProduct({{ $product->id }})" wire:confirm="Discontinue this product?">Discontinue</button>
                                                @endif
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </div>
</section>
