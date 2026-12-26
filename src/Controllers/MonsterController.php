<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\MonsterAbilityRepository;
use App\Repositories\MonsterRepository;
use App\Repositories\MonsterSpellSlotRepository;

class MonsterController extends Controller
{
    private MonsterRepository $repo;
    private MonsterAbilityRepository $abilities;
    private MonsterSpellSlotRepository $slots;

    public function __construct()
    {
        $this->repo = new MonsterRepository();
        $this->abilities = new MonsterAbilityRepository();
        $this->slots = new MonsterSpellSlotRepository();
    }

    public function index(): void
    {
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'type'   => trim($_GET['type'] ?? ''),
            'size'   => trim($_GET['size'] ?? ''),
            'cr_min' => $_GET['cr_min'] ?? '',
            'cr_max' => $_GET['cr_max'] ?? '',
            'sort'   => $_GET['sort'] ?? 'name',
            'dir'    => $_GET['dir'] ?? 'ASC',
        ];
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;

        $monsters = $this->repo->findAll($filters, $page, $perPage);
        $total = $this->repo->countAll($filters);
        $types = $this->repo->distinctTypes();
        $pages = max(1, (int)ceil($total / $perPage));

        $this->render('monsters/index', [
            'monsters' => $monsters,
            'filters'  => $filters,
            'types'    => $types,
            'page'     => $page,
            'pages'    => $pages,
            'total'    => $total,
            'title'    => 'Бестиарий',
        ]);
    }

    public function show(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $monster = $this->repo->findById($id);

        if ($monster === null) {
            http_response_code(404);
            echo "Монстр не найден";
            return;
        }

        $abilities = $this->abilities->findByMonster($id);
        $slots = $this->slots->findByMonster($id);

        $this->render('monsters/show', [
            'monster'   => $monster,
            'abilities' => $abilities,
            'slots'     => $slots,
            'title'     => $monster['name'],
        ]);
    }

    public function createForm(): void
    {
        Auth::requireLogin();
        $this->render('monsters/form', [
            'monster' => ['abilities' => [], 'spell_slots' => []],
            'title'   => 'Новый монстр',
            'action'  => '/monsters/create',
            'error'   => null,
        ]);
    }

    public function create(): void
    {
        Auth::requireLogin();
        $data = $this->collectFormData();
        $error = $this->validate($data);

        if ($error !== null) {
            $this->render('monsters/form', [
                'monster' => $data,
                'title'   => 'Новый монстр',
                'action'  => '/monsters/create',
                'error'   => $error,
            ]);
            return;
        }

        $id = $this->repo->create(Auth::id(), $data);

        foreach ($data['abilities'] as $a) {
            $this->abilities->create($id, $a);
        }
        foreach ($data['spell_slots'] as $level => $max) {
            $this->slots->create($id, (int)$level, (int)$max);
        }

        $this->redirect('/monsters/show?id=' . $id);
    }

    public function editForm(): void
    {
        Auth::requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        $monster = $this->repo->findById($id);

        if ($monster === null) {
            http_response_code(404);
            echo "Монстр не найден";
            return;
        }
        if ((int)$monster['owner_id'] !== Auth::id() || !$monster['is_custom']) {
            http_response_code(403);
            echo "Нельзя редактировать чужого или SRD-монстра";
            return;
        }

        $monster['abilities'] = $this->abilities->findByMonster($id);
        $monster['spell_slots'] = $this->slots->findByMonster($id);

        $this->render('monsters/form', [
            'monster' => $monster,
            'title'   => 'Редактировать: ' . $monster['name'],
            'action'  => '/monsters/edit?id=' . $id,
            'error'   => null,
        ]);
    }

    public function edit(): void
    {
        Auth::requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        $monster = $this->repo->findById($id);

        if ($monster === null) {
            http_response_code(404);
            echo "Монстр не найден";
            return;
        }
        if ((int)$monster['owner_id'] !== Auth::id() || !$monster['is_custom']) {
            http_response_code(403);
            echo "Нельзя редактировать чужого или SRD-монстра";
            return;
        }

        $data = $this->collectFormData();
        $error = $this->validate($data);

        if ($error !== null) {
            $this->render('monsters/form', [
                'monster' => array_merge($monster, $data),
                'title'   => 'Редактировать: ' . $monster['name'],
                'action'  => '/monsters/edit?id=' . $id,
                'error'   => $error,
            ]);
            return;
        }

        $this->repo->update($id, $data);

        $this->abilities->deleteByMonster($id);
        foreach ($data['abilities'] as $a) {
            $this->abilities->create($id, $a);
        }

        $this->slots->deleteByMonster($id);
        foreach ($data['spell_slots'] as $level => $max) {
            $this->slots->create($id, (int)$level, (int)$max);
        }

        $this->redirect('/monsters/show?id=' . $id);
    }

    public function delete(): void
    {
        Auth::requireLogin();
        $id = (int)($_POST['id'] ?? 0);
        $monster = $this->repo->findById($id);

        if ($monster === null) {
            http_response_code(404);
            echo "Монстр не найден";
            return;
        }
        if ((int)$monster['owner_id'] !== Auth::id() || !$monster['is_custom']) {
            http_response_code(403);
            echo "Нельзя удалить чужого или SRD-монстра";
            return;
        }

        $this->repo->delete($id);
        $this->redirect('/monsters');
    }

    private function collectFormData(): array
    {
        $data = [
            'name'         => trim($_POST['name'] ?? ''),
            'type'         => trim($_POST['type'] ?? ''),
            'size'         => trim($_POST['size'] ?? ''),
            'cr'           => trim($_POST['cr'] ?? ''),
            'ac'           => trim($_POST['ac'] ?? ''),
            'hp'           => trim($_POST['hp'] ?? ''),
            'hp_formula'   => trim($_POST['hp_formula'] ?? ''),
            'speed'        => trim($_POST['speed'] ?? ''),
            'str_score'    => trim($_POST['str_score'] ?? ''),
            'dex_score'    => trim($_POST['dex_score'] ?? ''),
            'con_score'    => trim($_POST['con_score'] ?? ''),
            'int_score'    => trim($_POST['int_score'] ?? ''),
            'wis_score'    => trim($_POST['wis_score'] ?? ''),
            'cha_score'    => trim($_POST['cha_score'] ?? ''),
            'senses'       => trim($_POST['senses'] ?? ''),
            'languages'    => trim($_POST['languages'] ?? ''),
            'abilities'    => [],
            'spell_slots'  => [],
        ];

        $names = $_POST['ability_name'] ?? [];
        foreach ($names as $i => $name) {
            $name = trim($name);
            if ($name === '') continue;
            $data['abilities'][] = [
                'name'             => $name,
                'description'      => trim($_POST['ability_description'][$i] ?? ''),
                'ability_type'     => $_POST['ability_type'][$i] ?? 'action',
                'recharge_min'     => $_POST['ability_recharge_min'][$i] ?? '',
                'recharge_max'     => $_POST['ability_recharge_max'][$i] ?? '',
                'is_spell'         => !empty($_POST['ability_is_spell'][$i]),
                'damage_formula'   => trim($_POST['ability_damage'][$i] ?? ''),
                'spell_slot_level' => $_POST['ability_slot_level'][$i] ?? '',
                'attack_bonus'     => $_POST['ability_attack_bonus'][$i] ?? '',
            ];
        }

        $slotsInput = trim($_POST['spell_slots'] ?? '');
        foreach (explode(',', $slotsInput) as $pair) {
            [$level, $max] = array_pad(explode(':', $pair), 2, null);
            if ($level !== null && $max !== null && (int)$level > 0 && (int)$max > 0) {
                $data['spell_slots'][(int)$level] = (int)$max;
            }
        }

        return $data;
    }

    private function validate(array $data): ?string
    {
        if ($data['name'] === '') {
            return 'Имя монстра обязательно';
        }
        if ($data['ac'] !== '' && (!is_numeric($data['ac']) || (int)$data['ac'] < 0)) {
            return 'AC должен быть числом ≥ 0';
        }
        if ($data['hp'] !== '' && (!is_numeric($data['hp']) || (int)$data['hp'] < 1)) {
            return 'HP должен быть числом ≥ 1';
        }
        if ($data['cr'] !== '' && (!is_numeric($data['cr']) || (float)$data['cr'] < 0)) {
            return 'CR должен быть числом ≥ 0';
        }
        return null;
    }
}