<?php

namespace App\Http\Controllers;

use App\Http\Resources\PublicationResource;
use App\Models\Address;
use App\Models\Community;
use App\Models\Gender;
use App\Models\HousingProfile;
use App\Models\HousingProfileAnswer;
use App\Models\Incident;
use App\Models\Publication;
use App\Models\PublicationAddress;
use App\Models\PublicationMedia;
use App\Models\Urgency;
use App\Models\User;
use App\Services\AdminService;
use App\Services\PublicationService;
use App\Services\UserService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class RedirectController extends Controller
{
    private $userService;
    private $adminService;
    private $publicationService;

    public function __construct(UserService $user_service, AdminService $admin_service, PublicationService $publication_service)
    {
        $this->userService = $user_service;
        $this->adminService = $admin_service;
        $this->publicationService = $publication_service;
    }

    public function redirectHome()
    {
        $user = Auth::user();

        // Usuário banido depois de logar perde a sessão.
        if (! $user->active) {
            Auth::logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            return redirect()->route('redirectLoginUser')
                ->with('error', 'Seu usuário foi banido ou excluído. Para mais detalhes, contacte seu administrador');
        }

        // Comunidade ativa: a primeira a que o usuário pertence (admin tem prioridade).
        $community = $user->communities()
            ->orderByRaw("CASE WHEN community_user.role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('community_user.id')
            ->first();

        $publications = $community
            ? $this->publicationService->getRelevantPublications($community->id)
            : collect();

        $data = [
            'community' => $community?->community,
            'publications' => PublicationResource::collection($publications)->resolve(),
        ];

        if ($community && $user->isAdminOf($community)) {
            return Inertia::render('AdminHome', $data + [
                'admin' => $this->safeViewer($user),
                'admin_community_id' => $community->id,
            ]);
        }

        return Inertia::render('Home', $data + [
            'user' => $this->safeViewer($user),
            'user_id' => $user->id,
        ]);
    }

    /**
     * Dados mínimos de quem está logado; nunca o model inteiro.
     */
    private function safeViewer($viewer): array
    {
        return [
            'id' => $viewer->id,
            'first_name' => $viewer->first_name,
            'surname' => $viewer->surname,
            'profile_picture' => $viewer->profile_picture,
        ];
    }

    public function redirectListUsers()
    {
        $communityIds = Auth::user()->communities()->wherePivot('role', 'admin')->pluck('communities.id');

        $membros = fn (string $role) => User::with('address.community')
            ->whereHas('communities', function ($query) use ($communityIds, $role) {
                $query->whereIn('communities.id', $communityIds)->where('community_user.role', $role);
            })
            ->get();

        $users = $membros('morador');

        $admins = $membros('admin')->map(function (User $admin) use ($communityIds) {
            $comunidade = $admin->communities()->whereIn('communities.id', $communityIds)->first();

            return [
                'id' => $admin->id,
                'first_name' => $admin->first_name,
                'profile_picture' => $admin->profile_picture,
                'active' => $admin->active,
                'community' => ['community' => $comunidade?->community],
            ];
        })->values();

        $answers = HousingProfileAnswer::with(['question.section'])
            ->whereIn('user_id', $users->pluck('id'))
            ->get();

        return Inertia::render('Admin/ListUsers', [
            'users' => $users,
            'admins' => $admins,
            'answers' => $answers,
        ]);
    }

    public function redirectCreatePublication()
    {
        $incidents = Incident::with('urgency')->get();
        $urgencies = Urgency::all();

        return Inertia::render('Publications/CreatePublication', [
            'incidents' => $incidents,
            'urgencies' => $urgencies
        ]);
    }

    public function redirectUpdatePublication(Publication $publication)
    {
        $publication->load('incident', 'urgency', 'community');
        $publication_id = $publication->id;
        $publication_address = PublicationAddress::where('publication_id', $publication_id)->first();
        $publication_media = PublicationMedia::where('publication_id', $publication_id)->get();

        $incidents = Incident::with('urgency')->get();
        $urgencies = Urgency::all();

        return Inertia::render('Publications/UpdatePublication', [
            'publication' => $publication,
            'publication_address' => $publication_address,
            'publication_media' => $publication_media,
            'incidents' => $incidents,
            'urgencies' => $urgencies
        ]);
    }

    public function redirectLoginUser()
    {
        return Inertia::render('Login/Login')
            ->withViewData(['rootView' => 'views.app']);
    }

    public function redirectRegister()
    {
        $genders = Gender::all();
        $communities = Community::where('active', true)->get();
        $housing_profile_questions = HousingProfile::with('section')
            ->get()
            ->groupBy(function ($item) {
                return $item->section->section_title;
            });

        return Inertia::render('Registers/Register', [
            'housing_profile_questions' => $housing_profile_questions,
            'genders' => $genders,
            'communities' => $communities
        ]);
    }

    public function redirectUpdateUser(User $user)
    {
        $user = $this->userService->getUser($user->id);

        return Inertia::render('User/UpdateUser', [
            'user' => $user,
        ]);
    }
    public function redirectUpdatePersonalInformation(User $user)
    {
        // Formulário de edição: os campos ocultos por padrão são necessários aqui.
        $user = $this->userService->getUser($user->id)->makeVisible(['cpf', 'email', 'mobile_number', 'born_date']);
        $genders = Gender::all();

        return Inertia::render('User/UpdatePersonalInfo', [
            'user' => $user,
            'genders' => $genders
        ]);
    }
    public function redirectUpdateUserAddress(User $user)
    {
        $user = $this->userService->getUser($user->id);
        $address = Address::where('user_id', $user->id)->with('community')->first();
        $communities = Community::where('active', true)->get();
        return Inertia::render('User/UpdateUserAddress', [
            'user' => $user,
            'address' => $address,
            'communities' => $communities
        ]);
    }
    public function redirectUpdateUserHousingProfile(User $user)
    {
        $questions = HousingProfile::with('section')
            ->get()
            ->groupBy(function ($item) {
                return $item->section->section_title;
            });
        $answers = HousingProfileAnswer::where('user_id', $user->id)->pluck('check', 'question_id');

        return Inertia::render('User/UpdateHousingProfileAnswers', [
            'user_id' => $user->id,
            'housing_profile_answers' => $answers,
            'housing_profile_questions' => $questions
        ]);
    }

    public function redirectUpdateAdmin(User $user)
    {
        // Formulário de edição: os campos ocultos por padrão são necessários aqui.
        $admin = $this->adminService->getAdmin($user->id)->makeVisible(['cpf', 'email', 'mobile_number']);

        return Inertia::render('Admin/UpdateAdmin', [
            'admin_id' => $admin->id,
            'admin' => $admin
        ]);
    }
}
