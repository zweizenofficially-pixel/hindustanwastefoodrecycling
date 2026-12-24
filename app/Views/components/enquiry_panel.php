<?php
/**
 * Enquiry form ($form = collection|industrial|contact) plus the configured direct channels.
 * JS (app.js) submits it with fetch and shows the reference; without JS it posts normally and
 * the page shows the flash message. Field names and choices match LeadService's server rules.
 * @var string $form @var string $title @var string|null $intro
 */
$form = in_array($form ?? '', ['collection', 'industrial', 'contact'], true) ? $form : 'contact';
$c    = config(\Config\Hwfr::class);
$tel  = phone_link(); $wa = whatsapp_link(); $email = setting('email');
$id   = 'enq-' . $form;

// name => [label, type, required, options|null, autocomplete, column class, help]
$fields = [
    'collection' => [
        'name'                 => ['Your name', 'text', true, null, 'name', 'col-md-6'],
        'organization'         => ['Company name', 'text', false, null, 'organization', 'col-md-6'],
        'mobile'               => ['Mobile number', 'tel', true, null, 'tel-national', 'col-md-6'],
        'whatsapp'             => ['WhatsApp number', 'tel', false, null, 'tel-national', 'col-md-6', 'Leave empty if it is the same as your mobile.'],
        'email'                => ['Email', 'email', false, null, 'email', 'col-12'],
        'establishment_type'   => ['Establishment type', 'select', true, $c->establishmentTypes, 'off', 'col-md-6'],
        'daily_quantity'       => ['Approximate daily food waste', 'select', true, $c->dailyQuantities, 'off', 'col-md-6'],
        'waste_type'           => ['Type of food waste', 'select', true, $c->wasteTypes, 'off', 'col-md-6'],
        'collection_frequency' => ['Collection frequency needed', 'select', false, $c->collectionFrequencies, 'off', 'col-md-6'],
        'address'              => ['Location (full address for collection)', 'textarea', true, null, 'street-address', 'col-12'],
        'message'              => ['Additional message', 'textarea', false, null, 'off', 'col-12'],
    ],
    'industrial' => [
        'company_name'   => ['Company name', 'text', true, null, 'organization', 'col-md-6'],
        'contact_person' => ['Contact person', 'text', true, null, 'name', 'col-md-6'],
        'mobile'         => ['Mobile number', 'tel', true, null, 'tel-national', 'col-md-6'],
        'email'          => ['Work email', 'email', true, null, 'email', 'col-md-6'],
        'industry'       => ['Industry', 'select', true, $c->industries, 'off', 'col-md-6'],
        'location'       => ['Business location', 'text', true, null, 'address-level2', 'col-md-6'],
        'daily_quantity' => ['Approximate daily food waste', 'select', true, $c->dailyQuantities, 'off', 'col-md-6'],
        'waste_type'     => ['Main type of food waste', 'select', true, $c->wasteTypes, 'off', 'col-md-6'],
        'requirements'   => ['Your requirements', 'textarea', false, null, 'off', 'col-12'],
    ],
    'contact' => [
        'name'    => ['Your name', 'text', true, null, 'name', 'col-md-6'],
        'mobile'  => ['Mobile number', 'tel', true, null, 'tel-national', 'col-md-6'],
        'email'   => ['Email', 'email', false, null, 'email', 'col-md-6'],
        'subject' => ['Subject', 'text', false, null, 'off', 'col-md-6'],
        'message' => ['Your message', 'textarea', true, null, 'off', 'col-12'],
    ],
][$form];
$limits = ['name' => 120, 'contact_person' => 120, 'organization' => 190, 'company_name' => 190, 'email' => 190, 'location' => 190, 'subject' => 190, 'address' => 1000, 'message' => 3000, 'requirements' => 3000];

