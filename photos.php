<?php
// Run inside the vehicle transaction so a failed upload leaves the old photos intact.
function savePhotos($vehicleId)
{
    for ($slot = 1; $slot <= 3; $slot++) {
        $file = $_FILES["photo$slot"] ?? null;
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            if (isset($_POST["remove$slot"])) {
                query('DELETE FROM vehicle_photos WHERE vehicle_id = ? AND slot = ?', [$vehicleId, $slot]);
            }
            continue;
        }

        check($file['error'] === UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name'])
            && $file['size'] <= 2 * 1024 * 1024, "Photo $slot could not be uploaded. Use a file up to 2 MB.");
        $info = @getimagesize($file['tmp_name']);
        check(
            $info && in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true),
            "Photo $slot must be a JPG, PNG or WebP image."
        );

        query(
            'INSERT INTO vehicle_photos (vehicle_id, slot, mime, image_data) VALUES (?, ?, ?, ?)
               ON DUPLICATE KEY UPDATE mime = VALUES(mime), image_data = VALUES(image_data)',
            [$vehicleId, $slot, $info['mime'], file_get_contents($file['tmp_name'])]
        );
    }
}

function photoSlots($vehicleId)
{
    return query('SELECT slot FROM vehicle_photos WHERE vehicle_id = ? ORDER BY slot', [$vehicleId])
        ->fetchAll(PDO::FETCH_COLUMN);
}

function photoFields($vehicleId)
{
    $slots = photoSlots($vehicleId);
?>
    <fieldset class="photos">
        <legend>Vehicle photos</legend>
        <p>Add up to three photos. The first available photo is the cover. Leave all slots empty to use the illustration.</p>
        <p>JPG, PNG or WebP · Up to 2 MB each</p>
        <?php for ($slot = 1; $slot <= 3; $slot++): ?>
            <div class="slot">
                <label>Photo <?= $slot ?>
                    <input type="file" name="photo<?= $slot ?>" accept="image/jpeg,image/png,image/webp">
                </label>
                <?php if (in_array($slot, $slots)): ?>
                    <img src="photo.php?vehicle=<?= (int) $vehicleId ?>&amp;slot=<?= $slot ?>" alt="Current photo <?= $slot ?>">
                    <label><input type="checkbox" name="remove<?= $slot ?>"> Remove photo <?= $slot ?></label>
                <?php endif ?>
            </div>
        <?php endfor ?>
    </fieldset>
<?php
}

function vehicleGallery($vehicle)
{
    $id = (int) $vehicle['id'];
    $slots = photoSlots($id);
    if (!$slots) {
        car($vehicle);
        return;
    }
    $url = "photo.php?vehicle=$id&amp;slot=";
?>
    <div class="gallery">
        <img class="cover" src="<?= $url . $slots[0] ?>" alt="<?= h($vehicle['name']) ?>">
        <?php if (count($slots) > 1): ?>
            <div class="thumbs">
                <?php foreach ($slots as $slot): ?>
                    <button type="button" aria-label="Show photo <?= $slot ?>"
                        aria-pressed="<?= $slot == $slots[0] ? 'true' : 'false' ?>"
                        onclick="this.closest('.gallery').querySelector('.cover').src = this.firstElementChild.src;
                                 this.parentElement.querySelectorAll('button').forEach(b => b.setAttribute('aria-pressed', b === this))">
                        <img src="<?= $url . $slot ?>" alt="">
                    </button>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
<?php
}
