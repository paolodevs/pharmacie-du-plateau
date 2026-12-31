@php
  $mediaClass = $mediaClass ?? '';
  $legacyImage = $legacyImage ?? null;
@endphp

@if ($publication->media_path && $publication->media_type === 'image')
  <img class="{{ $mediaClass }}" src="{{ Storage::disk('public')->url($publication->media_path) }}" alt="{{ $publication->titre }}" loading="lazy">
@elseif ($publication->media_path && $publication->media_type === 'video')
  <video class="{{ $mediaClass }}" src="{{ Storage::disk('public')->url($publication->media_path) }}" controls preload="metadata" playsinline>
    Votre navigateur ne peut pas lire cette vidéo.
  </video>
@elseif ($legacyImage)
  <img class="{{ $mediaClass }}" src="{{ asset($legacyImage) }}" alt="{{ $publication->titre }}" loading="lazy">
@else
  <p class="small muted">Aucun média associé à cette publication.</p>
@endif
