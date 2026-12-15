<?php
$isEdit = isset($property['id']);
$title = $isEdit ? 'Edit property' : 'Add a property';
$defaults = [
    'title'=>'', 'description'=>'', 'transaction_type'=>'sale', 'property_type'=>'House',
    'listing_source'=>'property_library', 'publication_status'=>'draft', 'price'=>'', 'price_unit'=>'none',
    'price_period'=>'', 'before_price_label'=>'', 'after_price_label'=>'', 'price_on_call'=>0,
    'province'=>'', 'city'=>'', 'neighborhood'=>'', 'country'=>'Ghana', 'size_sqft'=>'',
    'land_area_sqft'=>'', 'rooms'=>'', 'bedrooms'=>'', 'bathrooms'=>'', 'garages'=>'',
    'year_built'=>'', 'property_id'=>'', 'featured'=>0,
];
$property = array_merge($defaults, $property);
$featureValues = $property['features'] ?? [];
$featuresValue = is_array($featureValues) ? implode(', ', $featureValues) : (string)$featureValues;
$detailRows = $property['additional_details'] ?? [];
if (isset($property['detail_title'], $property['detail_value']) && is_array($property['detail_title']) && is_array($property['detail_value'])) {
    $detailRows = [];
    foreach ($property['detail_title'] as $index => $detailTitle) {
        $detailRows[] = ['title' => $detailTitle, 'value' => $property['detail_value'][$index] ?? ''];
    }
}
if (!$detailRows) $detailRows = [['title'=>'','value'=>'']];
require APP_ROOT . '/views/layout/header.php';
?>
<div class="admin-nav text-white"><div class="container py-3 d-flex justify-content-between"><a class="text-white text-decoration-none" href="/admin/properties">Properties</a><form method="post" action="/admin/logout"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><button class="btn btn-sm btn-outline-light">Sign out</button></form></div></div>
<div class="container py-5">
  <h1 class="h2 mb-4"><?= $isEdit ? 'Edit property' : 'Add a property' ?></h1>
  <?php if ($errors): ?><div class="alert alert-danger" role="alert"><strong>Please correct these fields:</strong><ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
  <form method="post" action="<?= $isEdit ? '/admin/properties/'.(int)$property['id'].'/edit' : '/admin/properties' ?>">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <section class="form-section"><h2 class="h5 mb-3">Basic information</h2><div class="row g-3">
      <div class="col-12"><label class="form-label" for="title">Property title <span class="text-danger">*</span></label><input class="form-control" id="title" name="title" value="<?= e((string)$property['title']) ?>" maxlength="180" required></div>
      <div class="col-12"><label class="form-label" for="description">Description <span class="text-danger">*</span></label><textarea class="form-control" id="description" name="description" rows="6" required><?= e((string)$property['description']) ?></textarea></div>
      <div class="col-md-4"><label class="form-label" for="transaction">Purpose</label><select class="form-select" id="transaction" name="transaction_type"><?php foreach(['sale'=>'Sale','rent'=>'Rent','lease'=>'Leasing','short_term_rental'=>'Short term rental'] as $key=>$label): ?><option value="<?= e($key) ?>" <?= $property['transaction_type']===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach ?></select></div>
      <div class="col-md-4"><label class="form-label" for="type">Property type</label><select class="form-select" id="type" name="property_type"><?php foreach(['Apartment','Bar','Cafe','Car Wash','Casino','Container','Farm','Guest House','House','Land','Office','Shop','Villa','Other'] as $type): ?><option <?= $property['property_type']===$type?'selected':'' ?>><?= e($type) ?></option><?php endforeach ?></select></div>
      <div class="col-md-4"><label class="form-label" for="source">Listed by</label><select class="form-select" id="source" name="listing_source"><?php foreach(['agent'=>'Agent','landlord'=>'Landlord','property_library'=>'Property Library'] as $key=>$label): ?><option value="<?= e($key) ?>" <?= $property['listing_source']===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach ?></select></div>
    </div></section>
    <section class="form-section"><h2 class="h5 mb-3">Price</h2><div class="row g-3">
      <div class="col-md-3"><label class="form-label" for="price">Price</label><input class="form-control" type="number" min="0" step="0.01" id="price" name="price" value="<?= e((string)$property['price']) ?>"></div>
      <div class="col-md-3"><label class="form-label" for="unit">Price unit</label><select class="form-select" id="unit" name="price_unit"><?php foreach(['none'=>'GHS','thousand'=>'Thousands','million'=>'Millions','billion'=>'Billions'] as $key=>$label): ?><option value="<?= e($key) ?>" <?= $property['price_unit']===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach ?></select></div>
      <div class="col-md-3"><label class="form-label" for="before-label">Before price label</label><input class="form-control" id="before-label" name="before_price_label" value="<?= e((string)$property['before_price_label']) ?>" maxlength="80" placeholder="Start from"></div>
      <div class="col-md-3"><label class="form-label" for="after-label">After price label</label><input class="form-control" id="after-label" name="after_price_label" value="<?= e((string)$property['after_price_label']) ?>" maxlength="80" placeholder="Per month"></div>
      <div class="col-md-4"><label class="form-label" for="period">Price period</label><select class="form-select" id="period" name="price_period"><option value="">One-time / not set</option><?php foreach(['month'=>'Per month','week'=>'Per week','day'=>'Per day','year'=>'Per year'] as $key=>$label): ?><option value="<?= e($key) ?>" <?= ($property['price_period']??'')===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach ?></select></div>
      <div class="col-md-4 d-flex align-items-end"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="call" name="price_on_call" value="1" <?= !empty($property['price_on_call'])?'checked':'' ?>><label class="form-check-label" for="call">Price on call</label></div></div>
    </div></section>
    <section class="form-section"><h2 class="h5 mb-3">Location</h2><div class="row g-3">
      <?php foreach(['country'=>'Country','province'=>'Province / region','city'=>'City / town','neighborhood'=>'Neighborhood'] as $key=>$label): ?><div class="col-md-3"><label class="form-label" for="<?= e($key) ?>"><?= e($label) ?></label><input class="form-control" id="<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e((string)$property[$key]) ?>"></div><?php endforeach ?>
    </div></section>
    <section class="form-section"><h2 class="h5 mb-3">Property details</h2><div class="row g-3">
      <?php foreach(['size_sqft'=>'Size (sq ft)','land_area_sqft'=>'Land area (sq ft)','rooms'=>'Rooms','bedrooms'=>'Bedrooms','bathrooms'=>'Bathrooms','garages'=>'Garages','year_built'=>'Year built','property_id'=>'Property ID'] as $key=>$label): ?><div class="col-6 col-md-3"><label class="form-label" for="<?= e($key) ?>"><?= e($label) ?></label><input class="form-control" id="<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e((string)$property[$key]) ?>" <?= $key==='property_id'?'maxlength="80"':'type="number" min="0" step="1"' ?>></div><?php endforeach ?>
    </div><div class="col-12 mt-3"><label class="form-label" for="features">Features (comma separated)</label><input class="form-control" id="features" name="features" value="<?= e($featuresValue) ?>" placeholder="Air conditioning, garage"></div><div class="col-12 mt-3"><h3 class="h6">Additional details</h3><?php foreach ($detailRows as $detail): ?><div class="row g-2 mb-2"><div class="col-md-5"><label class="form-label">Label</label><input class="form-control" name="detail_title[]" value="<?= e($detail['title'] ?? '') ?>"></div><div class="col-md-7"><label class="form-label">Value</label><input class="form-control" name="detail_value[]" value="<?= e($detail['value'] ?? '') ?>"></div></div><?php endforeach ?></div> <div class="form-check mt-4"><input class="form-check-input" type="checkbox" id="featured" name="featured" value="1" <?= !empty($property['featured'])?'checked':'' ?>><label class="form-check-label" for="featured">Feature this property</label></div></section>
    <section class="form-section"><h2 class="h5 mb-3">Publication</h2><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="publication_status" style="max-width:320px"><?php foreach(['draft'=>'Draft','published'=>'Published','archived'=>'Archived'] as $key=>$label): ?><option value="<?= e($key) ?>" <?= $property['publication_status']===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach ?></select><p class="small text-muted-strong mt-2 mb-0">Only published properties appear in public search.</p></section>
    <div class="d-flex gap-2"><button class="btn btn-success"><?= $isEdit?'Save changes':'Save property' ?></button><a class="btn btn-outline-secondary" href="/admin/properties">Cancel</a></div>
  </form>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
