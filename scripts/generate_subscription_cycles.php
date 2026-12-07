<?php
/**
 * Idempotent CLI-only subscription order generator.
 * Configure daily via a protected cron/Task Scheduler job. Generated orders
 * always remain pending manual payment confirmation; this script never charges.
 *
 * Usage: php scripts/generate_subscription_cycles.php [--dry-run]
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require_once dirname(__DIR__) . '/bouquet/includes/config.php';
require_once dirname(__DIR__) . '/bouquet/includes/delivery.php';

$dryRun = in_array('--dry-run', $argv, true);
$timezone = store_timezone($pdo);
$now = new DateTimeImmutable('now', $timezone);
$generationHours = max((int) setting($pdo, 'subscription_generation_lead_hours', '72'), (int) setting($pdo, 'delivery_min_lead_hours', '24'));
$cutoff = $now->modify('+' . $generationHours . ' hours')->format('Y-m-d');
$stmt = $pdo->prepare("SELECT id FROM bouquet_subscriptions WHERE status='active' AND next_delivery_date <= ? ORDER BY next_delivery_date,id LIMIT 200");
$stmt->execute([$cutoff]);
$subscriptionIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
$created = $waiting = $skipped = 0;
echo 'Subscription cycle run · ' . $now->format('Y-m-d H:i T') . ' · due through ' . $cutoff . ($dryRun ? ' · DRY RUN' : '') . PHP_EOL;

foreach ($subscriptionIds as $subscriptionId) {
    try {
        // Read the slot coordinates first, then acquire locks in the same
        // slot -> subscription -> product order used by checkout. This avoids
        // a cycle/subscription lock racing a checkout that holds product rows.
        $preStmt = $pdo->prepare('SELECT status,next_delivery_date,preferred_slot_label FROM bouquet_subscriptions WHERE id=?');
        $preStmt->execute([$subscriptionId]);
        $pre = $preStmt->fetch();
        if (!$pre || $pre['status'] !== 'active' || $pre['next_delivery_date'] > $cutoff) {
            $skipped++;
            continue;
        }
        $preDate = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $pre['next_delivery_date'], $timezone);
        $preSlotId = 0;
        if ($preDate && $preDate->format('Y-m-d') === $pre['next_delivery_date']) {
            $lookupSlot = $pdo->prepare('SELECT id FROM delivery_slots WHERE weekday=? AND label=? AND is_active=1');
            $lookupSlot->execute([(int) $preDate->format('N'), (string) $pre['preferred_slot_label']]);
            $preSlotId = (int) ($lookupSlot->fetchColumn() ?: 0);
        }

        $pdo->beginTransaction();
        $slot = null;
        $slotId = 0;
        if ($preSlotId > 0) {
            $slotLock = $pdo->prepare('SELECT * FROM delivery_slots WHERE id=? AND is_active=1 FOR UPDATE');
            $slotLock->execute([$preSlotId]);
            $slot = $slotLock->fetch() ?: null;
            $slotId = $slot ? (int) $slot['id'] : 0;
        }
        $subscriptionStmt = $pdo->prepare(
            "SELECT s.*, u.nama_lengkap AS buyer_name, u.email AS buyer_email, u.telepon AS buyer_phone,
                    p.nama AS current_product_name, p.is_active AS product_active, p.is_demo AS product_demo,
                    p.pricing_mode, p.availability_mode, p.stok AS current_stock
             FROM bouquet_subscriptions s
             JOIN users u ON u.id=s.user_id
             JOIN produk p ON p.id=s.product_id
             WHERE s.id=?"
        );
        $subscriptionStmt->execute([$subscriptionId]);
        $subscription = $subscriptionStmt->fetch();
        if (!$subscription || $subscription['status'] !== 'active' || $subscription['next_delivery_date'] !== $pre['next_delivery_date'] || $subscription['preferred_slot_label'] !== $pre['preferred_slot_label'] || $subscription['next_delivery_date'] > $cutoff) {
            $pdo->rollBack();
            $skipped++;
            continue;
        }
        $dueDate = (string) $subscription['next_delivery_date'];
        $cycleNumber = (int) $subscription['next_cycle_number'];
        $idempotencyKey = hash('sha256', 'subscription:' . $subscriptionId . ':cycle:' . $cycleNumber . ':' . $dueDate);

        // Lock product before subscription/cycle rows. Checkout uses the same
        // slot -> product -> reservation ordering, avoiding lock inversion.
        $productId = (int) $subscription['product_id'];
        $productLock = $pdo->prepare('SELECT * FROM produk WHERE id=? FOR UPDATE');
        $productLock->execute([$productId]);
        $product = $productLock->fetch();
        $subscriptionLock = $pdo->prepare('SELECT status,next_delivery_date,next_cycle_number,preferred_slot_label FROM bouquet_subscriptions WHERE id=? FOR UPDATE');
        $subscriptionLock->execute([$subscriptionId]);
        $lockedSubscription = $subscriptionLock->fetch();
        if (!$lockedSubscription || $lockedSubscription['status'] !== 'active' || $lockedSubscription['next_delivery_date'] !== $dueDate || (int) $lockedSubscription['next_cycle_number'] !== $cycleNumber || $lockedSubscription['preferred_slot_label'] !== $subscription['preferred_slot_label']) {
            $pdo->rollBack();
            $skipped++;
            continue;
        }
        $cycleStmt = $pdo->prepare('SELECT * FROM subscription_cycles WHERE subscription_id=? AND cycle_number=? FOR UPDATE');
        $cycleStmt->execute([$subscriptionId, $cycleNumber]);
        $cycle = $cycleStmt->fetch();
        if ($cycle && $cycle['status'] === 'order_created') {
            $pdo->commit();
            $skipped++;
            continue;
        }
        if (!$cycle) {
            $pdo->prepare("INSERT INTO subscription_cycles (subscription_id,cycle_number,due_date,idempotency_key,status) VALUES (?,?,?,?,'awaiting_capacity')")
                ->execute([$subscriptionId, $cycleNumber, $dueDate, $idempotencyKey]);
            $cycleId = (int) $pdo->lastInsertId();
        } else {
            $cycleId = (int) $cycle['id'];
            if ($cycle['idempotency_key'] !== $idempotencyKey || $cycle['due_date'] !== $dueDate) {
                $pdo->prepare('UPDATE subscription_cycles SET due_date=?,idempotency_key=?,updated_at=NOW() WHERE id=?')
                    ->execute([$dueDate, $idempotencyKey, $cycleId]);
            }
        }

        $subscriptionDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate, $timezone);
        if (!$subscriptionDate || $subscriptionDate->format('Y-m-d') !== $dueDate) {
            if ($dryRun) $pdo->rollBack();
            else {
                $pdo->prepare("UPDATE subscription_cycles SET status='awaiting_capacity',last_attempt_at=NOW() WHERE id=?")->execute([$cycleId]);
                $pdo->commit();
            }
            $waiting++;
            continue;
        }
        if ($slotId < 1 || !$slot) {
            if ($dryRun) $pdo->rollBack();
            else {
                $pdo->prepare("UPDATE subscription_cycles SET status='awaiting_capacity',last_attempt_at=NOW() WHERE id=?")->execute([$cycleId]);
                $pdo->commit();
            }
            echo 'WAIT capacity: subscription #' . $subscriptionId . ' · ' . $dueDate . PHP_EOL;
            $waiting++;
            continue;
        }
        $slotValidation = validate_delivery_slot($pdo, $dueDate, $slotId, $cycleId);
        if (!$slotValidation['valid']) {
            if ($dryRun) $pdo->rollBack();
            else {
                $pdo->prepare("UPDATE subscription_cycles SET status='awaiting_capacity',last_attempt_at=NOW() WHERE id=?")->execute([$cycleId]);
                $pdo->commit();
            }
            echo 'WAIT capacity: subscription #' . $subscriptionId . ' · ' . $slotValidation['error'] . PHP_EOL;
            $waiting++;
            continue;
        }

        $quantity = (int) $subscription['quantity'];
        if (!$product || (int) $product['is_active'] !== 1 || (int) $product['is_demo'] === 1 || $product['pricing_mode'] !== 'fixed' || $product['availability_mode'] !== 'stock' || (int) $product['stok'] < $quantity) {
            if ($dryRun) $pdo->rollBack();
            else {
                $pdo->prepare("UPDATE subscription_cycles SET status='awaiting_stock',last_attempt_at=NOW() WHERE id=?")->execute([$cycleId]);
                $pdo->commit();
            }
            echo 'WAIT stock: subscription #' . $subscriptionId . PHP_EOL;
            $waiting++;
            continue;
        }
        if ($dryRun) {
            $pdo->rollBack();
            echo 'READY: subscription #' . $subscriptionId . ' · ' . $dueDate . PHP_EOL;
            $skipped++;
            continue;
        }

        $unitPrice = (float) $subscription['unit_price'];
        $subtotal = round($unitPrice * $quantity, 2);
        $shipping = shipping_cost($pdo, $subtotal);
        $total = round($subtotal + $shipping, 2);
        $orderNumber = generate_order_number($pdo);
        $orderToken = order_token();
        $slot = $slotValidation['slot'];
        $deliveryTime = substr((string) $slot['starts_at'], 0, 5) . '–' . substr((string) $slot['ends_at'], 0, 5);
        $insertOrder = $pdo->prepare(
            'INSERT INTO pesanan (order_number,order_token,user_id,nama,penerima_nama,email,telepon,penerima_telepon,alamat,
                delivery_date,delivery_time,delivery_slot_id,subtotal,shipping_cost,discount,total,metode_bayar,catatan,status,payment_status)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,0,?,?,?, ?,?)'
        );
        $insertOrder->execute([
            $orderNumber, $orderToken, (int) $subscription['user_id'], $subscription['buyer_name'],
            $subscription['recipient_name'], $subscription['buyer_email'], $subscription['buyer_phone'] ?: $subscription['recipient_phone'],
            $subscription['recipient_phone'], $subscription['address'], $dueDate, $deliveryTime, $slotId,
            $subtotal, $shipping, $total, 'transfer', 'Langganan #' . $subscriptionId . ' · siklus ' . $cycleNumber . ' · pembayaran manual WhatsApp',
            'baru', 'menunggu_pembayaran',
        ]);
        $orderId = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO detail_pesanan (pesanan_id,produk_id,nama_produk,gambar_produk,qty,harga,subtotal) VALUES (?,?,?,?,?,?,?)')
            ->execute([$orderId, $productId, $product['nama'], $product['gambar'], $quantity, $unitPrice, $subtotal]);
        $stockUpdate = $pdo->prepare('UPDATE produk SET stok=stok-? WHERE id=? AND stok>=?');
        $stockUpdate->execute([$quantity, $productId, $quantity]);
        if ($stockUpdate->rowCount() !== 1) throw new DomainException('Stok berubah sebelum order langganan tersimpan.');
        $pdo->prepare('INSERT INTO stock_movements (produk_id,qty_change,movement_type,reference_type,reference_id,note,created_by) VALUES (?,?,?,?,?,?,?)')
            ->execute([$productId, -$quantity, 'subscription_sale', 'order', $orderId, 'Langganan #' . $subscriptionId . ' siklus ' . $cycleNumber, (int) $subscription['user_id']]);
        $history = $pdo->prepare('INSERT INTO order_status_history (pesanan_id,field_name,old_value,new_value,note,changed_by) VALUES (?,?,?,?,?,?)');
        $history->execute([$orderId, 'status', null, 'baru', 'Pesanan langganan dibuat', (int) $subscription['user_id']]);
        $history->execute([$orderId, 'payment_status', null, 'menunggu_pembayaran', 'Pembayaran manual WhatsApp belum dikonfirmasi', (int) $subscription['user_id']]);
        $pdo->prepare("UPDATE subscription_cycles SET status='order_created',order_id=?,last_attempt_at=NOW(),updated_at=NOW() WHERE id=?")
            ->execute([$orderId, $cycleId]);

        $nextDate = match ($subscription['frequency']) {
            'weekly' => $subscriptionDate->modify('+7 days'),
            'biweekly' => $subscriptionDate->modify('+14 days'),
            'monthly' => (function () use ($subscriptionDate): DateTimeImmutable {
                $first = $subscriptionDate->modify('first day of next month');
                $day = min((int) $subscriptionDate->format('j'), (int) $first->format('t'));
                return $first->setDate((int) $first->format('Y'), (int) $first->format('n'), $day);
            })(),
            default => throw new DomainException('Frekuensi langganan tidak valid.'),
        };
        $pdo->prepare('UPDATE bouquet_subscriptions SET next_delivery_date=?,next_cycle_number=next_cycle_number+1,updated_at=NOW() WHERE id=?')
            ->execute([$nextDate->format('Y-m-d'), $subscriptionId]);
        $pdo->commit();
        echo 'ORDER ' . $orderNumber . ' · subscription #' . $subscriptionId . ' · pending manual payment' . PHP_EOL;
        $created++;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Subscription cycle generation failed for #' . $subscriptionId . ': ' . $e->getMessage());
        fwrite(STDERR, 'ERROR subscription #' . $subscriptionId . ': ' . $e->getMessage() . PHP_EOL);
        $skipped++;
    }
}

echo "Complete · created={$created} waiting={$waiting} skipped={$skipped}" . PHP_EOL;
