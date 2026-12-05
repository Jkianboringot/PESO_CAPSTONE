php <<'PHP'
<?php

// 1. Fix the audit log: only staff (web guard) can be recorded as user_id
$audit = 'app/Services/AuditLogService.php';
$src = file_get_contents($audit);
$old = "'user_id'    => Auth::id(), // null for guest (applicant) actions";
$new = "'user_id'    => Auth::guard('web')->id(), // staff only. Applicant actions are null.";
if (substr_count($src, $old) === 1) {
    file_put_contents($audit, str_replace($old, $new, $src));
    echo "audit log fixed\n";
} elseif (strpos($src, "Auth::guard('web')->id()") !== false) {
    echo "audit log already fixed\n";
} else {
    echo "ERROR: user_id line not found in AuditLogService. Send me that file.\n";
    exit(1);
}

// 2. Remove the temporary debug message and restore the friendly one
$req = 'app/Livewire/Applicant/RequestEdit.php';
$src = file_get_contents($req);
$old = "'Something went wrong: ' . \$e->getMessage()";
$new = "'Something went wrong. Please try again.'";
if (substr_count($src, $old) === 1) {
    file_put_contents($req, str_replace($old, $new, $src));
    echo "debug message removed\n";
} else {
    echo "debug message already removed\n";
}
PHP

php artisan config:clear
php artisan view:clear