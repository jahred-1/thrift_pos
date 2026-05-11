<?php
/** @var array $reservations */
/** @var string $base_url */
require_once __DIR__ . '/../layouts/header.php';

$reservations = $reservations ?? [];
$base_url = $base_url ?? '';
?>

<div x-data="reservationsApp()" x-init="init()" class="flex min-h-screen">
    <?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

    <main :class="$store.sidebar.open ? 'ml-0 md:ml-64' : 'ml-0 md:ml-20 lg:ml-64'" class="flex-1 bg-background min-h-screen p-4 md:p-8 transition-soft">
        <header class="mb-6 md:mb-10 flex items-center gap-4">
            <button @click="$store.sidebar.toggle()" class="w-10 h-10 rounded-lg bg-surface border border-border flex items-center justify-center text-primary md:hidden">
                <i class="fa-solid fa-bars"></i>
            </button>
            <h1 class="text-xl md:text-2xl font-extrabold text-primary tracking-tight">Customer Reservations</h1>
        </header>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6">
            <?php foreach ($reservations as $res): 
                $remainingDays = null;
                $hasExpirationDate = isset($res['expiration_date']) && !empty($res['expiration_date']);
                if (isset($res['duration_days']) && $res['duration_days'] !== null && $res['duration_days'] !== '') {
                    $durationDays = (int) $res['duration_days'];
                } elseif ($hasExpirationDate && isset($res['created_at']) && !empty($res['created_at'])) {
                    $created = new DateTime($res['created_at']);
                    $expiration = new DateTime($res['expiration_date']);
                    $durationDays = $created->diff($expiration)->days;
                } else {
                    $durationDays = null;
                }
                if ($hasExpirationDate && in_array($res['status'], ['reserved', 'pending'])) {
                    $expiration = new DateTime($res['expiration_date']);
                    $now = new DateTime();
                    $interval = $now->diff($expiration);
                    $remainingDays = $interval->invert ? -1 : $interval->days;
                }
            ?>
            <div x-data="{ activeIdx: 0, images: <?php 
                $resImages = json_decode($res['image_url'], true);
                if (!is_array($resImages)) {
                    $resImages = !empty($res['image_url']) ? [$res['image_url']] : [];
                }
                echo htmlspecialchars(json_encode($resImages)); 
            ?> }" 
            @sync-index.window="if ($event.detail.id === <?php echo $res['id']; ?>) activeIdx = $event.detail.index"
            class="bg-surface rounded-xl p-6 shadow-sm border border-border transition-all hover:border-accent/30 relative group/card">
                <div class="flex items-start justify-between mb-6">
                    <div class="flex items-center gap-4">
                        <div>
                            <h3 class="font-bold text-primary text-sm"><?php echo $res['item_name']; ?></h3>
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] font-bold text-secondary/50">x<?php echo $res['quantity'] ?? 1; ?></span>
                                <p class="text-xs text-accent font-bold">₱<?php echo number_format($res['unit_price'] ?? 0, 2); ?></p>
                            </div>
                            <p class="text-[10px] font-bold text-primary/60 mt-0.5">Total: ₱<?php echo number_format($res['total_price'] ?? 0, 2); ?></p>
                        </div>
                    </div>
                    
                    <div class="flex flex-col items-end gap-2">
                        <span class="px-2 py-0.5 rounded-md text-[9px] font-bold uppercase tracking-wider <?php 
                            echo $res['status'] == 'reserved' || $res['status'] == 'pending' ? 'bg-yellow-50 text-yellow-600 border border-yellow-100' : 
                                ($res['status'] == 'paid' ? 'bg-blue-50 text-blue-600 border border-blue-100' : 
                                ($res['status'] == 'completed' ? 'bg-green-50 text-green-600 border border-green-100' : 
                                ($res['status'] == 'expired' ? 'bg-red-50 text-red-600 border border-red-100' : 'bg-red-50 text-red-600 border border-red-100'))); 
                        ?>"><?php echo $res['status']; ?></span>
                        
                        <?php if (in_array($res['status'], ['reserved', 'pending'])): ?>
                        <form action="<?php echo $base_url; ?>/reservations/delete" method="POST" class="opacity-0 group-hover/card:opacity-100 transition-opacity z-10" onsubmit="return confirm('Are you sure you want to delete this reservation?')">
                            <input type="hidden" name="id" value="<?php echo $res['id']; ?>">
                            <button type="submit" class="w-8 h-8 flex items-center justify-center rounded-lg bg-red-50 text-red-600 hover:bg-red-600 hover:text-white transition-all shadow-sm">
                                <i class="fa-solid fa-trash-can text-xs"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>

                <div x-show="images.length > 0" class="mb-4">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[9px] font-bold text-secondary uppercase tracking-widest" x-text="'Item ' + (activeIdx + 1)"></span>
                        <span class="text-[9px] font-bold text-secondary/40" x-text="(activeIdx + 1) + ' / ' + images.length"></span>
                    </div>
                    <div class="relative group/carousel">
                        <div class="cursor-pointer hover:ring-2 hover:ring-accent transition-all rounded-lg overflow-hidden" @click="showImageModal(<?php echo $res['id']; ?>, images, activeIdx)">
                            <img :src="images[activeIdx]" class="w-full h-48 object-cover" alt="Reservation Image">
                        </div>
                        
                        <!-- Navigation Arrows -->
                        <template x-if="images.length > 1">
                            <div class="absolute inset-0 flex items-center justify-between px-2 pointer-events-none opacity-0 group-hover/carousel:opacity-100 transition-opacity">
                                <button @click.stop="activeIdx = (activeIdx - 1 + images.length) % images.length" class="pointer-events-auto w-8 h-8 rounded-full bg-surface/90 backdrop-blur-sm border border-border flex items-center justify-center text-primary hover:bg-accent hover:text-white transition-all shadow-sm">
                                    <i class="fa-solid fa-chevron-left text-[10px]"></i>
                                </button>
                                <button @click.stop="activeIdx = (activeIdx + 1) % images.length" class="pointer-events-auto w-8 h-8 rounded-full bg-surface/90 backdrop-blur-sm border border-border flex items-center justify-center text-primary hover:bg-accent hover:text-white transition-all shadow-sm">
                                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
                
                <div class="bg-background rounded-lg p-4 mb-6 border border-border space-y-3">
                    <div>
                        <div class="flex items-center gap-2 text-secondary/40 mb-1">
                            <i class="fa-solid fa-user text-[10px]"></i>
                            <span class="text-[9px] font-bold uppercase tracking-widest">Customer</span>
                        </div>
                        <p class="font-bold text-primary text-sm"><?php echo $res['customer_name']; ?></p>
                        <?php if (!empty($res['contact_number'])): ?>
                        <p class="text-[10px] text-secondary font-medium mt-0.5"><i class="fa-solid fa-phone text-[8px] mr-1"></i><?php echo $res['contact_number']; ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="pt-2 border-t border-border/50">
                        <div class="flex items-center gap-2 text-accent mb-1">
                            <i class="fa-solid fa-calendar-check text-xs"></i>
                            <span class="text-[10px] font-bold uppercase tracking-widest">Reservation Details</span>
                        </div>
                        <p class="text-sm font-bold text-primary mb-1">
                            <i class="fa-solid fa-hourglass-half text-accent text-xs mr-1"></i>
                            Duration: <?php echo $durationDays !== null ? $durationDays : 'N/A'; ?><?php echo $durationDays !== null ? ' day' . ($durationDays > 1 ? 's' : '') : ''; ?>
                        </p>
                        <?php if ($hasExpirationDate): ?>
                        <p class="text-xs text-secondary mb-1">
                            <i class="fa-solid fa-calendar-xmark text-secondary/40 mr-1"></i>
                            Expires: <?php echo date('F d, Y', strtotime($res['expiration_date'])); ?>
                        </p>
                        <?php endif; ?>
                        <?php if ($remainingDays !== null && $remainingDays >= 0): ?>
                        <p class="text-xs font-bold <?php echo $remainingDays <= 1 ? 'text-red-600 bg-red-50 px-2 py-1 rounded-full' : 'text-green-600 bg-green-50 px-2 py-1 rounded-full'; ?>">
                            <i class="fa-solid fa-bolt mr-1"></i>
                            <?php echo $remainingDays; ?> day<?php echo $remainingDays > 1 ? 's' : ''; ?> remaining
                        </p>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($res['notes'])): ?>
                    <div class="pt-2 border-t border-border/50">
                        <div class="flex items-center gap-2 text-secondary/40 mb-1">
                            <i class="fa-solid fa-note-sticky text-[10px]"></i>
                            <span class="text-[9px] font-bold uppercase tracking-widest">Notes</span>
                        </div>
                        <p class="text-[11px] text-secondary leading-relaxed italic"><?php echo $res['notes']; ?></p>
                    </div>
                    <?php endif; ?>

                    <div class="pt-2 border-t border-border/50 flex items-center justify-between">
                        <span class="text-[9px] font-bold text-secondary/40 uppercase tracking-widest">Reserved On</span>
                        <p class="text-[10px] text-secondary/50 font-medium"><?php echo date('M d, Y', strtotime($res['created_at'])); ?></p>
                    </div>
                </div>

                <div class="space-y-2">
                    <?php if ($res['status'] == 'reserved' || $res['status'] == 'pending'): ?>
                    <button @click="selectedReservation = <?php echo htmlspecialchars(json_encode($res)); ?>; showPaymentModal = true; paymentMethod = 'cash'; selectedEpaymentCategory = 'ewallet'; selectedEpaymentMethod = null; qrCodeUrl = null; checkoutUrl = null; paymentStatus = 'idle'; paymentResult = null; paymentIntentId = null; sourceId = null; transactionId = null; cardHolderName = ''; cardNumber = ''; cardCvv = ''; cardExpiry = '';" 
                        class="w-full bg-accent text-white py-2.5 rounded-lg font-bold text-xs hover:bg-accent-hover transition-all shadow-sm">
                        Process Payment
                    </button>
                    <?php elseif ($res['status'] == 'paid'): ?>
                    <button disabled class="w-full bg-green-500 text-white py-2.5 rounded-lg font-bold text-xs cursor-not-allowed opacity-80">
                        Payment Verified
                    </button>
                    <?php elseif ($res['status'] == 'expired'): ?>
                    <button disabled class="w-full bg-red-50 text-red-600 py-2.5 rounded-lg font-bold text-xs cursor-not-allowed border border-red-100">
                        Reservation Expired
                    </button>
                    <?php else: ?>
                    <button disabled class="w-full bg-background text-secondary/40 border border-border py-2.5 rounded-lg font-bold text-xs cursor-not-allowed">
                        <?php echo ucfirst($res['status']); ?>
                    </button>
                    <?php endif; ?>
                    
                    <div class="grid grid-cols-2 gap-2">
                        <form action="<?php echo $base_url; ?>/reservations/complete" method="POST">
                            <input type="hidden" name="id" value="<?php echo $res['id']; ?>">
                            <button type="submit" <?php echo $res['status'] != 'paid' ? 'disabled' : ''; ?>
                                class="w-full py-2.5 rounded-lg font-bold text-[10px] uppercase tracking-wider transition-all <?php 
                                    echo $res['status'] == 'paid' 
                                    ? 'bg-background text-green-600 border border-green-100 hover:bg-green-600 hover:text-white' 
                                    : 'bg-background text-secondary/20 border border-border cursor-not-allowed'; 
                                ?>">
                                Finalize
                            </button>
                        </form>
                        <form action="<?php echo $base_url; ?>/reservations/cancel" method="POST">
                            <input type="hidden" name="id" value="<?php echo $res['id']; ?>">
                            <button type="submit" <?php echo ($res['status'] == 'completed' || $res['status'] == 'cancelled' || $res['status'] == 'expired') ? 'disabled' : ''; ?>
                                class="w-full py-2.5 rounded-lg font-bold text-[10px] uppercase tracking-wider transition-all <?php 
                                    echo ($res['status'] == 'completed' || $res['status'] == 'cancelled' || $res['status'] == 'expired')
                                    ? 'bg-background text-secondary/20 border border-border cursor-not-allowed'
                                    : 'bg-background text-red-600 border border-red-100 hover:bg-red-600 hover:text-white'; 
                                ?>">
                                Cancel
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if (empty($reservations)): ?>
            <div class="col-span-full flex flex-col items-center justify-center py-20 text-secondary/20">
                <i class="fa-solid fa-calendar-xmark text-5xl mb-4"></i>
                <p class="text-sm font-medium tracking-tight">No active reservations</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Payment Modal -->
        <div x-show="showPaymentModal" x-cloak class="fixed inset-0 z-50 flex items-end lg:items-center justify-center p-4 bg-primary/40 backdrop-blur-sm overflow-auto">
            <div @click.away="showPaymentModal = false" class="bg-surface w-full max-w-4xl rounded-xl overflow-hidden shadow-xl scale-in border border-border">
                <div class="p-6 border-b border-border flex items-center justify-between">
                    <h3 class="text-lg font-bold text-primary">Confirm Payment</h3>
                    <button @click="showPaymentModal = false" class="text-secondary hover:text-primary transition-colors">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <form @submit.prevent="submitReservationPayment" class="p-8 space-y-6">
                    <input type="hidden" name="reservation_id" :value="selectedReservation ? selectedReservation.id : ''">
                    
                    <div class="space-y-3" x-show="selectedReservation">
                        <div class="flex justify-between items-center py-2 border-b border-border/50">
                            <span class="text-secondary text-xs font-medium">Customer</span>
                            <span class="font-bold text-primary text-sm" x-text="selectedReservation ? selectedReservation.customer_name : ''"></span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-border/50">
                            <span class="text-secondary text-xs font-medium">Item</span>
                            <span class="font-bold text-primary text-sm" x-text="selectedReservation ? selectedReservation.item_name : ''"></span>
                        </div>
                        <div class="grid grid-cols-2 gap-4 py-2 border-b border-border/50">
                            <div>
                                <span class="text-secondary text-[10px] uppercase font-bold tracking-widest">Unit Price</span>
                                <p class="font-bold text-primary">₱<span x-text="selectedReservation ? parseFloat(selectedReservation.unit_price || 0).toLocaleString(undefined, {minimumFractionDigits: 2}) : '0.00'"></span></p>
                            </div>
                            <div class="text-right">
                                <span class="text-secondary text-[10px] uppercase font-bold tracking-widest">Quantity</span>
                                <p class="font-bold text-primary">x<span x-text="selectedReservation ? (selectedReservation.quantity || 1) : '1'"></span></p>
                            </div>
                        </div>
                        <div class="flex justify-between items-center py-4 bg-accent/5 rounded-xl px-4 mt-2">
                            <span class="text-accent text-xs font-bold uppercase tracking-widest">Final Amount Due</span>
                            <div class="text-right">
                                <span class="text-2xl font-black text-accent">₱<span x-text="selectedReservation ? parseFloat(selectedReservation.total_price || 0).toLocaleString(undefined, {minimumFractionDigits: 2}) : '0.00'"></span></span>
                                <template x-if="selectedReservation && (isNaN(parseFloat(selectedReservation.total_price)) || parseFloat(selectedReservation.total_price) <= 0)">
                                    <p class="text-[10px] text-red-500 font-bold mt-1"><i class="fa-solid fa-circle-exclamation mr-1"></i>Invalid Amount</p>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-secondary mb-3 uppercase tracking-widest">Payment Method</label>
                        <div class="grid grid-cols-2 gap-4">
                            <label class="cursor-pointer group">
                                <input type="radio" name="payment_method" value="cash" x-model="paymentMethod" class="hidden peer">
                                <div class="flex flex-col items-center gap-2 p-4 rounded-xl border border-border peer-checked:border-accent peer-checked:bg-accent/5 transition-all">
                                    <i class="fa-solid fa-money-bill-wave text-accent text-lg"></i>
                                    <span class="text-[10px] font-bold text-primary uppercase tracking-widest">Cash</span>
                                </div>
                            </label>
                            <label class="cursor-pointer group">
                                <input type="radio" name="payment_method" value="epayment" x-model="paymentMethod" class="hidden peer">
                                <div class="flex flex-col items-center gap-2 p-4 rounded-xl border border-border peer-checked:border-accent peer-checked:bg-accent/5 transition-all">
                                    <i class="fa-solid fa-qrcode text-[#007DFE] text-lg"></i>
                                    <span class="text-[10px] font-bold text-primary uppercase tracking-widest">E-Payment (QR)</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div x-show="paymentMethod === 'epayment'" x-cloak class="rounded-2xl border border-border p-4 space-y-4">
                        <div class="grid grid-cols-3 gap-3">
                            <button type="button" @click="selectedEpaymentCategory = 'ewallet'" :class="selectedEpaymentCategory === 'ewallet' ? 'bg-accent text-white' : 'bg-surface text-primary border border-border'" class="rounded-xl px-3 py-3 text-xs font-bold uppercase tracking-widest transition-all">E-Wallet</button>
                            <button type="button" @click="selectedEpaymentCategory = 'card'" :class="selectedEpaymentCategory === 'card' ? 'bg-accent text-white' : 'bg-surface text-primary border border-border'" class="rounded-xl px-3 py-3 text-xs font-bold uppercase tracking-widest transition-all">Card</button>
                            <button type="button" @click="selectedEpaymentCategory = 'bank'" :class="selectedEpaymentCategory === 'bank' ? 'bg-accent text-white' : 'bg-surface text-primary border border-border'" class="rounded-xl px-3 py-3 text-xs font-bold uppercase tracking-widest transition-all">Bank Transfer</button>
                        </div>

                        <template x-if="selectedEpaymentCategory === 'ewallet'">
                            <div class="grid grid-cols-2 gap-3">
                                <button type="button" @click="selectedEpaymentMethod = 'gcash'" :class="selectedEpaymentMethod === 'gcash' ? 'bg-accent text-white' : 'bg-surface text-primary border border-border'" class="rounded-xl px-3 py-3 text-sm font-bold transition-all">GCash</button>
                                <button type="button" @click="selectedEpaymentMethod = 'paymaya'" :class="selectedEpaymentMethod === 'paymaya' ? 'bg-accent text-white' : 'bg-surface text-primary border border-border'" class="rounded-xl px-3 py-3 text-sm font-bold transition-all">Maya</button>
                            </div>
                        </template>

                        <template x-if="selectedEpaymentCategory === 'card'">
                            <div class="grid grid-cols-1 gap-3">
                                <button type="button" @click="selectedEpaymentMethod = 'card'" :class="selectedEpaymentMethod === 'card' ? 'bg-accent text-white' : 'bg-surface text-primary border border-border'" class="rounded-xl px-3 py-3 text-sm font-bold transition-all">Visa / Mastercard / Debit</button>
                            </div>
                        </template>

                        <template x-if="selectedEpaymentCategory === 'bank'">
                            <div class="grid grid-cols-2 gap-3">
                                <button type="button" @click="selectedEpaymentMethod = 'bdo'" :class="selectedEpaymentMethod === 'bdo' ? 'bg-accent text-white' : 'bg-surface text-primary border border-border'" class="rounded-xl px-3 py-3 text-sm font-bold transition-all">BDO</button>
                                <button type="button" @click="selectedEpaymentMethod = 'bpi'" :class="selectedEpaymentMethod === 'bpi' ? 'bg-accent text-white' : 'bg-surface text-primary border border-border'" class="rounded-xl px-3 py-3 text-sm font-bold transition-all">BPI</button>
                                <button type="button" @click="selectedEpaymentMethod = 'unionbank'" :class="selectedEpaymentMethod === 'unionbank' ? 'bg-accent text-white' : 'bg-surface text-primary border border-border'" class="rounded-xl px-3 py-3 text-sm font-bold transition-all">UnionBank</button>
                                <button type="button" @click="selectedEpaymentMethod = 'maribank'" :class="selectedEpaymentMethod === 'maribank' ? 'bg-accent text-white' : 'bg-surface text-primary border border-border'" class="rounded-xl px-3 py-3 text-sm font-bold transition-all">MariBank</button>
                                <button type="button" @click="selectedEpaymentMethod = 'other_bank'" :class="selectedEpaymentMethod === 'other_bank' ? 'bg-accent text-white' : 'bg-surface text-primary border border-border'" class="rounded-xl px-3 py-3 text-sm font-bold transition-all col-span-2">Other Bank</button>
                            </div>
                        </template>
                    </div>

                    <div x-show="paymentMethod === 'epayment'" x-cloak class="rounded-2xl border border-border p-4 space-y-4">
                        <div class="flex items-center justify-between text-xs text-secondary">
                            <span>Selected channel</span>
                            <span x-text="selectedEpaymentMethod || 'None selected'"></span>
                        </div>

                        <template x-if="selectedEpaymentMethod === 'card'">
                            <div class="space-y-3">
                                <div>
                                    <label class="block text-xs font-bold text-secondary mb-1 uppercase tracking-widest">Cardholder Name</label>
                                    <input type="text" x-model="cardHolderName" placeholder="Full Name" class="w-full px-3 py-2 bg-background border border-border rounded-lg text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-secondary mb-1 uppercase tracking-widest">Card Number</label>
                                    <input type="text" x-model="cardNumber" @input="formatCardNumber($event)" placeholder="1234 5678 9012 3456" class="w-full px-3 py-2 bg-background border border-border rounded-lg text-sm">
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold text-secondary mb-1 uppercase tracking-widest">CVV</label>
                                        <input type="text" x-model="cardCvv" placeholder="123" class="w-full px-3 py-2 bg-background border border-border rounded-lg text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-secondary mb-1 uppercase tracking-widest">Expiry Date</label>
                                        <input type="text" x-model="cardExpiry" @input="formatCardExpiry($event)" placeholder="MM/YY" class="w-full px-3 py-2 bg-background border border-border rounded-lg text-sm">
                                    </div>
                                </div>
                            </div>
                        </template>

                        <template x-if="selectedEpaymentMethod && selectedEpaymentMethod !== 'card'">
                            <div class="text-center">
                                <img :src="qrCodeUrl || getBankQrPreview()" class="mx-auto w-40 h-40" alt="Payment QR Code">
                                <p class="text-[10px] text-secondary mt-2" x-text="qrCodeUrl ? 'Scan this payment QR code' : 'Preview QR code for the selected channel'"></p>
                            </div>
                        </template>

                        <div class="space-y-2">
                            <div class="text-[10px] text-secondary uppercase tracking-widest">Status</div>
                            <div class="text-sm font-bold" x-text="paymentResult || 'Waiting for payment creation'"></div>
                        </div>
                        <div x-show="paymentResult === 'pending'" class="flex gap-2">
                            <button type="button" @click="markReservationAsPaid()" class="flex-1 bg-green-600 text-white py-3 rounded-lg font-bold text-sm hover:bg-green-700 transition-all">Mark as Paid</button>
                            <button type="button" @click="cancelReservationPayment()" class="flex-1 bg-red-600 text-white py-3 rounded-lg font-bold text-sm hover:bg-red-700 transition-all">Cancel</button>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-accent text-white py-4 rounded-lg font-bold text-sm hover:bg-accent-hover transition-all shadow-sm disabled:opacity-50 disabled:cursor-not-allowed" 
                        :disabled="paymentLoading || (paymentMethod === 'epayment' && !selectedEpaymentMethod) || !selectedReservation || isNaN(parseFloat(selectedReservation.total_price)) || parseFloat(selectedReservation.total_price) <= 0">
                        <span x-show="paymentMethod === 'cash'">Confirm Transaction</span>
                        <span x-show="paymentMethod === 'epayment' && !paymentResult">Create E-Payment</span>
                        <span x-show="paymentMethod === 'epayment' && paymentResult">Processing...</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Image Modal -->
        <div x-show="imageModalOpen" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-primary/40 backdrop-blur-sm" @click.away="imageModalOpen = false">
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
    </main>
