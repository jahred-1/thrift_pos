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

    <main :class="$store.sidebar.open ? 'ml-0 md:ml-64' : 'ml-0 md:ml-20 lg:ml-64'" class="flex-1 bg-background min-h-screen p-4 md:p-8 transition-soft">
        <header class="mb-6 md:mb-10 flex items-center gap-4">
            <button @click="$store.sidebar.toggle()" class="w-10 h-10 rounded-lg bg-surface border border-border flex items-center justify-center text-primary md:hidden">
                <i class="fa-solid fa-bars"></i>
            </button>
            <h1 class="text-xl md:text-2xl font-extrabold text-primary tracking-tight">Sales History</h1>
        </header>

        <!-- Orders List -->
        <div class="bg-surface rounded-xl p-4 md:p-6 shadow-sm border border-border">
            <div class="flex items-center justify-between mb-4 md:mb-6">
                <h3 class="text-lg font-bold text-primary">All Orders</h3>
            </div>
            <div class="space-y-3 md:space-y-4">
                <?php foreach ($allSales as $sale): ?>
                <div class="flex flex-col gap-3 p-4 bg-background rounded-lg border border-border hover:border-accent/30 transition-soft">
                    <div class="flex items-center justify-between w-full">
                        <div class="flex items-center gap-3 md:gap-4">
                            <div class="w-10 h-10 bg-surface rounded-lg flex items-center justify-center border border-border flex-shrink-0">
                                <i class="fa-solid fa-receipt text-accent"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-primary truncate">Order #<?php echo $sale['id']; ?></p>
                                <div class="flex items-center gap-1.5 md:gap-2">
                                    <p class="text-[9px] md:text-[10px] text-secondary font-medium truncate"><?php echo date('M d, h:i A', strtotime($sale['created_at'])); ?></p>
                                    <?php if (isset($sale['transaction_type']) && $sale['transaction_type'] === 'reservation'): ?>
                                    <span class="bg-purple-50 text-purple-600 px-1.5 py-0.5 rounded text-[8px] font-bold uppercase border border-purple-100 flex-shrink-0">Res</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="text-right flex-shrink-0 ml-3">
                            <p class="text-sm md:text-base font-bold text-primary">₱<?php echo number_format($sale['total_amount'], 2); ?></p>
                        </div>
                    </div>
                    <div class="flex items-center justify-between gap-3 overflow-x-auto scrollbar-none pb-1">
                        <div class="flex items-center gap-2 flex-shrink-0">
                            <?php if (!empty($sale['payment_method'])): ?>
                            <span class="border border-accent/30 text-accent px-3 py-1 rounded-full text-[9px] md:text-[10px] font-bold uppercase whitespace-nowrap"><?php echo formatPaymentLabel($sale['payment_method']); ?></span>
                            <?php endif; ?>
                            <span :class="{
                                'bg-green-100 text-green-700': '<?php echo $sale['status']; ?>' === 'paid',
                                'bg-yellow-100 text-yellow-700': '<?php echo $sale['status']; ?>' === 'pending'
                            }" class="text-[9px] md:text-[10px] px-2 py-0.5 rounded-full font-bold uppercase whitespace-nowrap"><?php echo $sale['status']; ?></span>
                        </div>
                        <button @click="selectedOrder = selectedOrder === <?php echo $sale['id']; ?> ? null : <?php echo $sale['id']; ?>" class="text-[11px] md:text-xs font-bold text-accent hover:text-accent-hover transition-soft whitespace-nowrap flex-shrink-0">
                            <i class="fa-solid fa-eye mr-1"></i>View Items
                        </button>
                    </div>
                    <?php 
                    $db = getDB();
                    $saleItems = $db->prepare("SELECT i.*, si.price FROM sale_items si JOIN items i ON si.item_id = i.id WHERE si.sale_id = ?");
                    $saleItems->execute([$sale['id']]);
                    $saleItems = $saleItems->fetchAll();
                    ?>
                    <div x-show="selectedOrder === <?php echo $sale['id']; ?>" x-cloak class="pt-3 border-t border-border space-y-3">
                        <?php 
                        $orderImages = [];
                        foreach ($saleItems as $idx => $item) {
                            $proofPhotos = json_decode($sale['image_url'], true) ?: [];
                            $orderImages[] = !empty($item['image_url']) 
                                ? $item['image_url'] 
                                : ($proofPhotos[$idx] ?? ($proofPhotos[0] ?? null));
                        }
                        ?>
                        <?php foreach ($saleItems as $idx => $item): ?>
                        <div class="flex flex-col md:flex-row gap-4 items-start md:items-center p-3 bg-background rounded-lg border border-border/50">
                            <?php 
                            $displayImageUrl = $orderImages[$idx];
                            $imageTitle = !empty($item['image_url']) ? 'Item Photo' : 'Proof Photo';
                            ?>
                            <?php if ($displayImageUrl): ?>
                            <div class="w-[60px] h-[60px] rounded-lg border border-border overflow-hidden flex-shrink-0 cursor-pointer hover:ring-2 hover:ring-accent transition-all" @click="showImageModal(<?php echo htmlspecialchars(json_encode($orderImages)); ?>, <?php echo $idx; ?>)">
                                <img src="<?php echo $displayImageUrl; ?>" class="w-full h-full object-cover" alt="<?php echo $imageTitle; ?>">
                            </div>
                            <?php else: ?>
                            <div class="w-[60px] h-[60px] rounded-lg border border-border bg-gray-50 flex items-center justify-center flex-shrink-0">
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
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <!-- Image Modal -->
    <div x-show="imageModalOpen" x-cloak 
        class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-primary/40 backdrop-blur-sm" 
        @click.away="imageModalOpen = false"
        @keydown.window.escape="imageModalOpen = false"
        @keydown.window.left="prevModalImage()"
        @keydown.window.right="nextModalImage()">
        <div class="bg-surface rounded-xl overflow-hidden shadow-xl max-w-2xl w-full border border-border scale-in">
            <div class="p-4 border-b border-border flex items-center justify-between bg-surface">
                <h3 class="text-sm font-bold text-primary uppercase tracking-widest" x-text="modalTitle"></h3>
                <div class="flex items-center gap-4">
                    <span class="text-[10px] font-bold text-secondary/40" x-text="(modalActiveIdx + 1) + ' / ' + modalImages.length"></span>
                    <button @click="imageModalOpen = false" class="text-secondary hover:text-primary transition-soft"><i class="fa-solid fa-xmark"></i></button>
                </div>
            </div>
            <div class="p-2 bg-background relative group/modal-carousel">
                <img :src="modalImageUrl" class="w-full h-auto max-h-[70vh] object-contain rounded-lg" alt="Full Preview">
                
                <!-- Modal Navigation Arrows -->
                <template x-if="modalImages.length > 1">
                    <div class="absolute inset-0 flex items-center justify-between px-4 pointer-events-none">
                        <button @click="prevModalImage()" class="pointer-events-auto w-10 h-10 rounded-full bg-surface/90 backdrop-blur-sm border border-border flex items-center justify-center text-primary hover:bg-accent hover:text-white transition-all shadow-lg">
                            <i class="fa-solid fa-chevron-left"></i>
                        </button>
                        <button @click="nextModalImage()" class="pointer-events-auto w-10 h-10 rounded-full bg-surface/90 backdrop-blur-sm border border-border flex items-center justify-center text-primary hover:bg-accent hover:text-white transition-all shadow-lg">
                            <i class="fa-solid fa-chevron-right"></i>
                        </button>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>

