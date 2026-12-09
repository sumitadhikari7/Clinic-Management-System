            <div class="form-row">
                <div class="form-group">
                    <label for="appointment_date">Appointment date</label>
                    <input type="date" name="appointment_date" id="appointment_date" value="<?= h($dateChoice) ?>"
                        min="<?= h($minDate) ?>" max="9999-12-31" required>
                </div>
                <div class="form-group">
                    <label for="time">Available time</label>
                    <select name="time" id="time" aria-describedby="time-choice-status" required>
                        <option value=""><?= $timeOptions ? 'Choose a time' : 'No available times' ?></option>
                        <?php foreach ($timeOptions as $value => $label): ?>
                            <option value="<?= h($value) ?>" <?= $timeChoice === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="optional" id="time-choice-status" role="status"><?= $timeOptions
                        ? 'Times are shown in the clinic’s local time.'
                        : 'Choose another date to see available times.' ?></small>
                </div>
            </div>
