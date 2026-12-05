cp resources/views/layouts/app.blade.php.part4.bak resources/views/layouts/app.blade.php

cat > /tmp/part4_staff.php <<'PHP'
<?php
$file = 'resources/views/layouts/app.blade.php';
$src  = file_get_contents($file);

// 1) Nav entry after the Skills Gap Analysis entry in $mainNav
$entry = "            ['route' => 'edit-requests', 'icon' => 'fa-user-edit', 'label' => 'Edit Requests'],\n";
$count = 0;
$src = preg_replace('/(\s*\[\'route\' => \'skills-gap\'[^\n]*\n)/', '$1' . $entry, $src, 1, $count);
if ($count !== 1) {
    echo "ERROR: skills-gap nav entry not found.\n";
    exit(1);
}

// 2) Highlight the item on the detail page too
$n = 0;
$src = str_replace(
    "request()->routeIs(\$item['route'])",
    "request()->routeIs(\$item['route'], \$item['route'] . '.*')",
    $src, $n
);
if ($n < 1) {
    echo "ERROR: nav active-state check not found.\n";
    exit(1);
}

// 3) Toast for session('notify'), placed before @livewireScripts
$toast = <<<'HTML'
    @if (session('notify'))
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show" x-transition
            class="fixed top-4 right-4 z-50 max-w-sm px-4 py-3 rounded-lg shadow-lg text-sm text-white
                {{ session('notify')['type'] === 'success' ? 'bg-emerald-600' : 'bg-red-600' }}">
            {{ session('notify')['message'] }}
        </div>
    @endif

HTML;

$count = 0;
$src = preg_replace('/(\n[ \t]*@livewireScripts)/', "\n" . $toast . '$1', $src, 1, $count);
if ($count !== 1) {
    echo "ERROR: @livewireScripts not found.\n";
    exit(1);
}

file_put_contents($file, $src);
echo "staff layout updated\n";
PHP

php /tmp/part4_staff.php
php artisan view:clear
php artisan route:clear