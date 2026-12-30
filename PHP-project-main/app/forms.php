<?php
declare(strict_types=1);

const SEX_OPTIONS = ['Female', 'Male', 'Prefer not to say'];

function field(string $label, string $type = 'text', int $max = 0, array $extra = []): array
{
    return $extra + ['label' => $label, 'type' => $type, 'max' => $max, 'required' => true];
}

function accountFields(bool $editing = false): array
{
    return [
        'first_name' => field('First name', 'text', 60),
        'last_name' => field('Last name', 'text', 60),
        'sex' => field('Sex', 'select', extra: ['choices' => array_combine(SEX_OPTIONS, SEX_OPTIONS)]),
        'username' => field('Username', 'username', 32, ['hint' => 'Use 3–32 letters, numbers, dots, hyphens or underscores.']),
        'email' => field('Email address', 'email', 180),
        'phone' => field('Phone number', 'tel', 25),
        'password' => field($editing ? 'New password' : 'Password', 'password', 72, [
            'required' => !$editing,
            'hint' => $editing ? 'Leave blank to keep the existing password.' : 'Use at least 10 characters (maximum 72 bytes).',
        ]),
        'avatar' => field('Profile picture', 'file', extra: ['required' => false, 'hint' => 'JPEG, PNG or WebP. Up to 2 MB.']),
    ];
}

function selectField(string $label, array $choices): array
{
    return field($label, 'select', extra: ['choices' => array_combine($choices, $choices)]);
}

function formValues(array $fields, array $input): array
{
    $data = [];
    $errors = [];
    foreach ($fields as $key => $spec) {
        if ($spec['type'] === 'file') {
            continue;
        }
        $type = $spec['type'];
        $entry = $type === 'password' ? ($input[$key] ?? '') : value($input, $key);
        $entry = is_string($entry) ? $entry : '';
        if ($type === 'code') {
            $entry = strtoupper($entry);
        }
        if (in_array($type, ['slug', 'username', 'email'], true)) {
            $entry = strtolower($entry);
        }
        $data[$key] = $entry;
        $label = $spec['label'];
        if ($entry === '') {
            if ($spec['required']) {
                $errors[$key] = "$label is required.";
            }
            continue;
        }
        if ($spec['max'] && mb_strlen($entry) > $spec['max']) {
            $errors[$key] = "$label must be {$spec['max']} characters or fewer.";
            continue;
        }

        $valid = match ($type) {
            'email' => filter_var($entry, FILTER_VALIDATE_EMAIL) !== false,
            'tel' => preg_match('/\A\+?[0-9][0-9 ().-]{5,24}\z/', $entry) &&
                strlen(preg_replace('/\D/', '', $entry)) >= 7,
            'select' => array_key_exists($entry, $spec['choices']),
            'date' => preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $entry, $parts) &&
                (int) $parts[1] >= 1000 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]),
            'number' => positiveId($entry) >= 1 && positiveId($entry) <= 30,
            'money' => preg_match('/\A\d{1,8}(?:\.\d{1,2})?\z/', $entry),
            'username' => preg_match('/\A[a-z0-9][a-z0-9._-]{2,31}\z/', $entry),
            'password' => validPassword($entry),
            'code' => preg_match('/\A[A-Z0-9][A-Z0-9-]{0,19}\z/', $entry),
            'slug' => preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $entry),
            'year' => preg_match('/\A([1-9]\d{3})\/([1-9]\d{3})\z/', $entry, $years) &&
                (int) $years[2] === (int) $years[1] + 1,
            default => true,
        };
        if (!$valid) {
            $errors[$key] = match ($type) {
                'year' => 'Enter two consecutive years in the format 2026/2027.',
                'password' => 'Use at least 10 characters and no more than 72 bytes.',
                'code' => 'Use letters, numbers and hyphens, starting with a letter or number.',
                'slug' => 'Use letters or numbers separated by single hyphens.',
                'number' => 'Enter a whole number from 1 to 30.',
                'money' => 'Enter a USD amount with up to two decimal places.',
                default => "Enter a valid $label.",
            };
        }
    }

    return [$data, $errors];
}

function validPassword(string $password): bool
{
    return !str_contains($password, "\0") && mb_strlen($password) >= 10 && strlen($password) <= 72;
}

function uploadedAvatar(): array
{
    $upload = $_FILES['avatar'] ?? null;
    if (!$upload || $upload['error'] === UPLOAD_ERR_NO_FILE) {
        return [[], null];
    }
    if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name']) || $upload['size'] > 2 * 1024 * 1024) {
        return [[], 'Choose an image of 2 MB or less.'];
    }
    $image = @getimagesize($upload['tmp_name']);
    $mime = $image['mime'] ?? '';
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || $image[0] > 4096 || $image[1] > 4096) {
        return [[], 'Choose a JPEG, PNG or WebP image up to 4096 by 4096 pixels.'];
    }
    $data = file_get_contents($upload['tmp_name']);
    if ($data === false) {
        return [[], 'The picture could not be read.'];
    }

    return [['avatar' => $data, 'avatar_mime' => $mime], null];
}

function showErrors(array $errors): void
{
    if (!$errors) {
        return;
    }
    echo '<div class="alert error" role="alert"><strong>Check the form and try again.</strong><ul>';
    foreach ($errors as $error) {
        echo '<li>' . e($error) . '</li>';
    }
    echo '</ul></div>';
}

function showFields(array $fields, array $data, array $errors = []): void
{
    foreach ($fields as $key => $spec) {
        $type = $spec['type'];
        $label = $spec['label'];
        $id = $spec['id'] ?? $key;
        $entry = $data[$key] ?? '';
        $full = in_array($type, ['textarea', 'file'], true) ? ' full' : '';
        $attributes = ' id="' . e($id) . '" name="' . e($key) . '"';
        $attributes .= $spec['required'] ? ' required' : '';
        $attributes .= isset($errors[$key]) ? ' aria-invalid="true"' : '';
        $attributes .= isset($spec['hint']) ? ' aria-describedby="' . e($id) . '-hint"' : '';
        echo '<div class="field' . $full . '"><label for="' . e($id) . '">' . e($label) . '</label>';

        if ($type === 'select') {
            echo "<select$attributes><option value=\"\">Choose an option</option>";
            foreach ($spec['choices'] as $option => $caption) {
                $selected = (string) $option === (string) $entry ? ' selected' : '';
                echo '<option value="' . e($option) . '"' . $selected . '>' . e($caption) . '</option>';
            }
            echo '</select>';
        } elseif ($type === 'textarea') {
            echo "<textarea$attributes rows=\"7\" maxlength=\"" . e($spec['max']) . '">' . e($entry) . '</textarea>';
        } else {
            $htmlType = in_array($type, ['date', 'number', 'tel', 'email', 'password', 'file'], true) ? $type : 'text';
            $attributes .= $spec['max'] ? ' maxlength="' . e($spec['max']) . '"' : '';
            $attributes .= match ($type) {
                'number' => ' min="1" max="30" step="1"',
                'password' => ' autocomplete="new-password" minlength="10"',
                'file' => ' accept="image/jpeg,image/png,image/webp"',
                default => '',
            };
            $inputValue = in_array($type, ['password', 'file'], true) ? '' : ' value="' . e($entry) . '"';
            echo '<input type="' . $htmlType . '"' . $attributes . $inputValue . '>';
        }
        if (isset($spec['hint'])) {
            echo '<small id="' . e($id) . '-hint">' . e($spec['hint']) . '</small>';
        }
        echo '</div>';
    }
}
