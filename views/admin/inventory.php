<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<?php 
$items = $items ?? [];
$categories = $categories ?? [];
?>

<div x-data="inventoryApp()" class="flex min-h-screen" :class="{ 'dark': darkMode }">
    <?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

    <main :class="$store.sidebar.open ? 'ml-0 md:ml-64' : 'ml-0 md:ml-20 lg:ml-64'" class="flex-1 bg-[#f8fafc] min-h-screen p-4 md:p-6 transition-all duration-300">
        <header class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
            <div class="flex items-center gap-4">
                <button @click="$store.sidebar.toggle()" class="w-10 h-10 rounded-lg bg-white border border-gray-200 flex items-center justify-center text-gray-800 md:hidden">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <h1 class="text-xl md:text-2xl font-bold text-gray-800 tracking-tight">Inventory</h1>
            </div>
            <div class="flex w-full sm:w-auto gap-3">
                <button @click="showBulkModal = true" 
                    class="flex-1 sm:flex-none bg-white text-gray-700 px-4 py-2.5 rounded-lg font-semibold text-xs flex items-center justify-center gap-2 border border-gray-200 hover:border-gray-300 transition-all">
                    <i class="fa-solid fa-plus"></i>
                    Add Item
                </button>
            </div>
        </header>

        <!-- Items Grid/List for Mobile -->
        <div class="block lg:hidden space-y-4">
            <template x-if="items.length === 0">
                <div class="bg-white p-10 text-center rounded-xl border border-gray-200 text-sm text-gray-500">No inventory items found.</div>
            </template>
            <template x-for="item in items" :key="item.id">
                <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm space-y-3">
                    <div class="flex justify-between items-start">
                        <div class="min-w-0">
                            <h3 class="font-bold text-gray-900 truncate" x-text="item.name"></h3>
                            <p class="text-[10px] text-gray-500 uppercase tracking-widest font-bold mt-1" x-text="item.category + ' • ' + item.gender"></p>
                        </div>
                        <p class="font-bold text-gray-900 flex-shrink-0 ml-2" x-text="'₱' + parseFloat(item.price).toLocaleString()"></p>
                    </div>
                    <div class="flex justify-between items-end pt-2 border-t border-gray-50">
                        <div class="flex flex-wrap gap-x-4 gap-y-1">
                            <div class="flex flex-col">
                                <span class="text-[9px] text-gray-400 font-bold uppercase">Stock</span>
                                <span class="text-xs font-bold text-gray-900" x-text="item.stock + ' Avail'"></span>
                            </div>
                            <div class="flex flex-col">
                                <span class="text-[9px] text-gray-400 font-bold uppercase">Sold</span>
                                <span class="text-xs font-bold text-gray-600" x-text="item.stock_sold"></span>
                            </div>
                            <div class="flex flex-col">
                                <span class="text-[9px] text-gray-400 font-bold uppercase">Res</span>
                                <span class="text-xs font-bold text-gray-600" x-text="item.stock_reserved"></span>
                            </div>
                        </div>
                        <button @click="editItem(item)" 
                            class="w-9 h-9 flex items-center justify-center rounded-lg bg-gray-50 text-gray-600 border border-gray-100">
                            <i class="fa-solid fa-pen-to-square text-xs"></i>
                        </button>
                    </div>
                </div>
            </template>
        </div>

        <!-- Items Table for Desktop -->
        <div class="hidden lg:block bg-white rounded-xl border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-white border-b border-gray-100">
                            <th class="px-6 py-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">ITEM</th>
                            <th class="px-6 py-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">CATEGORY</th>
                            <th class="px-6 py-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">GENDER/SIZE</th>
                            <th class="px-6 py-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">PRICE</th>
                            <th class="px-6 py-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">STOCK</th>
                            <th class="px-6 py-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <template x-if="items.length === 0">
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">No inventory items found.</td>
                            </tr>
                        </template>
                        <template x-for="item in items" :key="item.id">
                        <tr class="hover:bg-gray-50 transition-all group">
                            <td class="px-6 py-4">
                                <span class="text-sm font-bold text-gray-900" x-text="item.name"></span>
                            </td>
                            <td class="px-6 py-4 text-xs text-gray-600" x-text="item.category"></td>
                            <td class="px-6 py-4 text-xs text-gray-600" x-text="item.gender.charAt(0).toUpperCase() + item.gender.slice(1)"></td>
                            <td class="px-6 py-4 text-xs font-bold text-gray-900" x-text="'₱' + parseFloat(item.price).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col gap-1">
                                    <span class="text-xs font-bold text-gray-900" x-text="item.stock + ' Available'"></span>
                                    <div class="flex gap-2 text-[10px] text-gray-500">
                                        <span x-text="'Sold: ' + item.stock_sold"></span>
                                        <span x-text="'Reserved: ' + item.stock_reserved"></span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-2 opacity-0 group-hover:opacity-100 transition-all">
                                    <button @click="editItem(item)" 
                                        class="w-8 h-8 flex items-center justify-center rounded-lg bg-white text-gray-500 hover:text-teal-600 border border-gray-200 hover:border-teal-200 transition-all">
                                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add/Edit Modal -->
        <div x-show="showModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-sm">
            <div @click.away="showModal = false" class="bg-white w-full max-w-lg rounded-xl overflow-hidden shadow-xl scale-in border border-gray-200">
                <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-gray-800" x-text="editMode ? 'Edit Item' : 'Add New Item'"></h3>
                    <button @click="showModal = false" class="text-gray-500 hover:text-gray-800 transition-colors"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <form action="<?php echo $base_url; ?>/inventory/update" method="POST" class="p-6 md:p-8 space-y-6">
                    <input type="hidden" name="id" :value="currentItem.id">
                    <input type="hidden" name="is_rack" value="1">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="col-span-2">
                            <label class="block text-xs font-bold text-gray-500 mb-2 uppercase tracking-wider">Item Name</label>
                            <input type="text" :value="currentItem.name" disabled
                                class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg text-sm text-gray-500 cursor-not-allowed">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 mb-2 uppercase tracking-wider">Category</label>
                            <input type="text" :value="currentItem.category" disabled
                                class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg text-sm text-gray-500 cursor-not-allowed">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 mb-2 uppercase tracking-wider">Gender</label>
                            <input type="text" :value="currentItem.gender" disabled
                                class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg text-sm text-gray-500 cursor-not-allowed">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 mb-2 uppercase tracking-wider">Price (₱)</label>
                            <input type="number" step="0.01" name="price" x-model="currentItem.price" required
                                class="w-full px-4 py-2.5 bg-white border border-gray-200 focus:ring-1 focus:ring-teal-500 focus:border-teal-500 rounded-lg outline-none transition-all text-sm font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 mb-2 uppercase tracking-wider">Stock Available</label>
                            <input type="number" name="stock" x-model="currentItem.stock" required
                                class="w-full px-4 py-2.5 bg-white border border-gray-200 focus:ring-1 focus:ring-teal-500 focus:border-teal-500 rounded-lg outline-none transition-all text-sm font-bold">
                        </div>
                    </div>

                    <button type="submit"
                        class="w-full bg-teal-600 text-white py-3.5 rounded-lg font-bold text-sm hover:bg-teal-700 transition-all shadow-sm">
                        Save Changes
                    </button>
                </form>
            </div>
        </div>

        <!-- Bulk Upload Modal -->
        <div x-show="showBulkModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-sm overflow-auto">
            <div @click.away="showBulkModal = false" class="bg-white w-full max-w-3xl rounded-xl overflow-hidden shadow-xl scale-in border border-gray-200">
                <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-gray-800">Bulk Product Upload</h3>
                    <button @click="showBulkModal = false" class="text-gray-500 hover:text-gray-800 transition-colors">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <form action="<?php echo $base_url; ?>/inventory/add-bulk" method="POST" @submit.prevent="submitBulkUpload" class="p-6 space-y-6">
                    <input type="hidden" name="bulk_products" x-model="JSON.stringify(bulkProducts)">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead>
                                <tr>
                                    <th class="px-2 py-3 text-[10px] font-bold text-gray-500 uppercase tracking-wider">NAME</th>
                                    <th class="px-2 py-3 text-[10px] font-bold text-gray-500 uppercase tracking-wider">CATEGORY</th>
                                    <th class="px-2 py-3 text-[10px] font-bold text-gray-500 uppercase tracking-wider">GENDER</th>
                                    <th class="px-2 py-3 text-[10px] font-bold text-gray-500 uppercase tracking-wider">PRICE</th>
                                    <th class="px-2 py-3 text-[10px] font-bold text-gray-500 uppercase tracking-wider">STOCK</th>
                                    <th class="px-2 py-3 text-[10px] font-bold text-gray-500 uppercase tracking-wider"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(product, index) in bulkProducts" :key="index">
                                <tr class="border-b border-gray-100">
                                    <td class="px-2 py-3">
                                        <input type="text" x-model="product.name" placeholder="Item name"
                                            class="w-full px-3 py-2 bg-white border border-gray-200 rounded-lg text-xs outline-none focus:border-teal-500 transition-all">
                                    </td>
                                    <td class="px-2 py-3">
                                        <select x-model="product.category"
                                            class="w-full px-3 py-2 bg-white border border-gray-200 rounded-lg text-xs outline-none focus:border-teal-500 transition-all appearance-none">
                                            <option value="" disabled>Select</option>
                                            <option value="Tops">Tops</option>
                                            <option value="Bottoms">Bottoms</option>
                                            <option value="Outerwear">Outerwear</option>
                                            <option value="Footwear">Footwear</option>
                                            <option value="Dresses">Dresses</option>
                                            <option value="Accessories">Accessories</option>
                                        </select>
                                    </td>
                                    <td class="px-2 py-3">
                                        <select x-model="product.gender"
                                            class="w-full px-3 py-2 bg-white border border-gray-200 rounded-lg text-xs outline-none focus:border-teal-500 transition-all appearance-none">
                                            <option value="unisex">Unisex</option>
                                            <option value="women">Women</option>
                                            <option value="men">Men</option>
                                        </select>
                                    </td>
                                    <td class="px-2 py-3">
                                        <input type="number" step="0.01" x-model="product.price" placeholder="Price"
                                            class="w-full px-3 py-2 bg-white border border-gray-200 rounded-lg text-xs outline-none focus:border-teal-500 transition-all">
                                    </td>
                                    <td class="px-2 py-3">
                                        <input type="number" min="1" x-model.number="product.stock"
                                            class="w-full px-3 py-2 bg-white border border-gray-200 rounded-lg text-xs outline-none focus:border-teal-500 transition-all">
                                    </td>
                                    <td class="px-2 py-3">
                                        <button type="button" @click="removeBulkProduct(index)"
                                            class="w-8 h-8 flex items-center justify-center rounded-lg text-red-500 hover:bg-red-50 transition-all">
                                            <i class="fa-solid fa-trash-alt text-xs"></i>
                                        </button>
                                    </td>
                                </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex items-center justify-between">
                        <button type="button" @click="addBulkProduct()"
                            class="text-teal-600 font-semibold text-xs flex items-center gap-1 hover:text-teal-700 transition-all">
                            <i class="fa-solid fa-plus"></i>
                            Add Another Row
                        </button>
                        <button type="submit"
                            class="bg-teal-600 text-white px-6 py-2.5 rounded-lg font-semibold text-xs hover:bg-teal-700 transition-all">
                            Save All Products
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<script>
function inventoryApp() {
    return {
        darkMode: localStorage.getItem('darkMode') === 'true' || '<?php echo $_SESSION['theme'] ?? 'light'; ?>' === 'dark',
        showModal: false,
        editMode: false,
        currentItem: {},
        items: <?php echo json_encode($items ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,
        selectedSection: 'all',
        showBulkModal: false,
        bulkProducts: [
            { name: '', category: '', gender: 'unisex', price: '', stock: 1 }
        ],
        init() {
            this.$watch('darkMode', val => localStorage.setItem('darkMode', val));
            window.addEventListener('darkModeChanged', (e) => {
                this.darkMode = e.detail;
            });
        },
        groupedItems() {
            return this.items;
        },
        editItem(item) {
            this.editMode = true;
            this.currentItem = {...item};
            this.showModal = true;
        },
        addBulkProduct() {
            this.bulkProducts.push({ name: '', category: '', gender: 'unisex', price: '', stock: 1 });
        },
        removeBulkProduct(index) {
            if (this.bulkProducts.length > 1) {
                this.bulkProducts.splice(index, 1);
            }
        },
        async submitBulkUpload() {
            // Updated for Rack Categories
            alert('Bulk upload for Rack Items is currently managed via Rack Management. This feature will be updated soon.');
        }
    };
}
</script>

<style>
    @keyframes scale-in {
        from { transform: scale(0.95); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }
    .scale-in { animation: scale-in 0.2s ease-out forwards; }
</style>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
