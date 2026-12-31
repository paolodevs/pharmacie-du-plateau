@if ($produit->media_path && $produit->media_type === 'image')
  <img src="{{ Storage::disk('public')->url($produit->media_path) }}" alt="Image de {{ $produit->nom }}" loading="lazy" style="display:block;width:100%;max-height:360px;object-fit:contain;border-radius:14px;margin:12px 0">
@elseif ($produit->media_path && $produit->media_type === 'video')
  <video src="{{ Storage::disk('public')->url($produit->media_path) }}" controls preload="metadata" style="display:block;width:100%;max-height:360px;border-radius:14px;margin:12px 0"></video>
@else
  <p class="small muted">Aucun média associé à ce produit.</p>
@endif
