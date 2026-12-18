</main>
<?php if (empty($isAdminLayout)): ?>
<footer class="site-footer">
  <div class="site-footer-inner">
    <span class="site-copyright">&copy; <?= date('Y') ?> &ndash; Property Library</span>
    <nav class="site-footer-navigation" aria-label="Footer navigation">
      <ul><?php foreach (($footerMenu ?? []) as $item): ?>
        <li><?php if (!empty($item['destination_url'])): ?><a href="<?= e($item['destination_url']) ?>" <?= ($item['link_target'] ?? '_self') === '_blank' ? 'target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($item['title']) ?></a><?php else: ?><span><?= e($item['title']) ?></span><?php endif ?></li>
      <?php endforeach ?></ul>
    </nav>
  </div>
  <button class="site-back-to-top" type="button" aria-label="Back to top" data-back-to-top>⌃</button>
</footer>
<script>document.querySelector('[data-back-to-top]')?.addEventListener('click',()=>window.scrollTo({top:0,behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'}));</script>
<?php endif ?>
</body></html>
