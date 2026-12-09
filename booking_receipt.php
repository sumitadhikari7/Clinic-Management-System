                <h2><?= h($receiptTitle) ?></h2>
                <p>Appointment time <strong><?= h((new DateTimeImmutable($receiptTime, $timezone))->format('l, M j, Y · g:i A')) ?></strong></p>
                <p><?= h($receiptMessage) ?></p>
