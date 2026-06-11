<?php
$hash = '$2y$10$PASTE_HASH_FROM_DB_HERE';

if (password_verify('admin123', $hash)) {
    echo "✅ Password MATCHES";
} else {
    echo "❌ Password DOES NOT match";
}
