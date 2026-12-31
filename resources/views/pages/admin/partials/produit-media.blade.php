<fieldset class="admin-media-fieldset admin-product-media" data-product-media>
  <legend>Média du produit (facultatif)</legend>
  <p class="small muted">Choisissez une image ou une vidéo. Sans nouveau fichier, le média enregistré est conservé. Un nouvel envoi le remplacera.</p>
  <div class="admin-media-options">
    <label class="admin-media-choice" for="media-image-{{ $prefixe }}">
      <span>Image (JPEG, PNG, WebP ou AVIF, 10 Mo max.)</span>
      <input id="media-image-{{ $prefixe }}" type="file" name="media_image" accept="image/jpeg,image/png,image/webp,image/avif" data-product-media-input="image">
    </label>
    <label class="admin-media-choice" for="media-video-{{ $prefixe }}">
      <span>Vidéo (MP4, WebM ou MOV, 50 Mo max.)</span>
      <input id="media-video-{{ $prefixe }}" type="file" name="media_video" accept="video/mp4,video/webm,video/quicktime" data-product-media-input="video">
    </label>
  </div>
  @if ($produit?->media_path)
    <div class="admin-saved-product-media">
      <strong>Média actuellement enregistré</strong>
      @if ($produit->media_type === 'image')
        <img src="{{ Storage::disk('public')->url($produit->media_path) }}" alt="Média enregistré pour {{ $produit->nom }}" loading="lazy">
      @elseif ($produit->media_type === 'video')
        <video src="{{ Storage::disk('public')->url($produit->media_path) }}" controls preload="metadata"></video>
      @endif
    </div>
    <label class="admin-checkbox admin-product-media-remove">
      <input type="checkbox" name="supprimer_media" value="1">
      Supprimer le média enregistré
    </label>
  @endif
  <div class="admin-media-preview" data-product-media-preview hidden>
    <div class="admin-media-preview-head">
      <strong data-product-media-label role="status" aria-live="polite">Aperçu du média sélectionné</strong>
      <button class="button button-small button-secondary" type="button" data-product-media-clear>Retirer le fichier sélectionné</button>
    </div>
    <img data-product-media-image alt="Aperçu de l’image sélectionnée" hidden>
    <video data-product-media-video controls hidden></video>
  </div>
</fieldset>
