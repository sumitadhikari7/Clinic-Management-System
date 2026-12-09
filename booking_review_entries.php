            <h2 id="booking-list-heading">Guest requests and bookings</h2>
            <?php if ($entries->num_rows === 0): ?>
                <p class="panel booking-notice">No pending requests or upcoming guest bookings.</p>
            <?php else: ?>
                <div class="booking-queue">
                    <?php foreach ($entries as $entry): ?>
                        <?php
                        $pending = $entry['status'] === 'pending';
                        $past = $entry['starts_at'] <= $now->format('Y-m-d H:i:s');
                        ?>
                        <article class="panel booking-entry">
                            <div class="booking-entry__info">
                                <h3><?= h((new DateTimeImmutable($entry['starts_at'], $timezone))->format('D, M j, Y · g:i A')) ?></h3>
                                <?= statusBadge($entry['status'] === 'scheduled' ? 'confirmed' : $entry['status']) ?>
                                <p><?= h($entry['name']) ?> <span aria-hidden="true">·</span> <?= h($entry['phone']) ?></p>
                            </div>
                            <form method="post" class="cell-actions">
                                <?= csrfField() ?>
                                <?php if ($pending): ?>
                                    <input type="hidden" name="slot_id" value="<?= h($entry['id']) ?>">
                                    <input type="hidden" name="revision" value="<?= h($entry['revision']) ?>">
                                    <button type="submit" name="action" value="confirm" <?= $past ? 'disabled' : '' ?>>Confirm</button>
                                    <button type="submit" class="delete" name="action" value="decline">Decline</button>
                                <?php else: ?>
                                    <a class="edit" href="updt_appoint.php?appointment_id=<?= h($entry['id']) ?>">View appointment</a>
                                    <?php if ($entry['status'] === 'scheduled'): ?>
                                        <input type="hidden" name="appointment_id" value="<?= h($entry['id']) ?>">
                                        <input type="hidden" name="starts_at" value="<?= h($entry['starts_at']) ?>">
                                        <button type="submit" class="delete" name="action" value="cancel">Cancel booking</button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
