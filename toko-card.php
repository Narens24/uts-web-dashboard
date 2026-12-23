<?php
// Dipanggil setelah $kartuToko terisi. Tidak menjalankan query sendiri.
if (!isset($kartuToko, $kartuToko['id_produk']) || !function_exists('olshopH')) {
    return;
}
$idKartuToko = (int) $kartuToko['id_produk'];
?>
<article class="olshop-card">
  <div class="olshop-art olshop-art-<?= $idKartuToko % 4 ?>" aria-hidden="true">
    <svg viewBox="0 0 80 80" width="66" height="66" fill="none">
      <path d="M13 26 40 13l27 13v29L40 69 13 55zM13 26l27 14 27-14M40 40v29M26 20l27 14"
        stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
  </div>
  <div class="olshop-card-body">
    <span class="olshop-kicker"><?= olshopH($kartuToko['kategori']) ?></span>
    <h3><?= olshopH($kartuToko['nama_produk']) ?></h3>
    <p class="olshop-price"><?= olshopH(olshopRp($kartuToko['harga'])) ?></p>
    <p class="olshop-muted"><?= (int)$kartuToko['stok'] > 0 ? 'Stok: ' . (int)$kartuToko['stok'] : 'Stok habis' ?></p>
    <div class="olshop-actions">
      <?php if ((int)$kartuToko['stok'] > 0): ?>
        <a class="olshop-btn olshop-primary" href="toko.php?view=pesan&amp;id=<?= $idKartuToko ?>">Pesan</a>
      <?php endif; ?>
      <a class="olshop-btn" href="toko.php?view=edit&amp;id=<?= $idKartuToko ?>">Edit produk</a>
    </div>
  </div>
</article>