// No-JS fallback: the redirect back carries the result, old input and field errors for this form only.
$mine        = session('form_type') === $form;
$fieldErrors = $mine ? (array) session('fieldErrors') : [];
$flashOk     = $mine ? session('success') : null;
$flashError  = $mine ? session('error') : null;
?>
<div class="form-panel" id="<?= $id ?>" data-enquiry="<?= $form ?>">
  <h2 class="h3 mb-2"><?= e($title ?? 'Send us an enquiry') ?></h2>
  <?php if (! empty($intro)): ?><p class="text-muted-hw mb-4"><?= e($intro) ?></p><?php endif ?>

  <div class="enquiry-success<?= $flashOk ? '' : ' d-none' ?>" data-enquiry-success tabindex="-1" role="status">
    <div class="enquiry-success-icon" aria-hidden="true"><?= icon('check') ?></div>
    <h3 class="h4 mb-2">Thank you, we have your request</h3>
    <p class="mb-2" data-enquiry-success-text><?= e($flashOk ?? '') ?></p>
    <p class="text-muted-hw small mb-3">Please keep the reference number. Our team will contact you on the number you gave.</p>
    <button type="button" class="btn btn-outline-forest btn-sm" data-enquiry-again>Send another enquiry</button>
  </div>

  <form class="enquiry-form<?= $flashOk ? ' d-none' : '' ?>" action="<?= site_url('enquiry/' . $form) ?>" method="post" novalidate data-enquiry-form>
    <?= csrf_field() ?>
    <input type="hidden" name="form_token" value="<?= \App\Libraries\FormGuard::token() ?>">
    <input type="hidden" name="form_type" value="<?= $form ?>">
    <input type="hidden" name="source_page" value="<?= e(parse_url(current_url(), PHP_URL_PATH) ?: '/') ?>">
    <input type="hidden" name="utm_source"><input type="hidden" name="utm_medium"><input type="hidden" name="utm_campaign">
    <div class="hp-field" aria-hidden="true">
      <label for="<?= $id ?>-website">Leave this field empty</label>
      <input type="text" id="<?= $id ?>-website" name="website" tabindex="-1" autocomplete="off">
    </div>

    <div class="alert alert-danger<?= $flashError ? '' : ' d-none' ?>" role="alert" data-enquiry-error><?= e($flashError ?? '') ?></div>

    <div class="row g-3">
      <?php foreach ($fields as $name => $f): ?>
        <?php
        [$label, $type, $required, $options, $autocomplete, $col] = $f;
        $help     = $f[6] ?? null;
        $fid      = $id . '-' . $name;
        $err      = $fieldErrors[$name] ?? '';
        $value    = $mine ? (string) old($name) : '';
        $describe = trim(($help ? $fid . '-help ' : '') . $fid . '-error');
        $attrs    = 'id="' . $fid . '" name="' . $name . '" autocomplete="' . $autocomplete . '" aria-describedby="' . $describe . '"'
            . ($required ? ' required aria-required="true"' : '') . ($err ? ' aria-invalid="true"' : '')
            . (isset($limits[$name]) ? ' maxlength="' . $limits[$name] . '"' : '');
        $cls = $err ? ' is-invalid' : '';
        ?>
        <div class="<?= $col ?>">
          <label class="form-label" for="<?= $fid ?>"><?= e($label) ?><?= $required ? ' <span class="text-danger" aria-hidden="true">*</span>' : ' <span class="text-muted-hw fw-normal small">(optional)</span>' ?></label>
          <?php if ($type === 'select'): ?>
            <select class="form-select<?= $cls ?>" <?= $attrs ?>>
              <option value="">Choose…</option>
              <?php foreach ($options as $o): ?><option<?= $value === $o ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach ?>
            </select>
          <?php elseif ($type === 'textarea'): ?>
            <textarea class="form-control<?= $cls ?>" rows="3" <?= $attrs ?>><?= e($value) ?></textarea>
          <?php else: ?>
            <input class="form-control<?= $cls ?>" type="<?= $type ?>" value="<?= e($value) ?>" <?= $attrs ?><?= $type === 'tel' ? ' inputmode="tel" placeholder="10-digit mobile number"' : '' ?>>
          <?php endif ?>
          <?php if ($help): ?><div class="form-text" id="<?= $fid ?>-help"><?= e($help) ?></div><?php endif ?>
          <div class="invalid-feedback" id="<?= $fid ?>-error"><?= e($err) ?></div>
        </div>
      <?php endforeach ?>
    </div>

    <button type="submit" class="btn btn-primary btn-lg w-100 mt-4" data-enquiry-submit>
      <span data-idle><?= $form === 'collection' ? 'Request Food Waste Collection' : 'Send enquiry' ?></span>
      <span class="d-none" data-busy><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Sending…</span>
    </button>
    <p class="small text-muted-hw mt-3 mb-0">We use these details only to reply to your enquiry.</p>
  </form>

  <?php if ($wa || $tel || $email): ?>
    <div class="enquiry-direct mt-4 pt-4">
      <p class="small fw-semibold mb-2">Prefer to talk to us directly?</p>
      <div class="d-flex flex-wrap gap-2">
        <?php if ($wa): ?><a class="btn btn-whatsapp btn-sm" href="<?= e($wa) ?>" target="_blank" rel="noopener" data-track="whatsapp" data-track-location="enquiry-<?= $form ?>"><?= icon('whatsapp') ?> WhatsApp</a><?php endif ?>
        <?php if ($tel): ?><a class="btn btn-outline-forest btn-sm" href="<?= e($tel) ?>" data-track="phone" data-track-location="enquiry-<?= $form ?>"><?= icon('phone') ?> Call <?= e(setting('phone')) ?></a><?php endif ?>
        <?php if ($email): ?><a class="btn btn-outline-forest btn-sm" href="mailto:<?= e($email) ?>" data-track="email" data-track-location="enquiry-<?= $form ?>"><?= icon('mail') ?> Email us</a><?php endif ?>
      </div>
    </div>
  <?php endif ?>
</div>