</div>

<script>
function reservationsApp() {
    return {
        darkMode: localStorage.getItem('darkMode') === 'true' || '<?php echo $_SESSION['theme'] ?? 'light'; ?>' === 'dark',
        showPaymentModal: false,
        selectedReservation: null,
        paymentMethod: 'cash',
        selectedEpaymentCategory: 'ewallet',
        selectedEpaymentMethod: null,
        qrCodeUrl: null,
        checkoutUrl: null,
        paymentStatus: 'idle',
        paymentResult: null,
        paymentLoading: false,
        paymentIntentId: null,
        sourceId: null,
        transactionId: null,
        cardHolderName: '',
        maribankAccountName: 'JAHRED CUASITO',
        maribankAccountNumber: '1940 0576 833',
        maribankQrImage: '<?php echo $base_url; ?>/assets/images/qrmaribank.png?v=<?php echo time(); ?>',
        cardNumber: '',
        cardCvv: '',
        cardExpiry: '',
        imageModalOpen: false,
        modalImageUrl: '',
        modalTitle: 'Item Photo',
        modalImages: [],
        modalActiveIdx: 0,
        modalReservationId: null,
        init() {
            this.$watch('darkMode', val => localStorage.setItem('darkMode', val));
            window.addEventListener('darkModeChanged', (e) => {
                this.darkMode = e.detail;
            });
        },
        showImageModal(resId, images, index) {
            this.modalReservationId = resId;
            this.modalImages = images;
            this.modalActiveIdx = index;
            this.updateModalContent();
            this.imageModalOpen = true;
        },
        updateModalContent() {
            if (this.modalImages.length > 0) {
                this.modalImageUrl = this.modalImages[this.modalActiveIdx];
                this.modalTitle = 'Item ' + (this.modalActiveIdx + 1);
                
                // Sync back to the card in the background
                window.dispatchEvent(new CustomEvent('sync-index', {
                    detail: { id: this.modalReservationId, index: this.modalActiveIdx }
                }));
            }
        },
        nextModalImage() {
            if (this.modalImages.length > 1) {
                this.modalActiveIdx = (this.modalActiveIdx + 1) % this.modalImages.length;
                this.updateModalContent();
            }
        },
        prevModalImage() {
            if (this.modalImages.length > 1) {
                this.modalActiveIdx = (this.modalActiveIdx - 1 + this.modalImages.length) % this.modalImages.length;
                this.updateModalContent();
            }
        },
        getDiscountedPrice(price, tagColor) {
            const discounts = {
                'red': 0.50,
                'blue': 0.30,
                'green': 0.20,
                'yellow': 0.00
            };
            const rate = discounts[tagColor] || 0;
            return price - (price * rate);
        },
        getMaribankQrPreview() {
            if (this.selectedEpaymentMethod !== 'maribank') {
                return null;
            }
            return this.maribankQrImage;
        },

        getBankQrPreview() {
            if (this.selectedEpaymentMethod === 'maribank') {
                return this.maribankQrImage;
            }
            if (!this.selectedEpaymentMethod) {
                return null;
            }
            return 'https://api.qrserver.com/v1/create-qr-code/?size=280x280&data=' + encodeURIComponent('Pay with ' + this.selectedEpaymentMethod + ' - ₱' + parseFloat(this.selectedReservation?.price || 0).toFixed(2));
        },

        formatCardNumber(event) {
            let cleaned = event.target.value.replace(/\D/g, '').slice(0, 16);
            const groups = cleaned.match(/.{1,4}/g);
            this.cardNumber = groups ? groups.join(' ') : cleaned;
            event.target.value = this.cardNumber;
        },

        formatCardExpiry(event) {
            let cleaned = event.target.value.replace(/\D/g, '').slice(0, 4);
            if (cleaned.length > 2) {
                cleaned = cleaned.slice(0, 2) + '/' + cleaned.slice(2);
            }
            this.cardExpiry = cleaned;
            event.target.value = this.cardExpiry;
        },

        submitReservationPayment() {
            if (!this.selectedReservation) {
                this.showToast('No reservation selected.');
                return;
            }

            if (this.paymentMethod === 'cash') {
                this.submitCashReservationPayment();
                return;
            }

            if (this.paymentMethod === 'epayment') {
                if (!this.selectedEpaymentMethod) {
                    this.showToast('Select an E-Payment channel first.');
                    return;
                }
                this.initiateReservationEpayment();
                return;
            }

            this.showToast('Invalid payment method selected.', 'error');
        },
        submitCashReservationPayment() {
            const reservationId = this.selectedReservation.id;
            const formData = new FormData();
            formData.append('reservation_id', reservationId);
            formData.append('payment_method', 'cash');

            this.paymentLoading = true;
            fetch('<?php echo $base_url; ?>/reservations/pay', {
                method: 'POST',
                body: formData
            })
            .then(() => {
                this.paymentLoading = false;
                this.showPaymentModal = false;
                window.location.reload();
            })
            .catch((error) => {
                this.paymentLoading = false;
                console.error('Cash reservation payment error:', error);
                this.showToast('Failed to submit cash payment.', 'error');
            });
        },
        initiateReservationEpayment() {
            console.log('Initiating E-Payment for Reservation:', this.selectedReservation);
            
            if (!this.selectedReservation) {
                this.showToast('No reservation data found.', 'error');
                return;
            }

            const amount = parseFloat(this.selectedReservation.total_price);
            console.log('Validating amount:', amount);

            if (isNaN(amount) || amount <= 0) {
                console.error('Invalid payment amount:', amount);
                this.showToast('Invalid payment amount. Please check reservation data.', 'error');
                return;
            }

            this.paymentLoading = true;
            const payload = {
                module_type: 'reservation',
                module_id: this.selectedReservation.id,
                item_id: this.selectedReservation.item_id,
                amount: amount,
                payment_channel: this.selectedEpaymentMethod
            };

            console.log('Sending payment payload:', payload);

            fetch('<?php echo $base_url; ?>/api/paymongo/create', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(res => {
                console.log('API Response received:', res.status);
                return res.json();
            })
            .then(data => {
                this.paymentLoading = false;
                console.log('API Data:', data);
                if (data.success) {
                    this.transactionId = data.transaction_id;
                    this.checkoutUrl = data.checkout_url || null;
                    this.qrCodeUrl = data.qr_data;
                    this.paymentResult = 'pending';
                    this.paymentStatus = 'pending';
                    this.showToast('E-Payment created. Staff will process manually.', 'success');
                } else {
                    this.paymentStatus = 'failed';
                    this.showToast(data.message || 'Failed to create payment.', 'error');
                }
            })
            .catch(error => {
                this.paymentLoading = false;
                console.error('Reservation e-payment error:', error);
                this.showToast('Unable to create payment. Please try again.', 'error');
            });
        },
        markReservationAsPaid() {
            if (!this.transactionId) {
                this.showToast('No payment to mark.', 'error');
                return;
            }

            console.log('Marking Reservation as Paid for Transaction:', this.transactionId);
            this.paymentLoading = true;
            fetch('<?php echo $base_url; ?>/api/paymongo/mark-paid', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ transaction_id: this.transactionId })
            })
            .then(res => res.json())
            .then(data => {
                this.paymentLoading = false;
                console.log('Mark Paid API Result:', data);
                if (data.success) {
                    this.paymentResult = 'paid';
                    this.showToast('Payment successful! Reservation completed.', 'success');
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    this.showToast(data.message || 'Failed to mark as paid.', 'error');
                }
            })
            .catch(error => {
                this.paymentLoading = false;
                console.error('Mark paid error:', error);
                this.showToast('Error finalizing payment.', 'error');
            });
        },

        cancelReservationPayment() {
            this.paymentResult = null;
            this.transactionId = null;
            this.qrCodeUrl = null;
            this.checkoutUrl = null;
            this.cardHolderName = '';
            this.cardNumber = '';
            this.cardCvv = '';
            this.cardExpiry = '';
            this.showToast('Payment cancelled.', 'error');
        },
        showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `px-5 py-2.5 rounded-lg shadow-xl text-white font-bold mb-3 transform transition-all duration-300 translate-y-10 opacity-0 text-xs ${type === 'success' ? 'bg-green-600' : 'bg-red-600'}`;
            toast.innerHTML = `<div class="flex items-center gap-2"><i class="fa-solid ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>${message}</div>`;
            document.body.appendChild(toast);
            setTimeout(() => {
                toast.classList.remove('translate-y-10', 'opacity-0');
            }, 100);
            setTimeout(() => {
                toast.classList.add('translate-y-10', 'opacity-0');
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }
    }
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
