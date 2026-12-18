<?php $title = $property['title']; require APP_ROOT . '/views/layout/header.php'; ?>
<div class="container py-5">
  <a href="/" class="link-success">Back to properties</a>
  <div class="row g-5 mt-1">
    <div class="col-lg-8">
      <?php if ($images): ?><div class="row g-3 mb-4"><?php foreach ($images as $image): ?><div class="col-12"><img class="property-gallery-img" src="/media/<?= (int)$image['id'] ?>" alt="<?= e($image['alt_text'] ?? $property['title']) ?>" loading="lazy"></div><?php endforeach ?></div><?php else: ?><div class="property-placeholder rounded-4 mb-4" style="min-height:380px">Property image</div><?php endif ?>
      <span class="badge text-bg-light"><?= e(property_transaction_label($property['transaction_type'])) ?></span>
      <h1 class="display-6 fw-bold mt-3"><?= e($property['title']) ?></h1>
      <p class="text-muted-strong fs-5"><?= e(implode(', ', array_filter([$property['neighborhood'], $property['city'], $property['province'], $property['country']]))) ?></p>
      <hr>
      <h2 class="h4">Property details</h2>
      <div class="row g-3 my-2">
        <?php foreach (['property_type'=>'Type','bedrooms'=>'Bedrooms','bathrooms'=>'Bathrooms','rooms'=>'Rooms','garages'=>'Garages','garage_size_sqft'=>'Garage size (sq ft)','size_sqft'=>'Size (sq ft)','land_area_sqft'=>'Land area (sq ft)','year_built'=>'Year built','property_id'=>'Property ID'] as $key => $label): if (($property[$key] ?? '') !== '' && ($property[$key] ?? null) !== null): ?>
          <div class="col-6 col-md-4"><div class="small text-muted-strong"><?= e($label) ?></div><strong><?= e((string)$property[$key]) ?></strong></div>
        <?php endif; endforeach ?>
      </div>
      <?php if (!empty($floorPlans)): ?><h2 class="h4 mt-4">Floor plans</h2><div class="row g-3 mb-4"><?php foreach ($floorPlans as $floorPlan): ?><div class="col-12 col-sm-6">
        <?php if ($floorPlan['mime_type'] === 'image/webp'): ?><a href="/media/<?= (int)$floorPlan['id'] ?>"><img class="property-plan-img" src="/media/<?= (int)$floorPlan['id'] ?>" alt="Floor plan for <?= e($property['title']) ?>" loading="lazy"></a>
        <?php else: ?><div class="bg-white rounded-3 p-3 h-100"><div class="fw-semibold mb-2"><?= e($floorPlan['original_name']) ?></div><a class="btn btn-sm btn-outline-success" href="/media/<?= (int)$floorPlan['id'] ?>">Download floor plan (PDF)</a></div><?php endif ?>
      </div><?php endforeach ?></div><?php endif ?>
      <?php if (!empty($property['additional_details'])): ?><h2 class="h4 mt-4">Additional details</h2><dl class="row"><?php foreach ($property['additional_details'] as $detail): ?><dt class="col-sm-4"><?= e($detail['title'] ?? '') ?></dt><dd class="col-sm-8"><?= e($detail['value'] ?? '') ?></dd><?php endforeach ?></dl><?php endif ?>
      <?php $features = $property['features'] ?? []; if ($features): ?><h2 class="h4 mt-4">Features</h2><ul class="row row-cols-2 g-2 list-unstyled mb-4"><?php foreach ($features as $feature): ?><li class="col">✓ <?= e((string)$feature) ?></li><?php endforeach ?></ul><?php endif ?>
      <h2 class="h4 mt-4">Description</h2><div class="property-description"><?= nl2br(e($property['description'])) ?></div>
    </div>
    <aside class="col-lg-4"><div class="bg-white rounded-4 shadow-sm p-4 sticky-top" style="top:1rem">
      <div class="text-muted-strong">Price</div><div class="h3 text-success fw-bold mb-4"><?= e(property_price($property)) ?></div>
      <h2 class="h5">Ask about this property</h2>
      <?php if ($message = flash('success')): ?><div class="alert alert-success" role="status"><?= e($message) ?></div><?php endif ?>
      <?php if ($message = flash('error')): ?><div class="alert alert-danger" role="alert"><?= e($message) ?></div><?php endif ?>
      <form id="enquiry" action="/enquiry" method="post">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="property_id" value="<?= (int)$property['id'] ?>"><input type="hidden" name="slug" value="<?= e($property['slug']) ?>">
        <div class="mb-3"><label class="form-label" for="name">Your name</label><input class="form-control" id="name" name="name" required maxlength="160" autocomplete="name"></div>
        <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" required maxlength="254" autocomplete="email"></div>
        <div class="mb-3"><label class="form-label" for="phone">Phone (optional)</label><input class="form-control" id="phone" name="phone" type="tel" maxlength="40" autocomplete="tel"></div>
        <div class="mb-3"><label class="form-label" for="message">Message</label><textarea class="form-control" id="message" name="message" rows="4" required maxlength="5000"></textarea></div>
        <button class="btn btn-success w-100" type="submit">Send enquiry</button>
      </form>
    </div></aside>
  </div>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
