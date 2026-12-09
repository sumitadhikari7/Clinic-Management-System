                <div class="form-group">
                    <label for="patient_id">Existing patient <span class="optional">(optional)</span></label>
                    <select name="patient_id" id="patient_id" aria-describedby="appointment-name-help">
                        <option value="">Enter a name manually</option>
                        <?php foreach ($conn->query('SELECT id, name FROM patients ORDER BY name, id') as $patient): ?>
                            <option value="<?= h($patient['id']) ?>" <?= (string) $patient['id'] === (string) $patientChoice ? 'selected' : '' ?>>
                                <?= h($patient['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="optional" id="appointment-name-help">Select a patient record or enter the name below.</small>
                </div>
                <div class="form-group" id="visitor-name-field">
                    <label for="visitor_name">Name for the appointment</label>
                    <input type="text" name="visitor_name" id="visitor_name" maxlength="100" value="<?= h($visitorChoice) ?>">
                </div>
