                <?php if (!$times): ?>
                    <h2><?= $isOpenDay ? 'No times available' : 'Clinic closed' ?></h2>
                    <p><?= h($day->format('l, M j, Y')) ?><?= $isOpenDay ? ' has no remaining appointments online.' : ' is outside the clinic’s opening days.' ?></p>
                    <?php if ($nextDay !== $date && strlen($nextDay) === 10): ?>
                        <a class="back-link" href="?date=<?= h($nextDay) ?>">Check the next opening day <span aria-hidden="true">→</span></a>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="form-group">
                        <label for="time">Available times for <?= h($day->format('l, M j, Y')) ?></label>
                        <select name="time" id="time" required>
                            <option value="">Choose a time</option>
                            <?php foreach ($times as $value => $time): ?>
                                <option value="<?= h($value) ?>"><?= h($time->format('g:i A')) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="optional">Times are shown in the clinic’s local time.</small>
                    </div>
                <?php endif; ?>
