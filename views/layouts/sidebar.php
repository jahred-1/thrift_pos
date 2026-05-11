<?php $base_url = $base_url ?? ''; ?>
<!-- Overlay for Mobile -->
<div x-show="$store.sidebar.open" 
     x-transition:enter="transition-opacity ease-linear duration-300"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition-opacity ease-linear duration-300"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     @click="$store.sidebar.set(false)"
     class="fixed inset-0 bg-primary/40 backdrop-blur-sm z-[45] md:hidden"
     x-cloak></div>

<aside :class="$store.sidebar.open ? 'translate-x-0 w-64' : '-translate-x-full md:translate-x-0 w-64 md:w-20 lg:w-64'" 
       class="fixed left-0 top-0 h-[100dvh] bg-surface border-r border-border z-50 transition-soft overflow-hidden">
    <div class="flex flex-col h-full w-64 md:w-auto lg:w-64 overflow-hidden">
        <!-- Logo Section (Fixed) -->
        <div class="p-6 flex-shrink-0 bg-surface">
            <div class="flex items-center gap-3 justify-start">
                <div class="w-10 h-10 bg-accent rounded-lg flex items-center justify-center shadow-sm flex-shrink-0">
                    <i class="fa-solid fa-store text-white text-xl"></i>
                </div>
                <h1 :class="$store.sidebar.open ? 'block' : 'hidden lg:block'" class="text-xl font-bold text-primary tracking-tight truncate">Dehlia's Thrift Store</h1>
            </div>
        </div>

        <!-- Navigation Section (Scrollable) -->
        <nav class="flex-1 min-h-0 p-4 space-y-1 overflow-y-auto scrollbar-thin">
            <?php 
            $current_page = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
            $menu_items = [
                ['path' => '/dashboard', 'icon' => 'fa-chart-pie', 'label' => 'Dashboard', 'role' => 'admin'],
                ['path' => '/pos', 'icon' => 'fa-cash-register', 'label' => 'POS', 'role' => 'any'],
                ['path' => '/reservations', 'icon' => 'fa-calendar-check', 'label' => 'Reservations', 'role' => 'any'],
                ['path' => '/inventory', 'icon' => 'fa-boxes-stacked', 'label' => 'Inventory', 'role' => 'admin'],
                ['path' => '/reports', 'icon' => 'fa-chart-line', 'label' => 'Reports', 'role' => 'admin'],
                ['path' => '/sales-history', 'icon' => 'fa-clock-rotate-left', 'label' => 'Sales History', 'role' => 'admin'],
            ];

            foreach ($menu_items as $item): 
                if ($item['role'] !== 'any' && $_SESSION['role'] !== $item['role']) continue;
                
                $is_active = strpos($current_page, $item['path']) !== false;
            ?>
            <a href="<?php echo $base_url . $item['path']; ?>" 
               class="flex items-center gap-3 px-4 py-3 rounded-lg transition-soft group <?php echo $is_active ? 'bg-accent/10 text-accent font-bold' : 'text-secondary hover:bg-background hover:text-primary'; ?>">
                <div class="w-5 flex justify-center flex-shrink-0">
                    <i class="fa-solid <?php echo $item['icon']; ?> text-lg <?php echo $is_active ? 'text-accent' : 'text-secondary group-hover:text-primary'; ?>"></i>
                </div>
                <span :class="$store.sidebar.open ? 'block' : 'hidden lg:block'" class="text-sm truncate"><?php echo $item['label']; ?></span>
            </a>
            <?php endforeach; ?>
        </nav>

        <!-- Bottom Actions (Fixed) -->
        <div class="p-4 border-t border-border space-y-2 flex-shrink-0 bg-surface mt-auto">
            <button x-data="{
                darkMode: localStorage.getItem('darkMode') === 'true' || '<?php echo $_SESSION['theme'] ?? 'light'; ?>' === 'dark',
                init() {
                    if (this.darkMode) {
                        document.documentElement.classList.add('dark');
                    } else {
                        document.documentElement.classList.remove('dark');
                    }
                },
                toggleTheme() {
                    this.darkMode = !this.darkMode;
                    localStorage.setItem('darkMode', this.darkMode);
                    if (this.darkMode) {
                        document.documentElement.classList.add('dark');
                    } else {
                        document.documentElement.classList.remove('dark');
                    }
                    window.dispatchEvent(new CustomEvent('darkModeChanged', { detail: this.darkMode }));
                    this.saveToDB();
                },
                saveToDB() {
                    fetch('<?php echo $base_url; ?>/user/update-theme', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
                        body: 'theme=' + (this.darkMode ? 'dark' : 'light')
                    });
                }
            }" x-init="init()" @click="toggleTheme()" class="w-full flex items-center space-x-3 p-3 rounded-xl text-secondary hover:bg-background hover:text-primary transition-soft">
                <i :class="darkMode ? 'fa-solid fa-sun' : 'fa-solid fa-moon'" class="w-6 text-center flex-shrink-0"></i>
                <span :class="$store.sidebar.open ? 'block' : 'hidden lg:block'" class="font-medium truncate" x-text="darkMode ? 'Light Mode' : 'Dark Mode'"></span>
            </button>
            <a href="<?php echo $base_url; ?>/logout" class="w-full flex items-center space-x-3 p-3 rounded-xl text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-all">
                <i class="fa-solid fa-right-from-bracket w-6 text-center flex-shrink-0"></i>
                <span :class="$store.sidebar.open ? 'block' : 'hidden lg:block'" class="font-medium truncate">Logout</span>
            </a>
        </div>
    </div>
</aside>
