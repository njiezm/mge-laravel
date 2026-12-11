<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UtilisateurRequest;
use App\Models\User;
use App\Services\Journal;
use App\Services\MotDePasse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Comptes : création avec mot de passe provisoire, modification,
 * désactivation (jamais de suppression, pour garder l'historique).
 */
class UtilisateurController extends Controller
{
    public function __construct(private readonly Journal $journal) {}

    public function index(Request $request): View
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::enum(Role::class)],
            'etat' => ['nullable', Rule::in(['actifs', 'inactifs', 'tous'])],
        ]);
        $etat = $f['etat'] ?? 'actifs';

        $utilisateurs = User::query()
            ->withCount('affectations')
            ->when($f['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('nom', 'ilike', "%{$t}%")->orWhere('prenom', 'ilike', "%{$t}%")->orWhere('email', 'ilike', "%{$t}%")->orWhere('code', 'ilike', "%{$t}%")))
            ->when($f['role'] ?? null, fn ($q, $r) => $q->where('role', $r))
            ->when($etat !== 'tous', fn ($q) => $q->where('actif', $etat === 'actifs'))
            ->orderBy('nom')->paginate(25)->withQueryString();

        return view('admin.utilisateurs.index', compact('utilisateurs', 'f', 'etat'));
    }

    public function create(): View
    {
        return view('admin.utilisateurs.form', ['utilisateur' => new User(['role' => Role::Collaborateur, 'temps_travail' => 100, 'actif' => true])]);
    }

    public function store(UtilisateurRequest $request): RedirectResponse
    {
        $mdp = MotDePasse::provisoire();
        $user = User::query()->create($request->validated() + ['password' => $mdp, 'doit_changer_mdp' => true, 'actif' => true]);
        $this->journal->ecrire('utilisateur_cree', 'user', $user->id, $user->nom_complet);

        return redirect()->route('admin.utilisateurs.index')
            ->with('succes', "Compte {$user->code} créé.")
            ->with('mot_de_passe_provisoire', ['code' => $user->code, 'email' => $user->email, 'mdp' => $mdp]);
    }

    public function edit(User $utilisateur): View
    {
        return view('admin.utilisateurs.form', compact('utilisateur'));
    }

    public function update(UtilisateurRequest $request, User $utilisateur): RedirectResponse
    {
        if ($utilisateur->is($request->user()) && $request->input('role') !== Role::Admin->value) {
            return back()->withErrors(['role' => 'Vous ne pouvez pas retirer votre propre rôle d\'administrateur.']);
        }
        $utilisateur->update($request->validated());
        $this->journal->ecrire('utilisateur_modifie', 'user', $utilisateur->id, $utilisateur->nom_complet);

        return redirect()->route('admin.utilisateurs.index')->with('succes', 'Compte mis à jour.');
    }

    public function activation(Request $request, User $utilisateur): RedirectResponse
    {
        if ($utilisateur->is($request->user())) {
            return back()->withErrors(['compte' => 'Vous ne pouvez pas désactiver votre propre compte.']);
        }
        $utilisateur->update(['actif' => ! $utilisateur->actif]);
        $this->journal->ecrire($utilisateur->actif ? 'utilisateur_reactive' : 'utilisateur_desactive', 'user', $utilisateur->id, $utilisateur->nom_complet);

        return back()->with('succes', $utilisateur->actif ? 'Compte réactivé.' : 'Compte désactivé : la personne ne peut plus se connecter.');
    }

    public function motDePasse(User $utilisateur): RedirectResponse
    {
        $mdp = MotDePasse::provisoire();
        $utilisateur->update(['password' => $mdp, 'doit_changer_mdp' => true]);
        $this->journal->ecrire('mdp_provisoire', 'user', $utilisateur->id, $utilisateur->nom_complet);

        return back()->with('succes', 'Nouveau mot de passe provisoire généré.')
            ->with('mot_de_passe_provisoire', ['code' => $utilisateur->code, 'email' => $utilisateur->email, 'mdp' => $mdp]);
    }
}
