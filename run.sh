php <<'PHP'
<?php
$file = 'app/Livewire/Applicant/RequestEdit.php';
$src = file_get_contents($file);
$old = "'Something went wrong. Please try again.'";
$new = "'Something went wrong: ' . \$e->getMessage()";
if (substr_count($src, $old) !== 1) { echo "ERROR: message not found or already changed\n"; exit(1); }
file_put_contents($file, str_replace($old, $new, $src));
echo "temporary debug message added\n";
PHP