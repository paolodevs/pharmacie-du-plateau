<?php

namespace App\Http\Controllers;

use App\Models\Demande;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Côté client : envoyer une demande, suivre ses réponses, retirer une demande. */
class DemandesController extends Controller
{
    private const MAX_EN_ATTENTE = 10;

    public function index(Request $request)
    {
        $user = $request->user();

        // Le personnel traite les demandes dans la « file » ; cette page est pour les clients.
        if ($user->estPersonnel()) {
            return redirect()->route($user->accueil());
        }

        return view('pages.client.mes-demandes', [
            'demandes' => Demande::where('user_id', $user->id)->latest()->get(),
            'whatsapp' => (string) config('pharmacie.whatsapp_conseil'),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_if($user->estPersonnel(), 403);

        $type = $request->input('type');
        $avecFichier = $type === 'ordonnance' && $request->hasFile('ordonnance');

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Demande::TYPES))],
            'message' => ['nullable', 'string', 'max:1500'],
            'ordonnance' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,application/pdf', 'max:5120'],
            'consentement' => $avecFichier ? ['accepted'] : ['nullable'],
        ], [
            'type.required' => 'Choisissez le type de demande.',
            'type.in' => 'Ce type de demande n’est pas valide.',
            'message.max' => 'Le message est trop long (1500 caractères maximum).',
            'ordonnance.mimetypes' => 'Le fichier doit être une photo JPG ou PNG, ou un PDF.',
            'ordonnance.max' => 'Le fichier est trop lourd (5 Mo maximum).',
            'ordonnance.uploaded' => 'Le fichier n’a pas pu être envoyé (5 Mo maximum).',
            'consentement.accepted' => 'Pour envoyer une ordonnance, cochez la case qui confirme que vous avez lu comment elle est utilisée.',
        ]);

        $message = trim((string) ($data['message'] ?? ''));

        if ($data['type'] === 'disponibilite' && $message === '') {
            return back()->withInput()->withErrors(['message' => 'Indiquez le ou les produits dont vous voulez connaître la disponibilité.']);
        }
        if ($data['type'] === 'ordonnance' && ! $avecFichier && $message === '') {
            return back()->withInput()->withErrors(['message' => 'Joignez votre ordonnance ou écrivez les médicaments demandés.']);
        }

        if (Demande::where('user_id', $user->id)->aTraiter()->count() >= self::MAX_EN_ATTENTE) {
            return back()->withInput()->withErrors(['type' => 'Vous avez déjà plusieurs demandes en attente. Attendez nos réponses avant d’en envoyer d’autres.']);
        }

        $demande = new Demande(['user_id' => $user->id, 'type' => $data['type'], 'message' => $message !== '' ? $message : null]);

        if ($avecFichier) {
            $fichier = $request->file('ordonnance');
            // Nom aléatoire choisi par Laravel, dossier privé : le nom d'origine n'est jamais conservé.
            $demande->ordonnance_chemin = $fichier->store('ordonnances', 'local');
            $demande->ordonnance_mime = $fichier->getMimeType();
        }

        $demande->save();

        return redirect()->route('mes-demandes')->with('status', 'Votre demande a bien été envoyée. L’équipe de la pharmacie vous répond ici.');
    }

    /** Le client retire sa demande (et son ordonnance) tant qu'aucun employé ne la traite. */
    public function destroy(Request $request, Demande $demande)
    {
        abort_unless($demande->user_id === $request->user()->id, 404);

        if ($demande->statut === 'en_cours') {
            return back()->withErrors(['demande' => 'Un membre de l’équipe est en train de traiter cette demande : elle ne peut plus être retirée.']);
        }

        if ($demande->ordonnance_chemin !== null) {
            Demande::disque()->delete($demande->ordonnance_chemin);
        }
        $demande->delete();

        return back()->with('status', 'Votre demande a été retirée.');
    }
}
