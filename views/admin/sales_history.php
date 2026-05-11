<?php
function formatPaymentLabel($method) {
    $map = [
        'cash' => 'Paid via Cash',
        'gcash' => 'Paid via GCash',
        'maribank' => 'Paid via MariBank',
        'paymaya' => 'Paid via PayMaya',
        'card' => 'Paid via Card',
        'bdo' => 'Paid via BDO',
        'bpi' => 'Paid via BPI',
        'unionbank' => 'Paid via UnionBank',
        'other_bank' => 'Paid via Bank'
    ];
    return $map[$method] ?? 'Paid via ' . ucfirst(str_replace('_', ' ', $method));
}
$allSales = $allSales ?? [];
?>
<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div x-data="salesHistoryApp()" class="flex min-h-screen" :class="{ 'dark': darkMode }">
    <?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

    <main :class="sidebarOpen ? 'ml-64' : 'ml-20 md:ml-64'" class="flex-1 bg-background min-h-screen p-4 md:p-8 transition-soft">
        <header class="mb-6 md:mb-10">
            <h1 class="text-xl md:text-2xl font-extrabold text-primary tracking-tight">Sales History</h1>
        </header>

        <!-- Orders List -->
        <div class="bg-surface rounded-xl p-4 md:p-6 shadow-sm border border-border">
            <div class="flex items-center justify-between mb-4 md:mb-6">
                <h3 class="text-lg font-bold text-primary">All Orders</h3>
            </div>
            <div class="space-y-3">
                <?php foreach ($allSales as $sale): ?>
                <div class="flex flex-col gap-3 p-4 bg-background rounded-lg border border-border hover:border-accent/30 transition-soft">
                    <div class="flex items-center justify-between w-full">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-surface rounded-lg flex items-center justify-center border border-border flex-shrink-0">
                                <i class="fa-solid fa-receipt text-accent"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-primary truncate">Order #<?php echo $sale['id']; ?></p>
                                <div class="flex items-center gap-2">
                                    <p class="text-[10px] text-secondary font-medium"><?php echo date('M d, h:i A', strtotime($sale['created_at'])); ?> • by <?php echo $sale['username']; ?></p>
                                    <?php if (isset($sale['transaction_type']) && $sale['transaction_type'] === 'reservation'): ?>
                                    <span class="bg-purple-50 text-purple-600 px-1.5 py-0.5 rounded text-[8px] font-bold uppercase border border-purple-100">Reservation</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="text-right flex-shrink-0 ml-3">
                            <p class="text-sm font-bold text-primary">₱<?php echo number_format($sale['total_amount'], 2); ?></p>
                        </div>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <?php if (!empty($sale['payment_method'])): ?>
                        <span class="border border-accent/30 text-accent px-3 py-1 rounded-full text-[10px] font-bold uppercase flex-shrink-0"><?php echo formatPaymentLabel($sale['payment_method']); ?></span>
                        <?php endif; ?>
                        <span :class="{
                            'bg-green-100 text-green-700': '<?php echo $sale['status']; ?>' === 'paid',
                            'bg-yellow-100 text-yellow-700': '<?php echo $sale['status']; ?>' === 'pending'
                        }" class="text-[10px] px-2 py-0.5 rounded-full font-bold uppercase flex-shrink-0"><?php echo $sale['status']; ?></span>
                        <button @click="selectedOrder = selectedOrder === <?php echo $sale['id']; ?> ? null : <?php echo $sale['id']; ?>" class="text-xs font-bold text-accent hover:text-accent-hover transition-soft">
                            <i class="fa-solid fa-eye mr-1"></i>View Item
                        </button>
                    </div>
                    <?php 
                    $db = getDB();
                    $saleItems = $db->prepare("SELECT i.*, si.price FROM sale_items si JOIN items i ON si.item_id = i.id WHERE si.sale_id = ?");
                    $saleItems->execute([$sale['id']]);
                    $saleItems = $saleItems->fetchAll();
                    ?>
                    <div x-show="selectedOrder === <?php echo $sale['id']; ?>" x-cloak class="pt-3 border-t border-border space-y-3">
                        <?php foreach ($saleItems as $item): ?>
                        <div class="flex flex-col md:flex-row gap-4 items-start md:items-center p-3 bg-background rounded-lg border border-border/50">
                            <?php if (!empty($item['image_url'])): ?>
                            <div class="w-20 h-20 rounded-lg border border-border overflow-hidden flex-shrink-0 cursor-pointer hover:ring-2 hover:ring-accent transition-all" @click="showImageModal('<?php echo $item['image_url']; ?>')">
                                <img src="<?php echo $item['image_url']; ?>" class="w-full h-full object-cover" alt="Item Photo">
                            </div>
                            <?php else: ?>
                            <div class="w-20 h-20 rounded-lg border border-border bg-gray-50 flex items-center justify-center flex-shrink-0">
                                <i class="fa-solid fa-camera text-gray-300 text-lg"></i>
                            </div>
                            <?php endif; ?>
                            <div class="flex-1">
                                <p class="text-sm font-bold text-primary"><?php echo $item['name']; ?></p>
                                <p class="text-xs text-secondary mb-1"><?php echo $item['category']; ?></p>
                                <div class="flex items-center gap-2">
                                    <span class="bg-accent/5 text-accent px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider border border-accent/10">₱<?php echo number_format($item['price'], 2); ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (!empty($sale['image_url'])): ?>
                        <div class="mt-3">
                            <p class="text-xs font-bold text-secondary mb-2 uppercase tracking-widest">Proof Photo</p>
                            <img src="<?php echo $sale['image_url']; ?>" class="w-full h-32 object-cover rounded-lg border border-border" alt="Proof Photo">
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <!-- Image Modal -->
    <div x-show="imageModalOpen" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-primary/40 backdrop-blur-sm" @click.away="imageModalOpen = false">
        <div class="bg-surface rounded-xl overflow-hidden shadow-xl max-w-2xl w-full border border-border scale-in">
            <div class="p-4 border-b border-border flex items-center justify-between bg-surface">
                <h3 class="text-sm font-bold text-primary uppercase tracking-widest">Item Photo</h3>
                <button @click="imageModalOpen = false" class="text-secondary hover:text-primary transition-soft"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="p-2 bg-background">
                <img :src="modalImageUrl" class="w-full h-auto max-h-[70vh] object-contain rounded-lg" alt="Full Preview">
            </div>
        </div>
    </div>
</div>

<script>
function salesHistoryApp() {
    return {
        darkMode: localStorage.getItem('darkMode') === 'true', 
        sidebarOpen: localStorage.getItem('sidebarOpen') === 'true',
        selectedOrder: null,
        imageModalOpen: false,
        modalImageUrl: '',
        init() {
            this.$watch('darkMode', val => localStorage.setItem('darkMode', val));
            this.$watch('sidebarOpen', val => localStorage.setItem('sidebarOpen', val));
            window.addEventListener('darkModeChanged', (e) => {
                this.darkMode = e.detail;
            });
        },
        showImageModal(url) {
            this.modalImageUrl = url;
            this.imageModalOpen = true;
        }
    };
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