<script>
function salesHistoryApp() {
    return {
        darkMode: localStorage.getItem('darkMode') === 'true', 
        selectedOrder: null,
        imageModalOpen: false,
        modalImageUrl: '',
        modalTitle: 'Item Photo',
        modalImages: [],
        modalActiveIdx: 0,
        init() {
            this.$watch('darkMode', val => localStorage.setItem('darkMode', val));
            window.addEventListener('darkModeChanged', (e) => {
                this.darkMode = e.detail;
            });
        },
        showImageModal(images, index) {
            this.modalImages = images;
            this.modalActiveIdx = index;
            this.updateModalContent();
            this.imageModalOpen = true;
        },
        updateModalContent() {
            if (this.modalImages.length > 0) {
                this.modalImageUrl = this.modalImages[this.modalActiveIdx];
                this.modalTitle = 'Item ' + (this.modalActiveIdx + 1);
            }
        },
        nextModalImage() {
            if (this.imageModalOpen && this.modalImages.length > 1) {
                this.modalActiveIdx = (this.modalActiveIdx + 1) % this.modalImages.length;
                this.updateModalContent();
            }
        },
        prevModalImage() {
            if (this.imageModalOpen && this.modalImages.length > 1) {
                this.modalActiveIdx = (this.modalActiveIdx - 1 + this.modalImages.length) % this.modalImages.length;
                this.updateModalContent();
            }
        }
    };
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
