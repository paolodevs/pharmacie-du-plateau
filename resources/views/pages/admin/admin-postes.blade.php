@extends('layouts.admin')

@section('title', 'Postes · Pharmacie du Plateau')
@section('description', 'Postes de la pharmacie et accès cochés d’office pour chacun.')
@section('page', 'admin-postes')
@section('crumb', 'Postes')
@section('heading', 'Postes')
@section('lead', 'Un poste est une étiquette (préparateur, caissier, stagiaire…) avec des accès cochés d’office quand vous créez un compte. Ce sont ensuite les accès de chaque employé(e) qui comptent : vous les réglez dans « Comptes professionnels ».')
@section('reel', '1')

@section('content')
@if (session('status'))
  <div class="notice"><span class="notice-icon">i</span><p>{{ session('status') }}</p></div>
@endif
@if ($errors->any())
  <div class="notice notice-danger"><span class="notice-icon">!</span><p>{{ $errors->first() }}</p></div>
@endif

<div class="table-toolbar"><h2 style="font-size:1.8rem">Postes de la pharmacie</h2><span class="badge">{{ $postes->count() }}</span></div>

@foreach ($postes as $poste)
  <form class="form-panel" method="POST" action="{{ route('postes.update', $poste) }}" style="margin-bottom:16px" id="poste-{{ $poste->id }}">
    @csrf
    @method('PUT')
    <div class="field"><label for="p{{ $poste->id }}-nom">Nom du poste</label><input id="p{{ $poste->id }}-nom" name="nom" value="{{ $poste->nom }}" required maxlength="80"></div>
    <label style="display:flex;gap:8px;align-items:flex-start;margin:6px 0">
      <input type="checkbox" name="direction" value="1" @checked($poste->direction)>
      <span><strong>Poste de direction</strong><br><span class="small muted">Peut se voir accorder la consultation du planning d’autres postes (que vous choisissez employé par employé).</span></span>
    </label>
    <p class="small muted">{{ $poste->users_count }} employé(e){{ $poste->users_count > 1 ? 's' : '' }} avec ce poste · accès cochés d’office :</p>
    @foreach ($catalogue as $cle => [$libelle, $explication])
      <label style="display:flex;gap:8px;align-items:flex-start;margin:6px 0">
        <input type="checkbox" name="permissions[]" value="{{ $cle }}" @checked(in_array($cle, $poste->permissions ?? [], true))>
        <span><strong>{{ $libelle }}</strong><br><span class="small muted">{{ $explication }}</span></span>
      </label>
    @endforeach
    <button class="button button-small" type="submit">Enregistrer</button>
    <button class="button button-small button-secondary" type="submit" form="poste-suppr-{{ $poste->id }}">Supprimer</button>
  </form>
  <form id="poste-suppr-{{ $poste->id }}" method="POST" action="{{ route('postes.destroy', $poste) }}" onsubmit="return confirm(@js('Supprimer le poste « '.$poste->nom.' » ? Les employés concernés gardent leurs accès.'));">
    @csrf
    @method('DELETE')
  </form>
@endforeach

<form class="form-panel" method="POST" action="{{ route('postes.store') }}" style="margin-top:28px">
  @csrf
  <h3>Ajouter un poste</h3>
  <div class="field"><label for="np-nom">Nom du poste</label><input id="np-nom" name="nom" value="{{ old('nom') }}" required maxlength="80"></div>
  <label style="display:flex;gap:8px;align-items:flex-start;margin:6px 0">
    <input type="checkbox" name="direction" value="1" @checked(old('direction'))>
    <span><strong>Poste de direction</strong><br><span class="small muted">Peut se voir accorder la consultation du planning d’autres postes.</span></span>
  </label>
  @foreach ($catalogue as $cle => [$libelle, $explication])
    <label style="display:flex;gap:8px;align-items:flex-start;margin:6px 0">
      <input type="checkbox" name="permissions[]" value="{{ $cle }}" @checked(in_array($cle, old('permissions', ['demandes.repondre']), true))>
      <span><strong>{{ $libelle }}</strong><br><span class="small muted">{{ $explication }}</span></span>
    </label>
  @endforeach
  <button class="button" type="submit">Ajouter le poste</button>
</form>
@endsection
